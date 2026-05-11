<?php

namespace App\Domain\Kernel\Services;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Domain\Kernel\Contracts\PurchaseServiceInterface;
use App\Domain\Kernel\Exceptions\SaleValidationException;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates the purchase lifecycle.
 *
 * KERNEL RULE: All stock-in movements from purchases MUST go through this service.
 */
class PurchaseService implements PurchaseServiceInterface
{
    public function __construct(
        private readonly InventoryServiceInterface $inventory,
        private readonly AuditServiceInterface $audit,
    ) {}

    public function receivePurchase(array $payload, ?int $actorId = null): Purchase
    {
        return DB::transaction(function () use ($payload, $actorId): Purchase {
            $items = $payload['items'] ?? [];

            // 1. Create the purchase header.
            /** @var Purchase $purchase */
            $purchase = Purchase::query()->create([
                'reference'      => $payload['reference'],
                'supplier_name'  => $payload['supplier_name'],
                'supplier_phone' => $payload['supplier_phone'] ?? null,
                'created_by'     => $actorId,
                'invoice_date'   => $payload['invoice_date'] ?? now()->toDateString(),
                'subtotal'       => $payload['subtotal'] ?? $this->computeSubtotal($items),
                'total'          => $payload['total'],
                'amount_paid'    => $payload['amount_paid'] ?? 0.0,
                'status'         => 'received',
                'payment_status' => $payload['payment_status'] ?? 'pending',
                'received_at'    => now(),
                'meta'           => $payload['meta'] ?? null,
            ]);

            // 2. Create line items and increase stock.
            foreach ($items as $line) {
                /** @var PurchaseItem $item */
                $item = $purchase->items()->create([
                    'product_id'    => $line['product_id'],
                    'unit'          => $line['unit'],
                    'quantity'      => $line['quantity'],
                    'base_quantity' => $line['base_quantity'],
                    'unit_cost'     => $line['unit_cost'],
                    'line_total'    => $line['line_total'],
                    'expiry_date'   => $line['expiry_date'] ?? null,
                    'meta'          => $line['meta'] ?? null,
                ]);

                // Stock in — always positive delta.
                $this->inventory->adjustStock(
                    productId:     (int) $line['product_id'],
                    deltaQuantity: (float) $line['base_quantity'],
                    movementType:  'purchase',
                    reason:        "Purchase {$purchase->reference}",
                    actorId:       $actorId,
                    source:        $purchase,
                    unitCost:      (float) $line['unit_cost'],
                    unit:          $line['unit'],
                );
            }

            // 3. Audit log.
            $this->audit->log(
                action:     'purchase.received',
                entityType: Purchase::class,
                entityId:   $purchase->id,
                meta:       [
                    'reference'     => $purchase->reference,
                    'supplier'      => $purchase->supplier_name,
                    'total'         => $purchase->total,
                    'item_count'    => count($items),
                ],
                actorId: $actorId,
            );

            return $purchase->load('items');
        });
    }

    public function finalizePurchase(int $purchaseId, ?int $actorId = null): Purchase
    {
        return DB::transaction(function () use ($purchaseId, $actorId): Purchase {
            /** @var Purchase $purchase */
            $purchase = Purchase::query()->with('items')->findOrFail($purchaseId);

            if ($purchase->status !== 'draft') {
                throw new SaleValidationException(
                    errors: ['status' => ["Purchase is already {$purchase->status}."]],
                    message: "Purchase is already {$purchase->status}.",
                );
            }

            // Post stock movements for each item.
            foreach ($purchase->items as $item) {
                /** @var PurchaseItem $item */
                $this->inventory->adjustStock(
                    productId:     $item->product_id,
                    deltaQuantity: (float) $item->base_quantity,
                    movementType:  'purchase',
                    reason:        "Purchase finalized {$purchase->reference}",
                    actorId:       $actorId,
                    source:        $purchase,
                    unitCost:      (float) $item->unit_cost,
                    unit:          $item->unit,
                );
            }

            $purchase->status      = 'received';
            $purchase->received_at = now();
            $purchase->save();

            $this->audit->log(
                action:     'purchase.finalized',
                entityType: Purchase::class,
                entityId:   $purchase->id,
                meta:       ['reference' => $purchase->reference],
                actorId:    $actorId,
            );

            return $purchase->refresh();
        });
    }

    /** @param array<int, array<string, mixed>> $items */
    private function computeSubtotal(array $items): float
    {
        return array_reduce(
            $items,
            fn (float $carry, array $line) => $carry + (float) ($line['line_total'] ?? 0.0),
            0.0
        );
    }
}
