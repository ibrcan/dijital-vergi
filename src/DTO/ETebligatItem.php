<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class ETebligatItem
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $tarafId,
        public string $tarafSecureId,
        public string $tebligId,
        public string $tebligSecureId,
        public string $kurumAciklama,
        public ?string $altKurum,
        public string $belgeTuruAciklama,
        public string $belgeNo,
        public ?string $gonderimZamani,
        public ?string $tebligZamani,
        public ?string $mukellefOkumaZamani,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            tarafId: (string) ($data['tarafId'] ?? ''),
            tarafSecureId: (string) ($data['tarafSecureId'] ?? ''),
            tebligId: (string) ($data['tebligId'] ?? ''),
            tebligSecureId: (string) ($data['tebligSecureId'] ?? ''),
            kurumAciklama: (string) ($data['kurumAciklama'] ?? ''),
            altKurum: self::nullableString($data['altKurum'] ?? null),
            belgeTuruAciklama: (string) ($data['belgeTuruAciklama'] ?? ''),
            belgeNo: (string) ($data['belgeNo'] ?? ''),
            gonderimZamani: self::nullableString($data['gonderimZamani'] ?? null),
            tebligZamani: self::nullableString($data['tebligZamani'] ?? null),
            mukellefOkumaZamani: self::nullableString($data['mukellefOkumaZamani'] ?? null),
            raw: $data,
        );
    }

    public function isRead(): bool
    {
        return $this->mukellefOkumaZamani !== null;
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }
}
