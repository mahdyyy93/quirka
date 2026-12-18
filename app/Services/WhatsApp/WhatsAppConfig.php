<?php

namespace App\Services\WhatsApp;

/**
 * Server-side WhatsApp Cloud API settings. The access token is redacted from debug output.
 */
final class WhatsAppConfig
{
    public function __construct(
        private readonly ?string $accessToken,
        public readonly ?string $phoneNumberId,
        public readonly string $verificationTemplate,
        public readonly string $templateLanguage = 'ar',
        public readonly string $apiVersion = 'v21.0',
        public readonly string $baseUrl = 'https://graph.facebook.com',
        public readonly int $connectTimeout = 5,
        public readonly int $timeout = 15,
    ) {}

    public static function fromConfig(): self
    {
        $config = config('services.whatsapp');

        return new self(
            accessToken: ($config['access_token'] ?? null) ?: null,
            phoneNumberId: ($config['phone_number_id'] ?? null) ?: null,
            verificationTemplate: (string) ($config['verification_template'] ?? ''),
            templateLanguage: (string) ($config['template_language'] ?? 'ar'),
            apiVersion: (string) ($config['api_version'] ?? 'v21.0'),
            baseUrl: rtrim((string) ($config['base_url'] ?? 'https://graph.facebook.com'), '/'),
        );
    }

    public function isConfigured(): bool
    {
        return $this->accessToken !== null && $this->phoneNumberId !== null && $this->verificationTemplate !== '';
    }

    public function accessToken(): string
    {
        return (string) $this->accessToken;
    }

    public function messagesUrl(): string
    {
        return "{$this->baseUrl}/{$this->apiVersion}/{$this->phoneNumberId}/messages";
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'accessToken' => $this->accessToken === null ? null : '[redacted]',
            'phoneNumberId' => $this->phoneNumberId,
            'verificationTemplate' => $this->verificationTemplate,
        ];
    }
}
