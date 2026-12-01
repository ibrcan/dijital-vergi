<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class ETebligatDocument
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $id,
        public string $secureId,
        public string $belgeTip,
        public string $uzanti,
        public string $adi,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            secureId: (string) ($data['secureId'] ?? ''),
            belgeTip: (string) ($data['belgeTip'] ?? ''),
            uzanti: (string) ($data['uzanti'] ?? ''),
            adi: (string) ($data['adi'] ?? ''),
            raw: $data,
        );
    }
}
