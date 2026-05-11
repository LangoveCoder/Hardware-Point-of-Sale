<?php

namespace App\Domain\Kernel\Contracts;

use App\Models\Purchase;

interface PurchaseServiceInterface
{
    /**
     * Persist a purchase header + items and increase stock atomically.
     *
     * Expected $payload shape:
     * [
     *   'reference'      => string,
     *   'supplier_name'  => string,
     *   'supplier_phone' => ?string,
     *   'invoice_date'   => ?string,
     *   'total'          => float,
     *   'amount_paid'    => float,
     *   'payment_status' => string,  // 'pending'|'paid'|'partial'
     *   'items'          => [
     *     [
     *       'product_id'    => int,
     *       'unit'          => string,
     *       'quantity'      => float,   // in the supplied unit
     *       'base_quantity' => float,   // in base unit (pre-converted by caller)
     *       'unit_cost'     => float,
     *       'line_total'    => float,
     *     ],
     *     ...
     *   ],
     * ]
     *
     * On finalize (status = 'received'):
     *   - Creates purchase + purchase_items rows.
     *   - Calls InventoryService::adjustStock() for each item (positive delta).
     *   - Writes audit log.
     *
     * @throws \App\Domain\Kernel\Exceptions\SaleValidationException  on validation failure
     */
    public function receivePurchase(array $payload, ?int $actorId = null): Purchase;

    /**
     * Mark a draft purchase as received and post stock movements.
     *
     * @throws \App\Domain\Kernel\Exceptions\SaleValidationException  if already received/cancelled
     */
    public function finalizePurchase(int $purchaseId, ?int $actorId = null): Purchase;
}
