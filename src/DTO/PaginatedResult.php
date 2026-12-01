<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

/**
 * @template T
 */
final readonly class PaginatedResult
{
    /**
     * @param list<T> $items
     * @param list<ApiMessage> $messages
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public array $items,
        public PageDetail $pageDetail,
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
