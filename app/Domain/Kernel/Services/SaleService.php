<?php

namespace App\Domain\Kernel\Services;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Domain\Kernel\Contracts\SaleServiceInterface;
use App\Domain\Kernel\Enums\RoleSlug;
use App\Domain\Kernel\Exceptions\InsufficientStockException;
use App\Domain\Kernel\Exceptions\SaleValidationException;
use App\Models\PriceOverride;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates the full sale lifecycle.
 *
 * KERNEL RULE: All sale creation and voiding MUST go through this service.
 * No controller or job may INSERT into sales/sale_items directly.
 */
class SaleService implements SaleServiceInterface
{
    public function __construct(
        private readonly InventoryServiceInterface $inventory,
        private readonly AuditServiceInterface $audit,
    ) {}

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    public function createSale(array $payload): Sale
    {
        $errors = $this->validateSale($payload);

        if (! empty($errors)) {
            throw new SaleValidationException($errors);
        }

        $payload = $this->reconcilePayloadTotals($payload);

        return DB::transaction(function () use ($payload): Sale {
            $items = $payload['items'] ?? [];

            // 1. Persist the Sale header.
            /** @var Sale $sale */
            $sale = Sale::query()->create([
                'reference'      => $payload['reference'],
                'cashier_id'     => $payload['cashier_id'] ?? null,
                'customer_id'    => $payload['customer_id'] ?? null,
                'customer_name'  => $payload['customer_name'] ?? null,
                'subtotal'       => $payload['subtotal'],
                'discount_total' => $payload['discount_total'],
                'tax_total'      => $payload['tax_total'] ?? 0.0,
                'total'          => $payload['total'],
                'amount_paid'    => $payload['amount_paid'] ?? $payload['total'],
                'change_due'     => $payload['change_due'] ?? max(($payload['amount_paid'] ?? $payload['total']) - $payload['total'], 0.0),
                'payment_method' => $payload['payment_method'] ?? 'cash',
                'status'         => 'posted',
                'synced'         => $payload['synced'] ?? true,
                'sold_at'        => $payload['sold_at'] ?? now(),
                'meta'           => $payload['meta'] ?? null,
            ]);

            // 2. Persist line items and deduct inventory.
            foreach ($items as $line) {
                $lineType = $line['line_type'] ?? 'product';

                /** @var SaleItem $saleItem */
                $saleItem = $sale->items()->create([
                    'product_id'          => $line['product_id'] ?? null,
                    'bundle_id'           => $line['bundle_id'] ?? null,
                    'line_type'           => $lineType,
                    'description'         => $line['description'],
                    'unit'                => $line['unit'],
                    'calculated_quantity' => $line['calculated_quantity'] ?? null,
                    'quantity'            => $line['quantity'],
                    'unit_price'          => $line['unit_price'],
                    'original_unit_price' => $line['original_unit_price'] ?? null,
                    'discount_amount'     => $line['discount_amount'] ?? 0.0,
                    'tax_amount'          => $line['tax_amount'] ?? 0.0,
                    'line_total'          => $line['line_total'],
                    'notes'               => $line['notes'] ?? null,
                    'meta'                => $line['meta'] ?? null,
                ]);

                // Persist price override audit record when unit price was changed.
                $originalPrice = (float) ($line['original_unit_price'] ?? $line['unit_price']);
                $finalPrice    = (float) $line['unit_price'];

                if (isset($line['original_unit_price']) && $originalPrice !== $finalPrice) {
                    // Enforce role-based override caps (Phase E).
                    $this->enforceOverrideCap($sale->cashier_id, $originalPrice, $finalPrice, $line['quantity']);

                    $discountAmount = max($originalPrice - $finalPrice, 0.0) * (float) $line['quantity'];
                    $discountPct    = $originalPrice > 0
                        ? round(abs($originalPrice - $finalPrice) / $originalPrice * 100, 3)
                        : 0.0;

                    PriceOverride::query()->create([
                        'sale_id'        => $sale->id,
                        'sale_item_id'   => $saleItem->id,
                        'actor_id'       => $line['override_actor_id'] ?? $sale->cashier_id,
                        'original_price' => $originalPrice,
                        'override_price' => $finalPrice,
                        'discount_amount' => $discountAmount,
                        'discount_percent' => $discountPct,
                        'reason'         => $line['override_reason'] ?? null,
                        'overridden_at'  => now(),
                    ]);
                }

                // 3. Deduct inventory for product and component lines only.
                //    Bundle header lines are display-only; components carry the deduction.
                if ($lineType === 'product' && isset($line['product_id'])) {
                    $this->inventory->adjustStock(
                        productId:     (int) $line['product_id'],
                        deltaQuantity: -(float) $line['quantity'],
                        movementType:  'sale',
                        reason:        "Sale {$sale->reference}",
                        actorId:       $sale->cashier_id,
                        source:        $sale,
                        unit:          $line['unit'],
                    );
                } elseif ($lineType === 'component' && isset($line['product_id'])) {
                    // Component lines from bundle expansion — deduct individually.
                    $this->inventory->adjustStock(
                        productId:     (int) $line['product_id'],
                        deltaQuantity: -(float) $line['quantity'],
                        movementType:  'sale',
                        reason:        "Bundle component — Sale {$sale->reference}",
                        actorId:       $sale->cashier_id,
                        source:        $sale,
                        unit:          $line['unit'],
                    );
                }
            }

            // 4. Audit log.
            $this->audit->log(
                action:     'sale.created',
                entityType: Sale::class,
                entityId:   $sale->id,
                meta:       ['reference' => $sale->reference, 'total' => $sale->total],
                actorId:    $sale->cashier_id,
            );

            return $sale->load('items');
        });
    }

