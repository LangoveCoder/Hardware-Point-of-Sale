<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\SaleServiceInterface;
use App\Domain\Kernel\Exceptions\InsufficientStockException;
use App\Domain\Kernel\Exceptions\SaleValidationException;
use App\Models\InventoryItem;
use App\Models\OfflineSyncJob;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfflineSyncController extends Controller
{
    public function __construct(
        private readonly SaleServiceInterface   $saleService,
        private readonly AuditServiceInterface  $audit,
    ) {}

    // -------------------------------------------------------------------------
    // Catalog pull — warm the client product cache
    // -------------------------------------------------------------------------

    public function pull(): JsonResponse
    {
        $products = Product::query()
            ->where('is_active', true)
            ->with(['inventoryItem', 'conversions'])
            ->get()
            ->map(fn (Product $p) => [
                'id'           => $p->id,
                'sku'          => $p->sku,
                'barcode'      => $p->barcode,
                'name'         => $p->name,
                'product_type' => $p->product_type,
                'base_unit'    => $p->base_unit,
                'sale_unit'    => $p->sale_unit,
                'base_price'   => (float) $p->base_price,
                'stock'        => (float) ($p->inventoryItem?->quantity_on_hand ?? 0),
                'updated_at'   => $p->updated_at?->toIso8601String(),
            ]);

        return response()->json([
            'products'   => $products,
            'pulled_at'  => now()->toIso8601String(),
        ]);
    }

    // -------------------------------------------------------------------------
    // Push — batch accept queued offline sales
    // -------------------------------------------------------------------------

    public function push(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sales'                  => ['required', 'array', 'min:1', 'max:50'],
            'sales.*.reference'      => ['required', 'string', 'max:100'],
            'sales.*.total'          => ['required', 'numeric', 'min:0'],
            'sales.*.items'          => ['required', 'array', 'min:1'],
        ]);

        $clientId = $request->header('X-Client-ID', 'unknown');
        $results  = [];

        foreach ($data['sales'] as $saleData) {
            $reference = $saleData['reference'];

            // Idempotency: already synced by a previous push
            $existing = Sale::query()->where('reference', $reference)->first();
            if ($existing) {
                $results[] = ['reference' => $reference, 'status' => 'synced', 'sale_id' => $existing->id];
                continue;
            }

            $job = OfflineSyncJob::query()->create([
                'client_id'        => $clientId,
                'direction'        => 'push',
                'status'           => 'pending',
                'client_reference' => $reference,
                'payload'          => $saleData,
            ]);

            try {
                $saleData['synced']  = false;
                $saleData['sold_at'] = $saleData['sold_at'] ?? now();

                $sale = $this->saleService->createSale($saleData);

                $job->update(['status' => 'synced', 'resolved_sale_id' => $sale->id, 'synced_at' => now()]);

                $results[] = ['reference' => $reference, 'status' => 'synced', 'sale_id' => $sale->id];

            } catch (InsufficientStockException $e) {
                $job->update([
                    'status'        => 'conflict',
                    'conflict_data' => [
                        'type'       => 'insufficient_stock',
                        'product_id' => $e->productId,
                        'requested'  => $e->requested,
                        'available'  => $e->available,
                        'message'    => $e->getMessage(),
                    ],
                ]);

                $results[] = [
                    'reference'   => $reference,
                    'status'      => 'conflict',
                    'sync_job_id' => $job->id,
                    'errors'      => ['stock' => [$e->getMessage()]],
                ];

            } catch (SaleValidationException $e) {
                $job->update([
                    'status'        => 'conflict',
                    'conflict_data' => ['type' => 'validation', 'errors' => $e->errors],
                ]);

                $results[] = [
                    'reference'   => $reference,
                    'status'      => 'conflict',
                    'sync_job_id' => $job->id,
                    'errors'      => $e->errors,
                ];

            } catch (\Throwable $e) {
                $job->update([
                    'status'        => 'rejected',
                    'conflict_data' => ['type' => 'error', 'message' => $e->getMessage()],
                ]);

                $results[] = [
                    'reference' => $reference,
                    'status'    => 'error',
                    'message'   => 'Internal error processing sale.',
                ];
            }
        }

        return response()->json(['results' => $results]);
    }

    // -------------------------------------------------------------------------
    // Conflicts — admin review queue
    // -------------------------------------------------------------------------

    public function conflicts(Request $request): View|JsonResponse
    {
        $jobs = OfflineSyncJob::query()
            ->where('status', 'conflict')
            ->orderBy('created_at')
            ->paginate(50);

        if ($request->expectsJson()) {
            return response()->json($jobs);
        }

        return view('offline-sync.conflicts', ['jobs' => $jobs]);
    }

    // -------------------------------------------------------------------------
    // Resolve conflict
    // -------------------------------------------------------------------------

    public function resolveConflict(Request $request, OfflineSyncJob $job): RedirectResponse|JsonResponse
    {
        if ($job->status !== 'conflict') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Job is not in conflict state.'], 422);
            }
            return back()->with('error', 'Job is not in conflict state.');
        }

        $data = $request->validate([
            'action' => ['required', 'in:accept,void'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $actorId = $request->user()?->id;

        if ($data['action'] === 'accept') {
            // Force-create the sale using whatever stock is available.
            $payload = $job->payload ?? [];
            $payload['synced']  = false;
            $payload['sold_at'] = $payload['sold_at'] ?? $job->created_at;

            try {
                // Strip stock-failing lines down to available quantity for partial fulfillment.
                $conflictProductId = $job->conflict_data['product_id'] ?? null;

                if ($conflictProductId) {
                    $available = InventoryItem::query()
                        ->where('product_id', $conflictProductId)
                        ->where('location_code', 'MAIN')
                        ->value('quantity_on_hand') ?? 0;

                    foreach ($payload['items'] as &$line) {
                        if (($line['product_id'] ?? null) == $conflictProductId) {
                            $line['quantity']   = min($line['quantity'], (float) $available);
                            $line['line_total']  = round($line['quantity'] * $line['unit_price'], 2);
                        }
                    }
                    unset($line);

                    $payload['items'] = array_filter($payload['items'], fn ($l) => ($l['quantity'] ?? 0) > 0);
                    $payload['items'] = array_values($payload['items']);
                }

                $sale = $this->saleService->createSale($payload);

                $job->update([
                    'status'            => 'synced',
                    'resolved_sale_id'  => $sale->id,
                    'resolved_at'       => now(),
                    'resolved_by'       => $actorId,
                    'resolution_action' => 'accept',
                    'synced_at'         => now(),
                ]);

                $this->audit->log(
                    action:     'offline_sync.conflict_resolved',
                    entityType: OfflineSyncJob::class,
                    entityId:   $job->id,
                    meta:       ['action' => 'accept', 'reference' => $job->client_reference, 'sale_id' => $sale->id],
                    actorId:    $actorId,
                );

            } catch (\Throwable $e) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Could not create sale: ' . $e->getMessage()], 422);
                }
                return back()->with('error', 'Could not create sale: ' . $e->getMessage());
            }
        } else {
            // void: reject the queued sale without creating it
            $job->update([
                'status'            => 'rejected',
                'resolved_at'       => now(),
                'resolved_by'       => $actorId,
                'resolution_action' => 'void',
                'conflict_data'     => array_merge($job->conflict_data ?? [], [
                    'void_reason' => $data['reason'] ?? 'Admin rejected',
                ]),
            ]);

            $this->audit->log(
                action:     'offline_sync.conflict_resolved',
                entityType: OfflineSyncJob::class,
                entityId:   $job->id,
                meta:       ['action' => 'void', 'reference' => $job->client_reference, 'reason' => $data['reason'] ?? null],
                actorId:    $actorId,
            );
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'action' => $data['action']]);
        }

        return redirect()->route('offline-sync.conflicts')
            ->with('success', 'Conflict resolved.');
    }
}
