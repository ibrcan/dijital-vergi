<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class ETebligatDocuments
{
    /**
     * @param list<ETebligatDocument> $attachments
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public ?ETebligatDocument $mainDocument,
        public array $attachments = [],
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $main = isset($data['tebligBelge']) && is_array($data['tebligBelge'])
            ? ETebligatDocument::fromArray($data['tebligBelge'])
            : null;

        $attachments = [];
        if (isset($data['ekler']) && is_array($data['ekler'])) {
            foreach ($data['ekler'] as $attachment) {
                if (is_array($attachment)) {
                    $attachments[] = ETebligatDocument::fromArray($attachment);
                }
            }
        }

        return new self(
            mainDocument: $main,
            attachments: $attachments,
            raw: $data,
        );
    }
}
