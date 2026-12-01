<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class UserInfo
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public ?string $yetkiHash,
        public ?string $sistemTarihi,
        public ?int $sirketTuru,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            yetkiHash: isset($data['yetkiHash']) ? (string) $data['yetkiHash'] : null,
            sistemTarihi: isset($data['sistemTarihi']) ? (string) $data['sistemTarihi'] : null,
            sirketTuru: isset($data['sirketTuru']) ? (int) $data['sirketTuru'] : null,
            raw: $data,
        );
    }
}
