<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class ApiMessage
{
    public function __construct(
        public string $type,
        public string $text,
        public ?string $code = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: strtoupper((string) ($data['type'] ?? 'INFO')),
            text: (string) ($data['text'] ?? ''),
            code: isset($data['code']) ? (string) $data['code'] : null,
        );
    }

    public function isError(): bool
    {
        return $this->type === 'ERROR';
    }
}
