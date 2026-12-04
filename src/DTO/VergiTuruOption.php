<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\DTO;

final readonly class VergiTuruOption
{
    public function __construct(
        public string $vergiKodu,
        public string $vergiUzunAdi,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            vergiKodu: (string) ($data['vergiKodu'] ?? ''),
            vergiUzunAdi: (string) ($data['vergiUzunAdi'] ?? ''),
        );
    }
}
