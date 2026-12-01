<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class DebtSummary
{
    /**
     * @param array<string, float> $categories Kategori adı => toplam tutar
     * @param list<ApiMessage> $messages
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public array $categories,
        public array $messages = [],
        public array $raw = [],
    ) {
    }

    public function totalDebt(): float
    {
        return array_sum($this->categories);
    }

    public function hasDebt(): bool
    {
        return $this->totalDebt() > 0.0;
    }
}
