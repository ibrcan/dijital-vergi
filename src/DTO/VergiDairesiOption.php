<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\DTO;

final readonly class VergiDairesiOption
{
    public function __construct(
        public string $orgOid,
        public string $vdAdi,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            orgOid: (string) ($data['orgOid'] ?? ''),
            vdAdi: (string) ($data['vdAdi'] ?? ''),
        );
    }
}
