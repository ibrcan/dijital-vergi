<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\DTO;

final readonly class OdemeDetayItem
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $vergiTuru,
        public string $taksit,
        public float $odenenTutar,
        public float $gecikmeZammi,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            vergiTuru: (string) ($data['vergiTuru'] ?? ''),
            taksit: (string) ($data['taksit'] ?? ''),
            odenenTutar: self::parseAmount($data['odenenTutar'] ?? 0),
            gecikmeZammi: self::parseAmount($data['gecikmeZammi'] ?? 0),
            raw: $data,
        );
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
