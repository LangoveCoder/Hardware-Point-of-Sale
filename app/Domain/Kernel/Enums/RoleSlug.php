<?php

namespace App\Domain\Kernel\Enums;

/**
 * Canonical role slugs used throughout the application.
 * These must match the slugs seeded in the roles table.
 */
enum RoleSlug: string
{
    case Admin    = 'admin';
    case Manager  = 'manager';
    case Cashier  = 'cashier';

    /**
     * Roles that can access the POS and create sales.
     *
     * @return self[]
     */
    public static function posRoles(): array
    {
        return [self::Admin, self::Manager, self::Cashier];
    }

    /**
     * Roles that can manage products, categories, and bundles.
     *
     * @return self[]
     */
    public static function productManagementRoles(): array
    {
        return [self::Admin, self::Manager];
    }

    /**
     * Roles that can enter purchases and adjust inventory.
     *
     * @return self[]
     */
    public static function inventoryRoles(): array
    {
        return [self::Admin, self::Manager];
    }

    /**
     * Roles that can view reports.
     *
     * @return self[]
     */
    public static function reportRoles(): array
    {
        return [self::Admin, self::Manager];
    }

    /**
     * Roles that can manage users (create/edit/deactivate).
     *
     * @return self[]
     */
    public static function userManagementRoles(): array
    {
        return [self::Admin];
    }

    /**
     * Roles that can void sales.
     *
     * @return self[]
     */
    public static function voidRoles(): array
    {
        return [self::Admin, self::Manager];
    }

    /**
     * Roles that can delete transactions (admin only, with audit).
     *
     * @return self[]
     */
    public static function deleteRoles(): array
    {
        return [self::Admin];
    }

    /**
     * Maximum price override percentage for this role.
     */
    public function maxOverridePercent(): float
    {
        return match ($this) {
            self::Admin   => 100.0, // unlimited
            self::Manager => 20.0,
            self::Cashier => 5.0,
        };
    }

    /**
     * Whether this role requires manager approval for overrides above their cap.
     */
    public function requiresApprovalForOverride(): bool
    {
        return match ($this) {
            self::Admin   => false,
            self::Manager => false,
            self::Cashier => true, // cashier needs approval for overrides >5%
        };
    }

    /**
     * Roles that can apply price overrides.
     * Cashiers can override up to 5 %; managers up to 20 %; admins unlimited.
     * The cap enforcement lives in PricingService / checkout flow.
     *
     * @return self[]
     */
    public static function priceOverrideRoles(): array
    {
        return [self::Admin, self::Manager, self::Cashier];
    }

    /**
     * Maximum discount percentage allowed for this role.
     * Returns null for unlimited (admin).
     */
    public function maxDiscountPercent(): ?float
    {
        return match ($this) {
            self::Admin   => null,   // unlimited
            self::Manager => 20.0,
            self::Cashier => 5.0,
        };
    }

    /** @return string[] */
    public static function slugs(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }
}
