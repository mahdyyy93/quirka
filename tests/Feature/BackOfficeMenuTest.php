<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\ContactMessage;
use App\Models\Design;
use App\Models\Order;
use App\Models\User;
use App\Support\BackOfficeMenu;
use App\Support\PermissionRegistry;
use App\Support\ProductionDecisions;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BackOfficeMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_every_menu_item_uses_a_registered_permission_and_an_existing_route(): void
    {
        foreach (BackOfficeMenu::definition() as $group) {
            foreach ($group['items'] as $item) {
                $this->assertContains($item['permission'], PermissionRegistry::all(), "[{$item['label']}] uses an unregistered permission");
                $this->assertTrue(Route::has($item['route']), "[{$item['label']}] points at missing route [{$item['route']}]");

                if (isset($item['badge'])) {
                    $this->assertContains($item['badge']['permission'], PermissionRegistry::all(), "[{$item['label']}] badge uses an unregistered permission");
                }
            }
        }
    }

    public function test_every_production_decision_page_is_in_the_menu(): void
    {
        $routes = [];
        foreach (BackOfficeMenu::definition() as $group) {
            foreach ($group['items'] as $item) {
                $routes[] = $item['route'];
            }
        }

        foreach (ProductionDecisions::ROUTES as $route) {
            $this->assertContains($route, $routes);
        }
    }

    public function test_artist_gets_a_studio_without_staff_pages(): void
    {
        $artist = User::factory()->artist()->create();

        $labels = $this->labelsByGroup(BackOfficeMenu::for($artist));

        $this->assertSame([
            'Studio' => ['My designs', 'My sales', 'My pricing', 'My wallet', 'My discount codes', 'My public profile'],
        ], $labels);
        $this->assertSame('Studio', BackOfficeMenu::title($artist));
        $this->assertSame(route('designs.index'), BackOfficeMenu::homeUrl($artist));
    }

    public function test_studio_sidebar_shows_the_artists_profile_picture(): void
    {
        $artist = User::factory()->artist()->create();

        $this->actingAs($artist)
            ->get(route('designs.index'))
            ->assertOk()
            ->assertSee('data-test="sidebar-avatar"', false)
            ->assertSee($artist->profilePhotoUrl(), false);
    }

    public function test_manager_gets_the_back_office_starting_at_design_review(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $labels = $this->labelsByGroup(BackOfficeMenu::for($manager));

        $this->assertSame([
            'Studio' => ['My designs'],
            'Moderation' => ['Review designs'],
            'Sales' => ['Orders', 'Clients', 'Messages', 'Discount codes'],
            'Catalog' => ['Catalog'],
            'Access' => ['Permissions'],
        ], $labels);
        $this->assertSame('Back office', BackOfficeMenu::title($manager));
        $this->assertSame(route('design-moderation.index'), BackOfficeMenu::homeUrl($manager));
    }

    public function test_customer_has_no_back_office(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->assertSame([], BackOfficeMenu::for($customer));
        $this->assertNull(BackOfficeMenu::homeUrl($customer));
    }

    public function test_pending_work_badges_count_waiting_designs_and_orders(): void
    {
        $admin = User::factory()->admin()->create();
        Design::factory()->submitted()->count(2)->create();
        Design::factory()->draft()->create();
        Order::factory()->create(['status' => OrderStatus::PENDING_VERIFICATION]);
        Order::factory()->create(['status' => OrderStatus::ON_HOLD]);
        Order::factory()->create(['status' => OrderStatus::SHIPPED]);

        $badges = $this->badgesByLabel(BackOfficeMenu::for($admin));

        $this->assertSame(2, $badges['Review designs']);
        $this->assertSame(2, $badges['Orders']);
    }

    public function test_messages_badge_counts_open_contact_messages(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        ContactMessage::factory()->count(2)->create();
        ContactMessage::factory()->handled()->create();

        $this->assertSame(2, $this->badgesByLabel(BackOfficeMenu::for($manager))['Messages']);
    }

    public function test_artist_does_not_see_platform_wide_order_badge(): void
    {
        $artist = User::factory()->artist()->create();
        Order::factory()->create(['status' => OrderStatus::PENDING_VERIFICATION]);

        $badges = $this->badgesByLabel(BackOfficeMenu::for($artist));

        $this->assertSame(0, $badges['My sales']);
    }

    public function test_back_office_page_renders_sidebar_with_current_page_and_badge(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        Design::factory()->submitted()->count(3)->create();

        $response = $this->actingAs($manager)->get(route('design-moderation.index'));

        $response->assertOk();
        $response->assertSee('id="back-office-sidebar"', false);
        $response->assertSeeInOrder(['href="'.route('design-moderation.index').'"', 'aria-current="page"', 'Review designs', '3'], false);
        $response->assertDontSee('href="'.route('wallets.index').'"', false);
    }

    public function test_storefront_nav_links_staff_to_the_back_office_instead_of_listing_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('shop.index'));

        $response->assertOk();
        $response->assertSee('Back office');
        $response->assertDontSee('href="'.route('roles.index').'"', false);
    }

    public function test_storefront_nav_links_artists_to_their_studio(): void
    {
        $artist = User::factory()->artist()->create();

        $response = $this->actingAs($artist)->get(route('shop.index'));

        $response->assertOk();
        $response->assertSee('href="'.route('designs.index').'"', false);
        $response->assertSee('Studio');
        $response->assertDontSee('Back office');
    }

    public function test_storefront_nav_shows_no_workspace_link_to_customers(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->get(route('shop.index'));

        $response->assertOk();
        $response->assertDontSee('Back office');
        $response->assertDontSee('href="'.route('designs.index').'"', false);
    }

    /**
     * @param  list<array{heading: string, items: list<array{label: string, url: string, active: bool, icon: string, badge: int, decision_pending: bool}>}>  $menu
     * @return array<string, list<string>>
     */
    private function labelsByGroup(array $menu): array
    {
        $labels = [];
        foreach ($menu as $group) {
            $labels[$group['heading']] = array_column($group['items'], 'label');
        }

        return $labels;
    }

    /**
     * @param  list<array{heading: string, items: list<array{label: string, url: string, active: bool, icon: string, badge: int, decision_pending: bool}>}>  $menu
     * @return array<string, int>
     */
    private function badgesByLabel(array $menu): array
    {
        $badges = [];
        foreach ($menu as $group) {
            foreach ($group['items'] as $item) {
                $badges[$item['label']] = $item['badge'];
            }
        }

        return $badges;
    }
}
