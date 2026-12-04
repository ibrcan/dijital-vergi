<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\DTO;

final readonly class AlindiListResult
{
    /**
     * @param list<AlindiItem> $items
     * @param list<VergiTuruOption> $vergiTurleri
     * @param list<VergiDairesiOption> $vergiDaireleri
     * @param list<ApiMessage> $messages
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public array $items,
        public PageDetail $pageDetail,
        public array $vergiTurleri = [],
        public array $vergiDaireleri = [],
        public array $messages = [],
        public array $raw = [],
    ) {
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
