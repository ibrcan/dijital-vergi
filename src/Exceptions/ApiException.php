<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Exceptions;

use Icannettr\DijitalVergi\DTO\ApiMessage;
use Throwable;

class ApiException extends DijitalVergiException
{
    /**
     * @param list<ApiMessage> $apiMessages
     * @param array<string, mixed>|null $responseBody
     */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly array $apiMessages = [],
        public readonly ?array $responseBody = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function hasErrorCode(string $code): bool
    {
        foreach ($this->apiMessages as $msg) {
            if ($msg->code === $code) {
                return true;
            }
        }

        return false;
    }
}
