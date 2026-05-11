<?php

namespace App\Domain\Kernel\Services;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Models\CustomerLedgerEntry;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReturnService
{
    public function __construct(
        private readonly InventoryServiceInterface $inventory,
        private readonly AuditServiceInterface $audit,
    ) {}

    /**
     * Process a partial or full return against a posted sale.
     *
     * $payload keys:
     *   items         – [ sale_item_id => qty_to_return, ... ]  (zero-qty keys ignored)
     *   refund_method – 'cash' | 'account_credit'
     *   reason        – string|null
     */
    public function processReturn(Sale $sale, array $payload, ?int $userId = null): SaleReturn
    {
        if ($sale->status !== 'posted') {
            throw new RuntimeException('Only posted sales can be returned.');
        }

        $items = collect($payload['items'] ?? [])
            ->map(fn($qty) => (float) $qty)
            ->filter(fn($qty) => $qty > 0);

        if ($items->isEmpty()) {
            throw new RuntimeException('Select at least one item to return.');
        }

        return DB::transaction(function () use ($sale, $payload, $items, $userId) {
            $totalRefund = 0.0;
            $returnRows  = [];

            foreach ($items as $saleItemId => $qty) {
                $saleItem = $sale->items->firstWhere('id', (int) $saleItemId);

                if (! $saleItem) {
                    throw new RuntimeException("Item {$saleItemId} does not belong to this sale.");
                }

                $alreadyReturned = SaleReturnItem::query()
                    ->where('sale_item_id', $saleItem->id)
                    ->sum('quantity');

                $maxReturnable = (float) $saleItem->quantity - (float) $alreadyReturned;

                if ($qty > $maxReturnable + 0.0001) {
                    throw new RuntimeException(
                        "Return qty for '{$saleItem->description}' exceeds returnable amount ({$maxReturnable})."
                    );
                }

                $lineTotal    = round($qty * (float) $saleItem->unit_price, 2);
                $totalRefund += $lineTotal;

                $returnRows[] = [
                    'sale_item_id' => $saleItem->id,
                    'quantity'     => $qty,
                    'unit_price'   => (float) $saleItem->unit_price,
                    'line_total'   => $lineTotal,
                ];

                // Restore inventory
                if ($saleItem->line_type === 'product' && $saleItem->product_id) {
                    $this->inventory->adjustStock(
                        productId:     $saleItem->product_id,
                        deltaQuantity: $qty,
                        movementType:  'return',
                        reason:        "Return — {$sale->reference}",
                        actorId:       $userId,
                    );
                }

                if ($saleItem->line_type === 'bundle' && $saleItem->bundle_id) {
                    // Restore component lines proportionally
                    $ratio      = $qty / (float) $saleItem->quantity;
                    $components = $sale->items
                        ->where('line_type', 'component')
                        ->where('bundle_id', $saleItem->bundle_id);

                    foreach ($components as $comp) {
                        if (! $comp->product_id) continue;
                        $restoreQty = round((float) $comp->quantity * $ratio, 4);
                        if ($restoreQty <= 0) continue;
                        $this->inventory->adjustStock(
                            productId:     $comp->product_id,
                            deltaQuantity: $restoreQty,
                            movementType:  'return',
                            reason:        "Return — {$sale->reference} (bundle component)",
                            actorId:       $userId,
                        );
                    }
                }
            }

            $return = SaleReturn::create([
                'sale_id'       => $sale->id,
                'processed_by'  => $userId,
                'refund_method' => $payload['refund_method'] ?? 'cash',
                'total_refund'  => $totalRefund,
                'reason'        => $payload['reason'] ?? null,
            ]);

            foreach ($returnRows as $row) {
                $return->items()->create($row);
            }

            // Account-credit refund: reduce customer's outstanding balance
            if (($payload['refund_method'] ?? 'cash') === 'account_credit' && $sale->customer_id) {
                CustomerLedgerEntry::create([
                    'customer_id' => $sale->customer_id,
                    'entry_type'  => 'credit',
                    'amount'      => $totalRefund,
                    'description' => "Return — {$sale->reference}",
                    'sale_id'     => $sale->id,
                    'recorded_by' => $userId,
                    'entry_date'  => now(),
                ]);
            }

            $this->audit->log(
                'sale.return',
                'sale',
                $sale->id,
                [
                    'return_id'     => $return->id,
                    'total_refund'  => $totalRefund,
                    'refund_method' => $payload['refund_method'] ?? 'cash',
                ],
                $userId,
            );

            return $return;
        });
    }
}
