<?php

namespace App\Domain\Kernel\Contracts;

use App\Models\Sale;

interface SaleServiceInterface
{
    /**
     * Persist a complete sale in a single DB transaction.
     *
     * Expected $payload shape (mirrors StoreSaleRequest validated output):
     * [
     *   'reference'      => string,
     *   'cashier_id'     => ?int,
     *   'customer_name'  => ?string,
     *   'total'          => float,
     *   'amount_paid'    => float,
     *   'payment_method' => string,   // 'cash'
     *   'sold_at'        => ?string,
     *   'items'          => [
     *     [
     *       'product_id'          => ?int,
     *       'bundle_id'           => ?int,
     *       'line_type'           => string,  // 'product'|'bundle'|'component'
     *       'description'         => string,
     *       'unit'                => string,
     *       'quantity'            => float,
     *       'calculated_quantity' => ?float,
     *       'unit_price'          => float,
     *       'original_unit_price' => ?float,
     *       'discount_amount'     => float,
     *       'line_total'          => float,
     *       'notes'               => ?string,
     *     ],
     *     ...
     *   ],
     * ]
     *
     * The service will:
     *  1. Validate stock availability for every product/bundle line.
     *  2. Persist the Sale + SaleItem rows.
     *  3. Deduct inventory via InventoryService (one movement per product line).
     *  4. Write an audit log entry.
     *  5. Return the fully-loaded Sale model.
     *
     * @throws \App\Domain\Kernel\Exceptions\SaleValidationException
     * @throws \App\Domain\Kernel\Exceptions\InsufficientStockException
     */
    public function createSale(array $payload): Sale;

    /**
     * Validate a sale payload without persisting anything.
     *
     * @param  bool  $preflightOnly  When true, skips reference/total checks (used for cart pre-flight).
     * @return array<string, string[]>  Empty array = valid; otherwise field-keyed errors.
     */
    public function validateSale(array $payload, bool $preflightOnly = false): array;

    /**
     * Void a posted sale, restore inventory, and write audit logs.
     *
     * @throws \App\Domain\Kernel\Exceptions\SaleValidationException  if sale is already void
     */
    public function voidSale(int $saleId, string $reason, ?int $actorId = null): Sale;
}
