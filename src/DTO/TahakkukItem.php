<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\DTO;

final readonly class TahakkukItem
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $fisNo,
        public string $secureId,
        public string $orgOid,
        public string $vdAdi,
        public string $vergiKodu,
        public string $vergiDonem,
        public string $kabulTarihi,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            fisNo: (string) ($data['fisNo'] ?? ''),
            secureId: (string) ($data['secureId'] ?? ''),
            orgOid: (string) ($data['orgOid'] ?? ''),
            vdAdi: (string) ($data['vdAdi'] ?? ''),
            vergiKodu: (string) ($data['vergiKodu'] ?? ''),
            vergiDonem: (string) ($data['vergiDonem'] ?? ''),
            kabulTarihi: (string) ($data['kabulTarihi'] ?? ''),
            raw: $data,
        );
    }
}
