<?php

namespace App\Services\Printlet\Data;

final readonly class Artwork
{
    public const TERMINAL_STATUSES = ['ready', 'failed', 'expired', 'deleted'];

    /**
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public string $id,
        public int $revision,
        public string $status,
        public string $environment,
        public ?int $width = null,
        public ?int $height = null,
        public array $warnings = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            (int) $data['revision'],
            (string) $data['status'],
            (string) $data['environment'],
            isset($data['width']) ? (int) $data['width'] : null,
            isset($data['height']) ? (int) $data['height'] : null,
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
