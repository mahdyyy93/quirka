<?php

namespace Tests\Feature\Verification;

use App\Contracts\WhatsAppClient;
use App\Services\Auth\CodeThrottledException;
use App\Services\Auth\PhoneVerification;
use App\Services\WhatsApp\Exceptions\WhatsAppException;
use App\Services\WhatsApp\MetaWhatsAppClient;
use App\Services\WhatsApp\UnavailableWhatsAppClient;
use App\Services\WhatsApp\WhatsAppConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\RecordingWhatsAppClient;
use Tests\TestCase;

class PhoneVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '+201012345678';

    private function config(): WhatsAppConfig
    {
        return new WhatsAppConfig('secret-token', '1234567890', 'quirka_code', 'ar', 'v21.0', 'https://graph.test');
    }

    public function test_the_meta_client_sends_the_authentication_template(): void
    {
        Http::fake(['graph.test/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        (new MetaWhatsAppClient($this->config()))->sendVerificationCode(self::PHONE, '482913');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://graph.test/v21.0/1234567890/messages'
                && $request->hasHeader('Authorization', 'Bearer secret-token')
                && $request['to'] === '201012345678'
                && $request['template']['name'] === 'quirka_code'
                && $request['template']['language']['code'] === 'ar'
                && $request['template']['components'][0]['parameters'][0]['text'] === '482913'
                && $request['template']['components'][1]['parameters'][0]['text'] === '482913';
        });
    }

    public function test_meta_errors_surface_without_the_token_or_phone(): void
    {
        Http::fake(['graph.test/*' => Http::response(['error' => ['code' => 131026, 'message' => 'Receiver 201012345678 incapable']], 400)]);

        try {
            (new MetaWhatsAppClient($this->config()))->sendVerificationCode(self::PHONE, '482913');
            $this->fail('Expected a WhatsAppException.');
        } catch (WhatsAppException $e) {
            $this->assertSame('131026', $e->errorCode);
            $this->assertStringNotContainsString('201012345678', $e->getMessage());
            $this->assertStringNotContainsString('secret-token', $e->getMessage());
        }
    }

    public function test_without_settings_the_unavailable_client_is_bound(): void
    {
        config(['services.whatsapp.access_token' => null]);
        $this->app->forgetInstance(WhatsAppConfig::class);

        $this->assertInstanceOf(UnavailableWhatsAppClient::class, app(WhatsAppClient::class));
        $this->assertFalse(app(PhoneVerification::class)->isAvailable());
    }

    public function test_a_sent_code_verifies_the_phone(): void
    {
        $whatsApp = new RecordingWhatsAppClient;
        $this->app->instance(WhatsAppClient::class, $whatsApp);

        app(PhoneVerification::class)->send(self::PHONE, '10.0.0.1');

        $this->assertTrue(app(PhoneVerification::class)->verify(self::PHONE, $whatsApp->lastCodeFor(self::PHONE)));
    }

    public function test_sends_are_throttled_per_phone(): void
    {
        $whatsApp = new RecordingWhatsAppClient;
        $this->app->instance(WhatsAppClient::class, $whatsApp);

        for ($i = 0; $i < PhoneVerification::SENDS_PER_PHONE; $i++) {
            app(PhoneVerification::class)->send(self::PHONE, '10.0.0.'.$i);
        }

        $this->expectException(CodeThrottledException::class);
        app(PhoneVerification::class)->send(self::PHONE, '10.0.0.99');
    }
}
