<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppClient;
use App\Services\WhatsApp\Exceptions\WhatsAppException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp Cloud API: sends the approved "authentication" template, whose body and copy-code button
 * both take the code as their single parameter.
 */
class MetaWhatsAppClient implements WhatsAppClient
{
    public function __construct(private readonly WhatsAppConfig $config) {}

    public function isAvailable(): bool
    {
        return $this->config->isConfigured();
    }

    public function sendVerificationCode(string $phone, string $code): void
    {
        if (! $this->config->isConfigured()) {
            throw WhatsAppException::notConfigured();
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => ltrim($phone, '+'),
            'type' => 'template',
            'template' => [
                'name' => $this->config->verificationTemplate,
                'language' => ['code' => $this->config->templateLanguage],
                'components' => [
                    ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
                    ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]],
                ],
            ],
        ];

        try {
            $response = Http::withToken($this->config->accessToken())
                ->acceptJson()
                ->asJson()
                ->connectTimeout($this->config->connectTimeout)
                ->timeout($this->config->timeout)
                ->post($this->config->messagesUrl(), $payload);
        } catch (ConnectionException) {
            throw new WhatsAppException('WhatsApp is unreachable.', errorCode: 'connection_failed');
        }

        if ($response->failed()) {
            $error = $response->json('error');
            $error = is_array($error) ? $error : [];

            throw new WhatsAppException(
                'WhatsApp rejected the message.',
                $response->status(),
                isset($error['code']) ? (string) $error['code'] : null,
            );
        }
    }
}