    // -------------------------------------------------------------------------
    // Price override cap enforcement (Phase E)
    // -------------------------------------------------------------------------

    /**
     * Enforce role-based price override caps.
     * Throws SaleValidationException if the override exceeds the actor's allowed percentage.
     */
    private function enforceOverrideCap(?int $actorId, float $originalPrice, float $finalPrice, float $quantity): void
    {
        if (! $actorId) {
            // No actor — allow (system or edge case)
            return;
        }

        $user = User::query()->with('roles')->find($actorId);
        if (! $user) {
            // User not found — allow but log
            $this->audit->log('sale.override_cap_check_failed', 'user', $actorId, [
                'reason' => 'actor_user_not_found',
                'original_price' => $originalPrice,
                'final_price' => $finalPrice,
            ]);
            return;
        }

        $roleSlug = $user->primaryRole();
        if (! $roleSlug) {
            // No role — deny
            throw new SaleValidationException(['override' => ['User has no assigned role.']]);
        }

        $role = \App\Domain\Kernel\Enums\RoleSlug::tryFrom($roleSlug);
        if (! $role) {
            throw new SaleValidationException(['override' => ['Invalid role assigned to user.']]);
        }

        $maxPercent = $role->maxOverridePercent();
        $discountPercent = $originalPrice > 0
            ? (($originalPrice - $finalPrice) / $originalPrice) * 100
            : 0.0;

        if ($discountPercent > $maxPercent) {
            $this->audit->log('sale.override_cap_exceeded', 'user', $actorId, [
                'role' => $roleSlug,
                'max_percent' => $maxPercent,
                'attempted_percent' => round($discountPercent, 2),
                'original_price' => $originalPrice,
                'final_price' => $finalPrice,
                'quantity' => $quantity,
            ]);

            throw new SaleValidationException([
                'override' => ["Price override of {$discountPercent}% exceeds your role limit of {$maxPercent}%. Contact a manager for approval."],
            ]);
        }
    }

