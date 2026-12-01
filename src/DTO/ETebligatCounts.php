<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class ETebligatCounts
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public int $okunmamis,
        public int $okunmus,
        public int $arsivlenmis,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            okunmamis: (int) ($data['digerKurumOkunmamisTebligatSayisi'] ?? $data['okunmamisTebligatSayisi'] ?? 0),
            okunmus: (int) ($data['digerKurumOkunmusTebligatSayisi'] ?? $data['okunmusTebligatSayisi'] ?? 0),
            arsivlenmis: (int) ($data['digerKurumArsivlenmisTebligatSayisi'] ?? $data['arsivlenmisTebligatSayisi'] ?? 0),
            raw: $data,
        );
    }

    public function total(): int
    {
        return $this->okunmamis + $this->okunmus + $this->arsivlenmis;
    }
}
