<?php

namespace Tests\Feature;

use App\Enums\ContactChannel;
use App\Livewire\ContactUs;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactUsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['shop.support_email' => null]);
    }

    private function filledForm(): Testable
    {
        return Livewire::test(ContactUs::class)
            ->set('name', 'Sara Ali')
            ->set('email', 'sara@example.com')
            ->set('message', 'Where is my order please?');
    }

    public function test_the_footer_links_to_the_contact_page(): void
    {
        $this->get(route('shop.index'))->assertOk()->assertSee('href="'.route('contact').'"', false);
        $this->get(route('contact'))->assertOk()->assertSeeLivewire(ContactUs::class);
    }

    public function test_a_signed_in_customer_gets_their_details_filled_in(): void
    {
        $user = User::factory()->create(['name' => 'Omar Said', 'email' => 'omar@example.com']);
        Customer::factory()->create(['user_id' => $user->id, 'phone' => '+201012345678']);

        Livewire::actingAs($user)->test(ContactUs::class)
            ->assertSet('name', 'Omar Said')
            ->assertSet('email', 'omar@example.com')
            ->assertSet('phone', '010 1234 5678')
            ->set('message', 'A question about my order.')
            ->call('send')
            ->assertHasNoErrors();

        $this->assertSame($user->id, ContactMessage::sole()->user_id);
    }

    public function test_a_guest_sends_a_message_to_be_answered_by_email(): void
    {
        $this->filledForm()
            ->set('phone', '01012345678')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Message sent')
            ->assertSee('sara@example.com');

        $message = ContactMessage::sole();
        $this->assertNull($message->user_id);
        $this->assertSame('Sara Ali', $message->name);
        $this->assertSame('sara@example.com', $message->email);
        $this->assertSame('Where is my order please?', $message->message);
        $this->assertSame(ContactChannel::EMAIL, $message->preferred_channel);
        $this->assertNull($message->phone, 'A number is only kept when the customer prefers WhatsApp.');
        $this->assertFalse($message->isHandled());
        Mail::assertNothingOutgoing();
    }

    public function test_a_guest_who_prefers_whatsapp_leaves_a_normalized_number(): void
    {
        $this->filledForm()
            ->assertDontSee('WhatsApp number')
            ->set('channel', 'whatsapp')
            ->assertSee('WhatsApp number')
            ->set('phone', '010 1234 5678')
            ->call('send')
            ->assertHasNoErrors();

        $message = ContactMessage::sole();
        $this->assertSame(ContactChannel::WHATSAPP, $message->preferred_channel);
        $this->assertSame('+201012345678', $message->phone);
    }

    public function test_a_guest_who_prefers_whatsapp_may_leave_out_their_email(): void
    {
        config(['shop.support_email' => 'support@example.com']);

        $this->filledForm()
            ->set('channel', 'whatsapp')
            ->set('phone', '01012345678')
            ->set('email', '')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Message sent');

        $this->assertNull(ContactMessage::sole()->email);
        Mail::assertQueued(ContactMessageReceived::class, function (ContactMessageReceived $mail): bool {
            $mail->assertDontSeeInHtml('Email:');

            return $mail->envelope()->replyTo === [];
        });
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $input, string $field): void
    {
        $this->filledForm()->set($input)->call('send')->assertHasErrors($field);

        $this->assertDatabaseEmpty('contact_messages');
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'blank name' => [['name' => '  '], 'name'],
            'bad email' => [['email' => 'not-an-email'], 'email'],
            'email reply without an email' => [['email' => ''], 'email'],
            'whatsapp with a bad email' => [['channel' => 'whatsapp', 'phone' => '01012345678', 'email' => 'not-an-email'], 'email'],
            'unknown channel' => [['channel' => 'sms'], 'channel'],
            'whatsapp without a number' => [['channel' => 'whatsapp', 'phone' => ''], 'phone'],
            'whatsapp with a foreign number' => [['channel' => 'whatsapp', 'phone' => '+44 7700 900123'], 'phone'],
            'message too short' => [['message' => 'Hi'], 'message'],
            'message too long' => [['message' => str_repeat('a', 3001)], 'message'],
        ];
    }

    public function test_messages_are_rate_limited(): void
    {
        for ($i = 0; $i < ContactUs::MAX_MESSAGES; $i++) {
            $this->filledForm()->call('send')->assertHasNoErrors();
        }

        $this->filledForm()->call('send')->assertHasErrors('message');
        $this->assertSame(ContactUs::MAX_MESSAGES, ContactMessage::count());

        $this->travel(ContactUs::WINDOW_SECONDS + 1)->seconds();
        $this->filledForm()->call('send')->assertHasNoErrors();
    }

    public function test_a_filled_honeypot_stores_nothing(): void
    {
        config(['shop.support_email' => 'support@example.com']);

        $this->filledForm()->set('website', 'https://spam.example')->call('send')->assertSet('sent', true);

        $this->assertDatabaseEmpty('contact_messages');
        Mail::assertNothingOutgoing();
    }

    public function test_the_support_inbox_is_alerted_and_can_reply_to_the_customer(): void
    {
        config(['shop.support_email' => 'support@example.com']);

        $this->filledForm()->call('send');

        Mail::assertQueued(ContactMessageReceived::class, fn (ContactMessageReceived $mail) => $mail->hasTo('support@example.com')
            && $mail->hasReplyTo('sara@example.com', 'Sara Ali'));
    }

    public function test_the_alert_shows_customer_text_literally(): void
    {
        $message = ContactMessage::factory()->create([
            'name' => '**Bold**',
            'message' => "First line\n\n[Click](https://evil.example) <script>alert(1)</script>",
        ]);

        $html = (new ContactMessageReceived($message))->render();

        $this->assertStringContainsString('First line', $html);
        $this->assertStringContainsString('[Click](https://evil.example)', $html);
        $this->assertStringContainsString('**Bold**', $html);
        $this->assertStringNotContainsString('href="https://evil.example"', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }
}