    public function validateSale(array $payload, bool $preflightOnly = false): array
    {
        $errors = [];

        if (! $preflightOnly && empty($payload['reference'])) {
            $errors['reference'][] = 'A sale reference is required.';
        }

        if (! $preflightOnly && (! isset($payload['total']) || $payload['total'] < 0)) {
            $errors['total'][] = 'Sale total must be a non-negative number.';
        }

        $items = $payload['items'] ?? [];

        if (empty($items)) {
            $errors['items'][] = 'A sale must have at least one line item.';

            return $errors;
        }

        foreach ($items as $index => $line) {
            $lineType = $line['line_type'] ?? 'product';

            // Stock check for product and component lines.
            if (in_array($lineType, ['product', 'component'], true) && isset($line['product_id'])) {
                $qty = (float) ($line['quantity'] ?? 0);

                if (! $this->inventory->hasStock((int) $line['product_id'], $qty)) {
                    $available = $this->inventory->getStock((int) $line['product_id']);
                    $errors["items.{$index}.quantity"][] =
                        "Insufficient stock for product #{$line['product_id']}: "
                        . "requested {$qty}, available {$available}.";
                }
            }

            // Bundle header lines: verify the bundle has enough assembled sets.
            if ($lineType === 'bundle' && isset($line['bundle_id'])) {
                $qty       = (float) ($line['quantity'] ?? 0);
                $available = $this->inventory->availableBundleQuantity((int) $line['bundle_id']);

                if ($available < $qty) {
                    $errors["items.{$index}.quantity"][] =
                        "Insufficient stock for bundle #{$line['bundle_id']}: "
                        . "requested {$qty}, available {$available} sets.";
                }
            }

            // Server-side price override cap enforcement.
            if (isset($line['original_unit_price'], $line['unit_price'])) {
                $originalPrice = (float) $line['original_unit_price'];
                $finalPrice    = (float) $line['unit_price'];

                if ($originalPrice > 0 && $finalPrice < $originalPrice) {
                    $discountPct = ($originalPrice - $finalPrice) / $originalPrice * 100;
                    $actorId     = $payload['cashier_id'] ?? null;
                    $maxPct      = $this->resolveMaxDiscountPercent($actorId);

                    if ($maxPct !== null && $discountPct > $maxPct) {
                        $errors["items.{$index}.unit_price"][] =
                            "Discount of {$discountPct}% exceeds your role limit of {$maxPct}%.";
                    }
                }
            }

            if (! $preflightOnly) {
                $expectedLineTotal = round((float) ($line['unit_price'] ?? 0) * (float) ($line['quantity'] ?? 0), 2);
                $submittedLineTotal = round((float) ($line['line_total'] ?? 0), 2);

                if (abs($submittedLineTotal - $expectedLineTotal) > 0.01) {
                    $errors["items.{$index}.line_total"][] = 'Line total does not match unit price and quantity.';
                }
            }
        }

        if (! $preflightOnly && isset($payload['total'])) {
            $reconciled = $this->reconcilePayloadTotals($payload);
            $submittedTotal = round((float) $payload['total'], 2);
            $expectedTotal = round((float) $reconciled['total'], 2);

            if (abs($submittedTotal - $expectedTotal) > 0.01) {
                $errors['total'][] = 'Sale total does not match the sum of sale lines.';
            }
        }

        return $errors;
    }

