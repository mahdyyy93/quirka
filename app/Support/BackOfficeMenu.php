<?php

namespace App\Support;

use App\Enums\DesignStatus;
use App\Enums\OrderStatus;
use App\Models\ArtistApplication;
use App\Models\ContactMessage;
use App\Models\Design;
use App\Models\Order;
use App\Models\User;

/**
 * The single source of truth for the back-office and artist studio navigation.
 *
 * Both the desktop sidebar and the mobile drawer render {@see self::for()}, so they can never
 * drift apart. Every item is gated by a permission from {@see PermissionRegistry}; badge counts
 * of pending work are gated by their own permission so artists never see platform-wide totals.
 */
class BackOfficeMenu
{
    /**
     * Permissions that make a user staff rather than an artist working in their studio.
     *
     * @var list<string>
     */
    private const STAFF_PERMISSIONS = [
        'designs.moderate',
        'catalog.view',
        'orders.view-all',
        'customers.view',
        'roles.view',
        'artist-applications.index',
        'pricing-limits.index',
        'revenue-report.index',
        'wallets.index',
        'fulfillment.manage',
        'discount-codes.view',
        'contact-messages.view',
    ];

    /**
     * Heroicons (outline, 24px) path data, keyed by icon name.
     *
     * @var array<string, string>
     */
    public const ICONS = [
        'envelope' => 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75',
        'photo' => 'm2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z',
        'tag' => 'M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z M6 6h.008v.008H6V6Z',
        'wallet' => 'M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3',
        'chart' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
        'check-badge' => 'M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z',
        'user' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
        'user-plus' => 'M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z',
        'shopping-bag' => 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z',
        'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'squares' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        'calculator' => 'M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V13.5Zm0 2.25h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V18Zm2.498-6.75h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V13.5Zm0 2.25h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V18Zm2.504-6.75h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V13.5Zm0 2.25h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V18Zm2.498-6.75h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V13.5ZM8.25 6h7.5v2.25h-7.5V6ZM12 2.25c-1.892 0-3.758.11-5.593.322C5.307 2.7 4.5 3.65 4.5 4.757V19.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25V4.757c0-1.108-.806-2.057-1.907-2.185A48.507 48.507 0 0 0 12 2.25Z',
        'adjustments' => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75',
        'banknotes' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z',
        'truck' => 'M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12',
        'shield' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
    ];

    /**
     * The full menu before any permission filtering.
     *
     * Staff see platform-wide "Orders" under Sales. Everyone else only ever sees orders containing
     * their own designs, so there it is "My sales" inside their Studio group.
     *
     * @return list<array{heading: string, items: list<array{label: string, route: string, active: list<string>, permission: string, icon: string, badge?: array{key: string, permission: string}}>}>
     */
    public static function definition(bool $isStaff = true): array
    {
        $menu = [
            [
                'heading' => 'Studio',
                'items' => [
                    ['label' => 'My designs', 'route' => 'designs.index', 'active' => ['designs.*', 'artist.designs.*'], 'permission' => 'designs.view', 'icon' => 'photo'],
                    ['label' => 'My pricing', 'route' => 'artist.pricing', 'active' => ['artist.pricing'], 'permission' => 'artist.pricing', 'icon' => 'tag'],
                    ['label' => 'My wallet', 'route' => 'artist.wallet', 'active' => ['artist.wallet'], 'permission' => 'artist.wallet', 'icon' => 'wallet'],
                    ['label' => 'My discount codes', 'route' => 'artist.discount-codes', 'active' => ['artist.discount-codes'], 'permission' => 'artist.discount-codes', 'icon' => 'tag'],
                    ['label' => 'My public profile', 'route' => 'artist.profile', 'active' => ['artist.profile'], 'permission' => 'artist.profile', 'icon' => 'user'],
                ],
            ],
            [
                'heading' => 'Overview',
                'items' => [
                    ['label' => 'Revenue report', 'route' => 'revenue-report.index', 'active' => ['revenue-report.*'], 'permission' => 'revenue-report.index', 'icon' => 'chart'],
                ],
            ],
            [
                'heading' => 'Moderation',
                'items' => [
                    ['label' => 'Review designs', 'route' => 'design-moderation.index', 'active' => ['design-moderation.*'], 'permission' => 'designs.moderate', 'icon' => 'check-badge', 'badge' => ['key' => 'designs.submitted', 'permission' => 'designs.moderate']],
                    ['label' => 'Artist applications', 'route' => 'artist-applications.index', 'active' => ['artist-applications.index'], 'permission' => 'artist-applications.index', 'icon' => 'user-plus', 'badge' => ['key' => 'artist-applications.active', 'permission' => 'artist-applications.index']],
                ],
            ],
            [
                'heading' => 'Sales',
                'items' => [
                    ['label' => 'Orders', 'route' => 'orders.index', 'active' => ['orders.*'], 'permission' => 'orders.view', 'icon' => 'shopping-bag', 'badge' => ['key' => 'orders.needs-attention', 'permission' => 'orders.view-all']],
                    ['label' => 'Clients', 'route' => 'customers.index', 'active' => ['customers.*'], 'permission' => 'customers.view', 'icon' => 'users'],
                    ['label' => 'Messages', 'route' => 'contact-messages.index', 'active' => ['contact-messages.*'], 'permission' => 'contact-messages.view', 'icon' => 'envelope', 'badge' => ['key' => 'contact-messages.open', 'permission' => 'contact-messages.view']],
                    ['label' => 'Discount codes', 'route' => 'discount-codes.index', 'active' => ['discount-codes.*'], 'permission' => 'discount-codes.view', 'icon' => 'tag'],
                ],
            ],
            [
                'heading' => 'Catalog',
                'items' => [
                    ['label' => 'Catalog', 'route' => 'catalog.index', 'active' => ['catalog.*'], 'permission' => 'catalog.view', 'icon' => 'squares'],
                    ['label' => 'Cost exceptions', 'route' => 'listing-costs.index', 'active' => ['listing-costs.*'], 'permission' => 'catalog.manage', 'icon' => 'calculator'],
                    ['label' => 'Pricing limits', 'route' => 'pricing-limits.index', 'active' => ['pricing-limits.*'], 'permission' => 'pricing-limits.index', 'icon' => 'adjustments'],
                ],
            ],
            [
                'heading' => 'Money',
                'items' => [
                    ['label' => 'Payouts & wallets', 'route' => 'wallets.index', 'active' => ['wallets.*'], 'permission' => 'wallets.index', 'icon' => 'banknotes'],
                    ['label' => 'Fulfillment', 'route' => 'fulfillment-settings.index', 'active' => ['fulfillment-settings.*'], 'permission' => 'fulfillment.manage', 'icon' => 'truck'],
                ],
            ],
            [
                'heading' => 'Access',
                'items' => [
                    ['label' => 'Permissions', 'route' => 'roles.index', 'active' => ['roles.*'], 'permission' => 'roles.view', 'icon' => 'shield'],
                ],
            ],
        ];

        if ($isStaff) {
            return $menu;
        }

        $mySales = ['label' => 'My sales', 'route' => 'orders.index', 'active' => ['orders.*'], 'permission' => 'orders.view', 'icon' => 'shopping-bag'];

        foreach ($menu as &$group) {
            if ($group['heading'] === 'Studio') {
                array_splice($group['items'], 1, 0, [$mySales]);
            } elseif ($group['heading'] === 'Sales') {
                $group['items'] = array_values(array_filter($group['items'], fn (array $item): bool => $item['route'] !== 'orders.index'));
            }
        }
        unset($group);

        return $menu;
    }

