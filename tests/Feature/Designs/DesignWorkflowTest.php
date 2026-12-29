<?php

namespace Tests\Feature\Designs;

use App\Enums\DesignStatus;
use App\Livewire\Admin\DesignModeration;
use App\Livewire\Artist\Designs\Create;
use App\Livewire\Artist\Designs\Manage;
use App\Models\CatalogProduct;
use App\Models\Design;
use App\Models\User;
use App\Services\Designs\DesignService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class DesignWorkflowTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake(Design::disk());
        Storage::fake(Design::previewDisk());
    }

    public function test_artist_uploads_a_design_and_the_original_is_kept_untouched(): void
    {
        $artist = User::factory()->artist()->create();
        $file = UploadedFile::fake()->image('art.png', 800, 600);

        Livewire::actingAs($artist)
            ->test(Create::class)
            ->set('title', 'Sunset')
            ->set('rights_attested', true)
            ->set('file', $file)
            ->call('save')
            ->assertHasNoErrors();

        $design = Design::firstOrFail();
        $this->assertSame(DesignStatus::DRAFT, $design->status);
        $this->assertSame($artist->id, $design->user_id);
        $this->assertSame([800, 600], [$design->width, $design->height]);
        $this->assertSame('image/png', $design->mime);
        Storage::disk(Design::disk())->assertExists($design->original_path);
        Storage::disk(Design::previewDisk())->assertExists($design->preview_path);
        $this->assertSame($file->getSize(), Storage::disk(Design::disk())->size($design->original_path));
        $this->assertDatabaseHas('design_status_histories', ['design_id' => $design->id, 'to_status' => 'draft']);
    }

    public function test_upload_requires_rights_attestation_and_an_image(): void
    {
        $artist = User::factory()->artist()->create();

        Livewire::actingAs($artist)
            ->test(Create::class)
            ->set('title', 'No rights')
            ->set('file', UploadedFile::fake()->image('art.png'))
            ->call('save')
            ->assertHasErrors('rights_attested');

        Livewire::actingAs($artist)
            ->test(Create::class)
            ->set('title', 'Not image')
            ->set('rights_attested', true)
            ->set('file', UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'))
            ->call('save');

        $this->assertSame(0, Design::count());
    }

    public function test_design_must_have_a_product_before_submission_and_moves_to_review(): void
    {
        $artist = User::factory()->artist()->create();
        $design = Design::factory()->draft()->create(['user_id' => $artist->id]);

        Livewire::actingAs($artist)->test(Manage::class, ['design' => $design])
            ->call('submitForReview')
            ->assertHasErrors('submit');

        $this->assertSame(DesignStatus::DRAFT, $design->fresh()->status);

        [$listing] = $this->makeLiveListing([['A4', 100, 155]], $artist, ['design_id' => $design->id]);

        Livewire::actingAs($artist)->test(Manage::class, ['design' => $design])->call('submitForReview');

        $this->assertSame(DesignStatus::SUBMITTED, $design->fresh()->status);
        $this->assertSame($design->id, $listing->design_id);
    }

    public function test_only_moderators_can_approve_or_reject(): void
    {
        $artist = User::factory()->artist()->create();
        $design = Design::factory()->submitted()->create(['user_id' => $artist->id]);

        Livewire::actingAs($artist)->test(DesignModeration::class)->assertForbidden();

        $manager = User::factory()->create(['role' => 'manager']);
        Livewire::actingAs($manager)->test(DesignModeration::class)
            ->call('approve', $design->id);

        $this->assertSame(DesignStatus::APPROVED, $design->fresh()->status);
        $this->assertDatabaseHas('design_status_histories', ['design_id' => $design->id, 'to_status' => 'approved', 'actor_id' => $manager->id]);
    }

    public function test_rejection_requires_a_reason_and_is_shown_to_the_artist(): void
    {
        $design = Design::factory()->submitted()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)->test(DesignModeration::class)
            ->call('startReject', $design->id)
            ->call('reject')
            ->assertHasErrors('reason')
            ->set('reason', 'Low resolution')
            ->call('reject')
            ->assertHasNoErrors();

        $design->refresh();
        $this->assertSame(DesignStatus::REJECTED, $design->status);
        $this->assertSame('Low resolution', $design->rejection_reason);
    }

    public function test_approving_and_rejecting_update_the_sidebar_pending_count(): void
    {
        [$first, $second] = Design::factory()->submitted()->count(2)->create();
        $manager = User::factory()->create(['role' => 'manager']);

        Livewire::actingAs($manager)->test(DesignModeration::class)
            ->call('approve', $first->id)
            ->assertDispatched('back-office-badge', key: 'designs.submitted', count: 1)
            ->call('startReject', $second->id)
            ->set('reason', 'Low resolution')
            ->call('reject')
            ->assertDispatched('back-office-badge', key: 'designs.submitted', count: 0);
    }

    public function test_invalid_status_transitions_are_refused(): void
    {
        $design = Design::factory()->draft()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->expectException(ValidationException::class);

        app(DesignService::class)->approve($design, $admin);
    }

    public function test_listing_is_live_only_while_design_is_approved_and_product_enabled(): void
    {
        [$listing] = $this->makeLiveListing();
        $this->assertTrue($listing->isLive());

        $listing->design->update(['status' => DesignStatus::SUBMITTED]);
        $this->assertFalse($listing->fresh()->isLive());

        $listing->design->update(['status' => DesignStatus::APPROVED]);
        $this->assertTrue($listing->fresh()->isLive());

        CatalogProduct::whereKey($listing->catalog_product_id)->update(['is_enabled' => false]);
        $this->assertFalse($listing->fresh()->isLive());
    }

    public function test_local_preview_urls_are_relative_so_they_load_on_any_host(): void
    {
        config(['app.url' => 'http://localhost:8000']);

        $design = new Design(['preview_path' => 'design-previews/a.jpg']);

        $this->assertSame('/storage/design-previews/a.jpg', $design->imageUrl());
    }
}