    public function voidSale(int $saleId, string $reason, ?int $actorId = null): Sale
    {
        return DB::transaction(function () use ($saleId, $reason, $actorId): Sale {
            /** @var Sale $sale */
            $sale = Sale::query()->with('items')->findOrFail($saleId);

            if ($sale->status === 'void') {
                throw new SaleValidationException(
                    errors: ['status' => ['Sale is already void.']],
                    message: 'Sale is already void.',
                );
            }

            // Restore inventory for every product/component line.
            foreach ($sale->items as $item) {
                /** @var \App\Models\SaleItem $item */
                $lineType = $item->line_type;

                if (in_array($lineType, ['product', 'component'], true) && $item->product_id) {
                    $this->inventory->adjustStock(
                        productId:     $item->product_id,
                        deltaQuantity: (float) $item->quantity,   // positive = restore
                        movementType:  'return',
                        reason:        "Void of Sale {$sale->reference}: {$reason}",
                        actorId:       $actorId,
                        source:        $sale,
                        unit:          $item->unit,
                    );
                }
            }

            // Mark the sale void.
            $sale->status = 'void';
            $sale->meta   = array_merge($sale->meta ?? [], [
                'void_reason' => $reason,
                'voided_by'   => $actorId,
                'voided_at'   => now()->toIso8601String(),
            ]);
            $sale->save();

            // Audit log.
            $this->audit->log(
                action:     'sale.voided',
                entityType: Sale::class,
                entityId:   $sale->id,
                meta:       ['reference' => $sale->reference, 'reason' => $reason],
                actorId:    $actorId,
            );

            return $sale->refresh();
        });
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /** @param array<int, array<string, mixed>> $items */
    private function computeSubtotal(array $items): float
    {
        return array_reduce(
            $items,
            fn (float $carry, array $line) => $carry + round(
                (float) ($line['quantity'] ?? 0) * (float) ($line['original_unit_price'] ?? $line['unit_price'] ?? 0),
                2
            ),
            0.0
        );
    }

    /** @param array<int, array<string, mixed>> $items */
    private function computeDiscountTotal(array $items): float
    {
        return array_reduce(
            $items,
            function (float $carry, array $line): float {
                $qty      = (float) ($line['quantity'] ?? 0);
                $original = (float) ($line['original_unit_price'] ?? $line['unit_price'] ?? 0);
                $current  = (float) ($line['unit_price'] ?? 0);
                return $carry + round(max($qty * ($original - $current), 0.0), 2);
            },
            0.0
        );
    }

    /**
     * Recompute money fields from line quantities and prices so persisted totals
     * are server-authoritative even if the browser submits stale values.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function reconcilePayloadTotals(array $payload): array
    {
        $items = $payload['items'] ?? [];

        foreach ($items as $index => $line) {
            $quantity = (float) ($line['quantity'] ?? 0);
            $unitPrice = (float) ($line['unit_price'] ?? 0);

            $items[$index]['line_total'] = round(max($quantity * $unitPrice, 0.0), 2);
            $items[$index]['discount_amount'] = max((float) ($line['discount_amount'] ?? 0), 0.0);
        }

        $taxTotal = max((float) ($payload['tax_total'] ?? 0), 0.0);

        $payload['items'] = $items;
        $payload['subtotal'] = round($this->computeSubtotal($items), 2);
        $payload['discount_total'] = round($this->computeDiscountTotal($items), 2);
        $payload['tax_total'] = $taxTotal;
        $payload['total'] = round(max($payload['subtotal'] - $payload['discount_total'] + $taxTotal, 0.0), 2);

        if (isset($payload['amount_paid'])) {
            $payload['change_due'] = round(max((float) $payload['amount_paid'] - (float) $payload['total'], 0.0), 2);
        }

        return $payload;
    }

    /**
     * Resolve the maximum discount percentage for a given actor.
     * Returns null for unlimited (admin), or the cap percentage.
     */
    private function resolveMaxDiscountPercent(?int $actorId): ?float
    {
        if ($actorId === null) {
            return RoleSlug::Cashier->maxDiscountPercent(); // default to most restrictive
        }

        /** @var User|null $actor */
        $actor = User::query()->with('roles')->find($actorId);

        if (! $actor) {
            return RoleSlug::Cashier->maxDiscountPercent();
        }

        $primarySlug = $actor->primaryRole();

        if ($primarySlug === null) {
            return RoleSlug::Cashier->maxDiscountPercent();
        }

        $role = RoleSlug::tryFrom($primarySlug);

        return $role?->maxDiscountPercent();
    }
}
