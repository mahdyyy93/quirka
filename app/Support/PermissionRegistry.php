<?php

namespace App\Support;

/**
 * The single source of truth for permissions and the default roles built from them.
 *
 * Route `permission:` middleware, `can()` checks, the seeder and the route synchronizer must
 * only use names from this list (enforced by PermissionRegistryTest).
 */
class PermissionRegistry
{
    /**
     * @return array<string, list<string>> group => permission names
     */
    public static function groups(): array
    {
        return [
            'Designs' => [
                'designs.view',
                'designs.view-all',
                'designs.create',
                'designs.edit',
                'designs.delete',
                'designs.moderate',
                'designs.feature',
            ],
            'Catalog' => [
                'catalog.view',
                'catalog.manage',
            ],
            'Orders' => [
                'orders.view',
                'orders.view-all',
                'orders.update-status',
                'orders.verify-cod',
                'orders.verify-instapay',
                'orders.pay-fulfillment',
                'orders.cancel',
            ],
            'Customers' => [
                'customers.view',
            ],
            'Contact Messages' => [
                'contact-messages.view',
                'contact-messages.manage',
            ],
            'Roles & Permissions' => [
                'roles.view',
                'roles.create',
                'roles.edit',
                'roles.delete',
                'roles.assign-permissions',
                'permissions.create',
                'permissions.delete',
                'users.assign-role',
            ],
            'Artist Applications' => [
                'artist-applications.index',
                'artist-applications.under-review',
                'artist-applications.approve',
                'artist-applications.reject',
            ],
            'Fulfillment' => [
                'fulfillment.manage',
            ],
            'Pricing Limits' => [
                'pricing-limits.index',
            ],
            'Reports' => [
                'revenue-report.index',
            ],
            'Wallets' => [
                'wallets.index',
                'wallets.payout',
                'wallets.remittance',
            ],
            'Discount Codes' => [
                'discount-codes.view',
                'discount-codes.manage',
            ],
            'Artist' => [
                'artist.wallet',
                'artist.pricing',
                'artist.discount-codes',
                'artist.profile',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_merge(...array_values(self::groups()));
    }

    public static function groupOf(string $permission): ?string
    {
        foreach (self::groups() as $group => $permissions) {
            if (in_array($permission, $permissions, true)) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Default non-admin roles. `admin` always receives every permission; `customer` has none.
     *
     * @return array<string, list<string>> role => permission names
     */
    public static function roles(): array
    {
        return [
            'manager' => [
                'designs.view',
                'designs.view-all',
                'designs.create',
                'designs.edit',
                'designs.moderate',
                'catalog.view',
                'orders.view',
                'orders.view-all',
                'orders.update-status',
                'customers.view',
                'roles.view',
                'discount-codes.view',
                'contact-messages.view',
                'contact-messages.manage',
            ],
            // Own designs and own orders only; no order-status or payout powers.
            'artist' => [
                'designs.view',
                'designs.create',
                'designs.edit',
                'designs.delete',
                'orders.view',
                'artist.wallet',
                'artist.pricing',
                'artist.discount-codes',
                'artist.profile',
            ],
            'customer' => [],
        ];
    }

    /**
     * Legacy route-name permissions folded into the canonical names (see the rename migration).
     *
     * @return array<string, string> old => new
     */
    public static function legacyRenames(): array
    {
        return [
            'products.index' => 'designs.view',
            'products.list' => 'designs.view',
            'products.view' => 'designs.view',
            'products.view-all' => 'designs.view-all',
            'products.store' => 'designs.create',
            'products.create' => 'designs.create',
            'products.update' => 'designs.edit',
            'products.edit' => 'designs.edit',
            'products.toggle-availability' => 'designs.edit',
            'products.destroy' => 'designs.delete',
            'products.delete' => 'designs.delete',
            'products.toggle-featured' => 'designs.feature',
            'orders.index' => 'orders.view',
            'orders.list' => 'orders.view',
            'customers.index' => 'customers.view',
            'customers.list' => 'customers.view',
            'roles.index' => 'roles.view',
        ];
    }
}
