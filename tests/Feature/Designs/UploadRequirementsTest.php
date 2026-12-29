<?php

namespace Tests\Feature\Designs;

use App\Livewire\Artist\Designs\Create;
use App\Models\User;
use App\Services\Designs\DesignService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UploadRequirementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_upload_form_states_the_file_limits_the_upload_enforces(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $artist = User::factory()->create(['role' => 'artist']);

        Livewire::actingAs($artist)
            ->test(Create::class)
            ->assertSee('File and design requirements')
            ->assertSee('PNG, JPEG, WEBP')
            ->assertSee('up to '.(DesignService::MAX_BYTES / 1024 / 1024).' MB')
            ->assertSee(number_format(DesignService::MAX_DIMENSION).' px')
            ->assertSee('copyrighted characters');
    }
}
