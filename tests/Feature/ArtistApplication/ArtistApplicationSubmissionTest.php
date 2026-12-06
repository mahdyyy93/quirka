<?php

namespace Tests\Feature\ArtistApplication;

use App\Enums\ArtistApplicationStatus;
use App\Livewire\Artist\BecomeArtist;
use App\Models\ArtistApplication;
use App\Models\Role;
use App\Models\User;
use App\Services\ArtistApplicationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArtistApplicationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function createCustomer(): User
    {
        $customerRole = Role::findByName('customer');

        return User::factory()->create([
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'artist_display_name' => 'Nadia Khalil Studio',
            'short_bio' => 'Cairo-based contemporary illustrator blending architectural linework with warm desert palettes.',
            'artistic_styles' => ['Minimalist', 'Contemporary', 'Neo-Calligraphy'],
            'portfolio_links' => [
                ['platform' => 'Instagram', 'url' => 'https://instagram.com/nadiakhalil.art'],
                ['platform' => 'Behance', 'url' => 'https://behance.net/nadiakhalil'],
            ],
            'why_join_quirka' => 'I want to offer archival prints in Egypt without managing framing and courier logistics.',
            'sold_online_before' => true,
            'previous_sales_channels' => 'Instagram direct orders and Cairo design markets',
            'marketplace_expectations' => 'Transparent pricing, quality framing, and a curated gallery audience.',
            'accept_policy' => true,
            'confirm_accuracy' => true,
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login_from_application_page(): void
    {
        $this->get(route('artist-applications.create'))
            ->assertRedirect(route('login'));

        $this->postJson(route('artist-applications.store'), $this->validPayload())
            ->assertStatus(401);
    }

    public function test_entry_points_appear_on_storefront_navigation_and_profile_for_customers(): void
    {
        $customer = $this->createCustomer();

        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee('Become an artist / sell with us')
            ->assertSee('Sell your designs');

        $this->actingAs($customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Become a Quirka Artist')
            ->assertSee(route('artist-applications.create'));
    }

    public function test_customer_can_render_become_an_artist_page_with_policy_and_disabled_submit(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->get(route('artist-applications.create'))
            ->assertOk()
            ->assertSee('Become a Quirka Artist')
            ->assertSee('Quirka Artist Policy')
            ->assertSee('14 days after successful order delivery')
            ->assertSee((string) config('artist_application.policy_version'));
    }

    public function test_customer_can_submit_application_via_livewire_with_custom_style_and_links(): void
    {
        $customer = $this->createCustomer();

        Livewire::actingAs($customer)
            ->test(BecomeArtist::class)
            ->set('artist_display_name', 'Tarek El-Masry')
            ->set('short_bio', 'Visual artist exploring Egyptian brutalism, geometry, and archival ink printmaking.')
            ->call('toggleStyle', 'Geometric')
            ->set('custom_style_input', 'Brutalist Ink')
            ->call('addCustomStyle')
            ->set('portfolio_links.0.platform', 'Other')
            ->set('portfolio_links.0.custom_platform', 'Cara')
            ->set('portfolio_links.0.url', 'https://cara.app/tarek')
            ->call('addPortfolioLink')
            ->set('portfolio_links.1.platform', 'Instagram')
            ->set('portfolio_links.1.url', 'https://instagram.com/tarekelmasry')
            ->set('why_join_quirka', 'I want a trusted Egyptian print-on-demand gallery to distribute museum-grade editions.')
            ->set('sold_online_before', '1')
            ->set('previous_sales_channels', 'Local pop-up exhibitions')
            ->set('marketplace_expectations', 'Consistent print quality and reliable collector support across Egypt.')
            ->set('accept_policy', true)
            ->set('confirm_accuracy', true)
            ->assertSet('isSubmittable', true)
            ->call('submit')
            ->assertHasNoErrors();

        $application = ArtistApplication::where('user_id', $customer->id)->first();
        $this->assertNotNull($application);
        $this->assertEquals(ArtistApplicationStatus::PENDING, $application->status);
        $this->assertEquals($customer->id, $application->active_user_id);
        $this->assertEquals(['Geometric', 'Brutalist Ink'], $application->artistic_styles);
        $this->assertEquals([
            ['platform' => 'Cara', 'url' => 'https://cara.app/tarek'],
            ['platform' => 'Instagram', 'url' => 'https://instagram.com/tarekelmasry'],
        ], $application->portfolio_links);
        $this->assertEquals(config('artist_application.policy_version'), $application->policy_version);
        $this->assertNotNull($application->policy_accepted_at);
        $this->assertNotNull($application->accuracy_confirmed_at);

        // Submitting does not automatically grant artist role
        $customer->refresh();
        $this->assertTrue($customer->hasRole('customer'));
        $this->assertFalse($customer->hasRole('artist'));
    }

    public function test_livewire_normalizes_schemeless_url_and_reports_missing_requirements(): void
    {
        $customer = $this->createCustomer();

        Livewire::actingAs($customer)
            ->test(BecomeArtist::class)
            ->assertSet('isSubmittable', false)
            ->set('artist_display_name', 'Salma Studio')
            ->set('short_bio', 'Mixed media artist from Alexandria.')
            ->call('toggleStyle', 'Abstract')
            ->set('portfolio_links.0.url', 'instagram.com/salmastudio')
            ->set('why_join_quirka', 'I want to reach collectors.')
            ->set('sold_online_before', '0')
            ->set('marketplace_expectations', 'Quality framing and delivery.')
            ->set('accept_policy', true)
            ->set('confirm_accuracy', true)
            ->assertSet('missingRequirements', [])
            ->assertSet('isSubmittable', true)
            ->call('submit')
            ->assertHasNoErrors();

        $application = ArtistApplication::where('user_id', $customer->id)->firstOrFail();
        $this->assertEquals([
            ['platform' => 'Instagram', 'url' => 'https://instagram.com/salmastudio'],
        ], $application->portfolio_links);
    }

    public function test_backend_validation_rejects_missing_links_invalid_urls_and_missing_consent(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)
            ->postJson(route('artist-applications.store'), $this->validPayload([
                'artist_display_name' => '',
                'artistic_styles' => [],
                'portfolio_links' => [
                    ['platform' => 'Instagram', 'url' => 'not-a-valid-url'],
                ],
                'accept_policy' => false,
                'confirm_accuracy' => false,
            ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'artist_display_name',
                'artistic_styles',
                'portfolio_links.0.url',
                'accept_policy',
                'confirm_accuracy',
            ]);

        $this->assertDatabaseCount('artist_applications', 0);
    }

    public function test_duplicate_active_applications_are_prevented_for_pending_and_under_review(): void
    {
        $customer = $this->createCustomer();

        $first = $this->actingAs($customer)
            ->postJson(route('artist-applications.store'), $this->validPayload());
        $first->assertStatus(201);

        $second = $this->actingAs($customer)
            ->postJson(route('artist-applications.store'), $this->validPayload([
                'artist_display_name' => 'Duplicate Attempt',
            ]));
        $second->assertStatus(422);

        $application = ArtistApplication::where('user_id', $customer->id)->firstOrFail();
        $application->update(['status' => ArtistApplicationStatus::UNDER_REVIEW]);

        $third = $this->actingAs($customer)
            ->postJson(route('artist-applications.store'), $this->validPayload([
                'artist_display_name' => 'Under Review Duplicate',
            ]));
        $third->assertStatus(422);

        $this->assertDatabaseCount('artist_applications', 1);
    }

    public function test_database_active_lock_prevents_concurrent_duplicate_applications(): void
    {
        $customer = $this->createCustomer();
        ArtistApplication::factory()->create([
            'user_id' => $customer->id,
            'active_user_id' => $customer->id,
            'status' => ArtistApplicationStatus::PENDING,
        ]);

        $this->expectException(DomainException::class);

        app(ArtistApplicationService::class)->submit($customer, $this->validPayload());
    }

    public function test_approved_artist_cannot_submit_new_application_and_does_not_see_form(): void
    {
        $artistRole = Role::findByName('artist');
        $artist = User::factory()->create([
            'role' => 'artist',
            'role_id' => $artistRole->id,
        ]);

        $this->actingAs($artist)
            ->get(route('artist-applications.create'))
            ->assertOk()
            ->assertSee('Approved Quirka Artist')
            ->assertDontSee('Submit Artist Application');

        $this->actingAs($artist)
            ->postJson(route('artist-applications.store'), $this->validPayload())
            ->assertStatus(403);
    }

    public function test_rejected_applicant_respects_cooldown_and_preserves_history_on_reapply(): void
    {
        config(['artist_application.reapplication_cooldown_days' => 7]);
        $customer = $this->createCustomer();

        $rejected = ArtistApplication::factory()->rejected(7)->create([
            'user_id' => $customer->id,
            'artist_display_name' => 'First Attempt',
        ]);

        // Blocked during cooldown
        $this->actingAs($customer)
            ->postJson(route('artist-applications.store'), $this->validPayload())
            ->assertStatus(422);

        // Eligible once cooldown expires
        $rejected->update(['reapply_eligible_at' => now()->subMinute()]);

        $reapplied = $this->actingAs($customer)
            ->postJson(route('artist-applications.store'), $this->validPayload([
                'artist_display_name' => 'Second Attempt',
            ]));

        $reapplied->assertStatus(201);
        $this->assertDatabaseCount('artist_applications', 2);
        $this->assertDatabaseHas('artist_applications', [
            'id' => $rejected->id,
            'artist_display_name' => 'First Attempt',
            'status' => ArtistApplicationStatus::REJECTED->value,
        ]);
        $this->assertDatabaseHas('artist_applications', [
            'user_id' => $customer->id,
            'artist_display_name' => 'Second Attempt',
            'status' => ArtistApplicationStatus::PENDING->value,
        ]);
    }
}
