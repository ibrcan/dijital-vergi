<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class DebtInquiryResult
{
    /**
     * @param list<DebtItem> $items
     * @param list<ApiMessage> $messages
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public array $items,
        public PageDetail $pageDetail,
        public float $tumBorclar = 0.0,
        public float $seciliBorclar = 0.0,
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
