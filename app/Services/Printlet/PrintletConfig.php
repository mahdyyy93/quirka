<?php

namespace App\Services\Printlet;

use App\Services\Printlet\Exceptions\PrintletException;

/**
 * Server-side Printlet settings. The API key never leaves this object: it is redacted from debug
 * output and exceptions, and the environment (test or live) is derived from its prefix.
 */
final class PrintletConfig
{
    public const ENV_TEST = 'test';

    public const ENV_LIVE = 'live';

    public function __construct(
        public readonly string $baseUrl,
        private readonly ?string $apiKey,
        public readonly string $webhookSecret = '',
        public readonly bool $allowLive = false,
        public readonly string $countryCode = 'EG',
        public readonly bool $requireReadyArtwork = false,
        public readonly int $connectTimeout = 5,
        public readonly int $timeout = 20,
    ) {}

    public static function fromConfig(): self
    {
        $config = config('services.printlet');

        return new self(
            baseUrl: rtrim((string) $config['base_url'], '/'),
            apiKey: $config['api_key'] ?: null,
            webhookSecret: (string) ($config['webhook_secret'] ?? ''),
            allowLive: (bool) ($config['allow_live'] ?? false),
            countryCode: strtoupper((string) ($config['country_code'] ?? 'EG')),
            requireReadyArtwork: (bool) ($config['require_ready_artwork'] ?? false),
            connectTimeout: (int) ($config['connect_timeout'] ?? 15),
            timeout: (int) ($config['timeout'] ?? 60),
        );
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== null && $this->environment() !== null;
    }

    /**
     * @return self::ENV_TEST|self::ENV_LIVE|null
     */
    public function environment(): ?string
    {
        return match (true) {
            $this->apiKey !== null && str_starts_with($this->apiKey, 'prnt_test_') => self::ENV_TEST,
            $this->apiKey !== null && str_starts_with($this->apiKey, 'prnt_live_') => self::ENV_LIVE,
            default => null,
        };
    }

    /**
     * Fail fast on a missing, malformed or not-yet-approved key.
     *
     * @throws PrintletException
     */
    public function assertUsable(): void
    {
        if ($this->apiKey === null) {
            throw new PrintletException('PRINTLET_API_KEY is not set.', errorCode: 'config_missing_key');
        }

        $environment = $this->environment();

        if ($environment === null) {
            throw new PrintletException('PRINTLET_API_KEY must start with prnt_test_ or prnt_live_.', errorCode: 'config_invalid_key');
        }

        if ($environment === self::ENV_LIVE && ! $this->allowLive) {
            throw new PrintletException('A live Printlet key is configured but PRINTLET_ALLOW_LIVE is not true.', errorCode: 'config_live_not_allowed');
        }
    }

    /**
     * Bearer token for the Authorization header.
     */
    public function bearerToken(): string
    {
        $this->assertUsable();

        return (string) $this->apiKey;
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'baseUrl' => $this->baseUrl,
            'apiKey' => $this->apiKey === null ? null : '[redacted]',
            'webhookSecret' => $this->webhookSecret === '' ? '' : '[redacted]',
            'environment' => $this->environment(),
        ];
    }
}
