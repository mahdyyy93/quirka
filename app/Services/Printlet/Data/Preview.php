<?php

namespace App\Services\Printlet\Data;

final readonly class Preview
{
    public const TERMINAL_STATUSES = ['ready', 'failed', 'expired'];

    /**
     * @param  array<int, array{url: string, expires_at: string}>  $mockups
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public string $id,
        public string $status,
        public string $environment,
        public array $mockups = [],
        public array $warnings = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            (string) $data['status'],
            (string) $data['environment'],
            array_values($data['mockups'] ?? []),
            array_values($data['warnings'] ?? []),
        );
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }
}
