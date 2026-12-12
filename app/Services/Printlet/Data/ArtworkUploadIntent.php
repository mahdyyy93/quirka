<?php

namespace App\Services\Printlet\Data;

final readonly class ArtworkUploadIntent
{
    /**
     * @param  array<string, string>  $uploadHeaders
     */
    public function __construct(
        public string $id,
        public string $artworkId,
        public string $uploadUrl,
        public array $uploadHeaders,
        public int $maximumBytes,
        public string $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            (string) $data['artwork_id'],
            (string) $data['upload']['url'],
            $data['upload']['headers'] ?? [],
            (int) $data['upload']['maximum_bytes'],
            (string) $data['expires_at'],
        );
    }
}
