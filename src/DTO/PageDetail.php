<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class PageDetail
{
    public function __construct(
        public int $total,
        public int $pageNo,
        public int $pageSize,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            total: (int) ($data['total'] ?? 0),
            pageNo: (int) ($data['pageNo'] ?? 1),
            pageSize: (int) ($data['pageSize'] ?? 10),
        );
    }

    public function totalPages(): int
    {
        if ($this->pageSize <= 0) {
            return 0;
        }

        return (int) ceil($this->total / $this->pageSize);
    }

    public function hasNextPage(): bool
    {
        return $this->pageNo < $this->totalPages();
    }
}
