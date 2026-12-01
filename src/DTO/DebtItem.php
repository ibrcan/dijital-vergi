<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class DebtItem
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $vdAdi,
        public string $belgeNo,
        public string $vergiTuru,
        public string $donem,
        public string $vadeTarihi,
        public float $asilBorc,
        public float $gecikmeZammi,
        public float $toplam,
        public ?string $plaka = null,
        public ?string $ozelPlaka = null,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            vdAdi: (string) ($data['vdAdi'] ?? ''),
            belgeNo: (string) ($data['belgeNo'] ?? ''),
            vergiTuru: (string) ($data['vergiTuru'] ?? ''),
            donem: (string) ($data['donem'] ?? ''),
            vadeTarihi: (string) ($data['vadeTarihi'] ?? ''),
            asilBorc: self::parseAmount($data['asilBorc'] ?? 0),
            gecikmeZammi: self::parseAmount($data['gecikmeZammi'] ?? 0),
            toplam: self::parseAmount($data['toplam'] ?? 0),
            plaka: self::nullableString($data['plaka'] ?? null),
            ozelPlaka: self::nullableString($data['ozelPlaka'] ?? null),
            raw: $data,
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }

    private static function parseAmount(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $str = trim((string) $value);
        if ($str === '') {
            return 0.0;
        }

        if (str_contains($str, ',')) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        }

        return (float) $str;
    }
}