    /**
     * The menu a user may see, with resolved URLs, active state and pending-work counts.
     * Groups left empty after filtering are dropped.
     *
     * @return list<array{heading: string, items: list<array{label: string, url: string, active: bool, icon: string, badge: int, badge_key: ?string, decision_pending: bool}>}>
     */
    public static function for(User $user): array
    {
        $menu = [];
        $isStaff = self::title($user) === 'Back office';
        $pendingDecisions = $isStaff ? ProductionDecisions::pendingRoutes() : [];

        foreach (self::definition($isStaff) as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if (! $user->can($item['permission'])) {
                    continue;
                }

                $badgeKey = isset($item['badge']) && $user->can($item['badge']['permission'])
                    ? $item['badge']['key']
                    : null;

                $items[] = [
                    'label' => $item['label'],
                    'url' => route($item['route']),
                    'active' => request()->routeIs(...$item['active']),
                    'icon' => $item['icon'],
                    'badge' => $badgeKey === null ? 0 : self::badgeCount($badgeKey),
                    'badge_key' => $badgeKey,
                    'decision_pending' => in_array($item['route'], $pendingDecisions, true),
                ];
            }

            if ($items !== []) {
                $menu[] = ['heading' => $group['heading'], 'items' => $items];
            }
        }

        return $menu;
    }

    /**
     * "Back office" for staff, "Studio" for artists who only manage their own work.
     */
    public static function title(User $user): string
    {
        foreach (self::STAFF_PERMISSIONS as $permission) {
            if ($user->can($permission)) {
                return 'Back office';
            }
        }

        return 'Studio';
    }

    /**
     * The first page a user can open in the back office (staff skip their own studio),
     * or null when they can open none.
     */
    public static function homeUrl(User $user): ?string
    {
        $isStaff = self::title($user) === 'Back office';

        foreach (self::definition() as $group) {
            if ($isStaff && $group['heading'] === 'Studio') {
                continue;
            }

            foreach ($group['items'] as $item) {
                if ($user->can($item['permission'])) {
                    return route($item['route']);
                }
            }
        }

        return null;
    }

    /**
     * The pending-work count behind a badge. Pages that change it push the new value to the
     * sidebar with a "back-office-badge" browser event.
     */
    public static function badgeCount(string $key): int
    {
        return match ($key) {
            'designs.submitted' => Design::where('status', DesignStatus::SUBMITTED->value)->count(),
            'artist-applications.active' => ArtistApplication::active()->count(),
            'orders.needs-attention' => Order::whereIn('status', [
                OrderStatus::PENDING_VERIFICATION->value,
                OrderStatus::ON_HOLD->value,
            ])->count(),
            'contact-messages.open' => ContactMessage::open()->count(),
            default => 0,
        };
    }
}
