<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ContactMessageManager;
use App\Models\ContactMessage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactMessageManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function manager(): User
    {
        return User::factory()->create(['role' => 'manager']);
    }

    /** A role that may only read messages, with no other back-office permission. */
    private function viewer(): User
    {
        $role = Role::create(['name' => 'support-viewer', 'guard_name' => 'web']);
        $role->givePermissionTo('contact-messages.view');

        return User::factory()->create()->assignSingleRole($role);
    }

    public function test_only_staff_with_the_permission_can_open_the_page(): void
    {
        $url = route('contact-messages.index');

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
        $this->actingAs($this->manager())->get($url)->assertOk();
        $this->actingAs($this->viewer())->get($url)->assertOk();
        $this->actingAs(User::factory()->artist()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get($url)->assertForbidden();
    }

    public function test_messages_are_filtered_by_status(): void
    {
        ContactMessage::factory()->create(['name' => 'Open Person']);
        ContactMessage::factory()->handled()->create(['name' => 'Handled Person']);

        Livewire::actingAs($this->manager())->test(ContactMessageManager::class)
            ->assertSee('Open Person')->assertDontSee('Handled Person')
            ->set('status', 'handled')
            ->assertSee('Handled Person')->assertDontSee('Open Person')
            ->set('status', 'all')
            ->assertSee('Handled Person')->assertSee('Open Person');
    }

    public function test_messages_are_found_by_name_email_or_local_phone(): void
    {
        ContactMessage::factory()->viaWhatsApp('+201012345678')->create(['name' => 'Sara Ali', 'email' => 'sara@example.com']);
        ContactMessage::factory()->create(['name' => 'Omar Said', 'email' => 'omar@example.com']);

        $page = Livewire::actingAs($this->manager())->test(ContactMessageManager::class);

        foreach (['Sara', 'sara@example', '010 1234'] as $term) {
            $page->set('search', $term)->assertSee('Sara Ali')->assertDontSee('Omar Said');
        }
    }

    public function test_a_manager_marks_a_message_handled_and_reopens_it(): void
    {
        $manager = $this->manager();
        $message = ContactMessage::factory()->create();

        $page = Livewire::actingAs($manager)->test(ContactMessageManager::class)->call('markHandled', $message->id);

        $this->assertTrue($message->refresh()->isHandled());
        $this->assertSame($manager->id, $message->handled_by);

        $page->call('reopen', $message->id);

        $this->assertFalse($message->refresh()->isHandled());
        $this->assertNull($message->handled_by);
    }

    public function test_handling_a_message_twice_keeps_the_first_handler(): void
    {
        $first = $this->manager();
        $message = ContactMessage::factory()->handled()->create(['handled_by' => $first->id]);

        Livewire::actingAs($this->manager())->test(ContactMessageManager::class)->call('markHandled', $message->id);

        $this->assertSame($first->id, $message->refresh()->handled_by);
    }

    public function test_a_view_only_role_cannot_handle_or_reopen(): void
    {
        $viewer = $this->viewer();
        $open = ContactMessage::factory()->create();
        $handled = ContactMessage::factory()->handled()->create();

        Livewire::actingAs($viewer)->test(ContactMessageManager::class)
            ->assertDontSee('Mark handled')
            ->call('markHandled', $open->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(ContactMessageManager::class)
            ->call('reopen', $handled->id)->assertForbidden();

        $this->assertFalse($open->refresh()->isHandled());
        $this->assertTrue($handled->refresh()->isHandled());
    }

    public function test_reply_opens_the_channel_the_customer_chose(): void
    {
        $byEmail = ContactMessage::factory()->create(['email' => 'sara+art@example.com']);
        $byWhatsApp = ContactMessage::factory()->viaWhatsApp('+201012345678')->create();

        $this->assertStringStartsWith('mailto:sara%2Bart@example.com?subject=', $byEmail->replyUrl());
        $this->assertStringStartsWith('https://wa.me/201012345678?text=', $byWhatsApp->replyUrl());

        Livewire::actingAs($this->manager())->test(ContactMessageManager::class)
            ->assertSee($byEmail->replyUrl())
            ->assertSee($byWhatsApp->replyUrl());
    }
}
