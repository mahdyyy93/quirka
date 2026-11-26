<?php

namespace Tests\Feature\ArtistApplication;

use App\Enums\ArtistApplicationStatus;
use App\Jobs\ProvisionArtistWalletJob;
use App\Livewire\Admin\ArtistApplicationManager;
use App\Models\ArtistApplication;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Wallet;
use App\Services\RoutePermissionSynchronizer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ArtistApplicationReviewTest extends TestCase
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

    protected function createOperationsReviewer(): User
    {
        $operationsRole = Role::create([
            'name' => 'operations',
            'guard_name' => 'web',
        ]);

        $permissions = Permission::whereIn('name', [
            'artist-applications.index',
            'artist-applications.under-review',
            'artist-applications.approve',
            'artist-applications.reject',
        ])->get();

        $operationsRole->syncPermissions($permissions);

        return User::factory()->create([
            'role' => 'operations',
            'role_id' => $operationsRole->id,
        ]);
    }

    public function test_customers_and_artists_cannot_access_review_endpoints(): void
    {
        $customer = $this->createCustomer();
        $artistRole = Role::findByName('artist');
        $artist = User::factory()->create(['role' => 'artist', 'role_id' => $artistRole->id]);
        $application = ArtistApplication::factory()->create(['user_id' => $customer->id]);

        foreach ([$customer, $artist] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('artist-applications.index'))
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->patchJson(route('artist-applications.under-review', $application))
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->postJson(route('artist-applications.approve', $application))
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->postJson(route('artist-applications.reject', $application), [
                    'rejection_reason' => 'Not suitable at this time.',
                ])
                ->assertStatus(403);
        }
    }

    public function test_custom_operations_role_can_view_mark_under_review_and_approve_application(): void
    {
        Queue::fake();

        $customer = $this->createCustomer();
        $operations = $this->createOperationsReviewer();
        $application = ArtistApplication::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($operations)
            ->get(route('artist-applications.index'))
            ->assertOk()
            ->assertSee($application->artist_display_name);

        // Move PENDING -> UNDER_REVIEW
        $this->actingAs($operations)
            ->patchJson(route('artist-applications.under-review', $application), [
                'review_notes' => 'Checking Instagram portfolio.',
            ])
            ->assertOk();

        $application->refresh();
        $this->assertEquals(ArtistApplicationStatus::UNDER_REVIEW, $application->status);

        // Move UNDER_REVIEW -> APPROVED
        $this->actingAs($operations)
            ->postJson(route('artist-applications.approve', $application), [
                'review_notes' => 'Strong portfolio and print suitability.',
            ])
            ->assertOk();

        $application->refresh();
        $customer->refresh();

        $this->assertEquals(ArtistApplicationStatus::APPROVED, $application->status);
        $this->assertNull($application->active_user_id);
        $this->assertEquals($operations->id, $application->reviewed_by);
        $this->assertNotNull($application->reviewed_at);

        // Customer granted artist role via existing authorization system
        $this->assertEquals('artist', $customer->role);
        $this->assertTrue($customer->hasRole('artist'));
        $this->assertTrue($customer->can('artist.wallet'));
        $this->assertTrue($customer->can('products.view'));

        // Wallet provisioning is queued after approval
        Queue::assertPushed(ProvisionArtistWalletJob::class, function (ProvisionArtistWalletJob $job) use ($customer) {
            return $job->userId === $customer->id;
        });

        // Running the queued job provisions the wallet idempotently
        (new ProvisionArtistWalletJob($customer->id))->handle();
        $this->assertDatabaseHas('wallets', [
            'user_id' => $customer->id,
            'type' => 'artist',
        ]);
        $this->assertEquals(1, Wallet::where('user_id', $customer->id)->count());

        // Audit history preserved
        $this->assertDatabaseHas('artist_application_histories', [
            'artist_application_id' => $application->id,
            'to_status' => ArtistApplicationStatus::UNDER_REVIEW->value,
            'actor_id' => $operations->id,
        ]);
        $this->assertDatabaseHas('artist_application_histories', [
            'artist_application_id' => $application->id,
            'to_status' => ArtistApplicationStatus::APPROVED->value,
            'actor_id' => $operations->id,
        ]);
    }

    public function test_rejection_via_livewire_keeps_customer_role_and_blocks_subsequent_approve(): void
    {
        $customer = $this->createCustomer();
        $operations = $this->createOperationsReviewer();
        $application = ArtistApplication::factory()->create(['user_id' => $customer->id]);

        Livewire::actingAs($operations)
            ->test(ArtistApplicationManager::class)
            ->call('inspectApplication', $application->id)
            ->set('rejectionReason', 'External portfolio currently shows fewer than 5 original artworks.')
            ->call('reject', $application->id)
            ->assertHasNoErrors();

        $application->refresh();
        $customer->refresh();

        $this->assertEquals(ArtistApplicationStatus::REJECTED, $application->status);
        $this->assertNull($application->active_user_id);
        $this->assertEquals('customer', $customer->role);
        $this->assertTrue($customer->hasRole('customer'));
        $this->assertFalse($customer->hasRole('artist'));

        // Customer still retains normal storefront/customer access
        $this->actingAs($customer)->get(route('my-orders.index'))->assertOk();

        // Cannot transition from REJECTED -> APPROVED
        $this->actingAs($operations)
            ->postJson(route('artist-applications.approve', $application))
            ->assertStatus(422);
    }

    public function test_customer_cannot_access_artist_wallet_before_approval(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->get(route('artist.wallet'))
            ->assertStatus(403);
    }

    public function test_route_permission_synchronizer_recognizes_artist_application_routes(): void
    {
        Permission::where('name', 'like', 'artist-applications.%')->delete();

        $result = app(RoutePermissionSynchronizer::class)->sync();

        $this->assertContains('artist-applications.index', $result['created']);
        $this->assertContains('artist-applications.under-review', $result['created']);
        $this->assertContains('artist-applications.approve', $result['created']);
        $this->assertContains('artist-applications.reject', $result['created']);
    }
}
