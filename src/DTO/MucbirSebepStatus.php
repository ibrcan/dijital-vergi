<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class MucbirSebepStatus
{
    /**
     * @param list<ApiMessage> $messages
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public bool $yetki,
        public array $messages = [],
        public array $raw = [],
    ) {
    }

    /**
     * Portal kuralına göre izin verilen maksimum tarih aralığı (gün).
     */
    public function maxDateRangeDays(): int
    {
        return $this->yetki ? 15 : 7;
    }
}
