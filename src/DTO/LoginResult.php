<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class LoginResult
{
    /**
     * @param list<ApiMessage> $messages
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public bool $authenticated,
        public ?string $token = null,
        public bool $twoFactorRequired = false,
        public ?string $twoFactorUuid = null,
        public array $messages = [],
        public array $raw = [],
    ) {
    }
}
