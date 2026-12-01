<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class PosTransaction
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $vkn,
        public string $unvan,
        public string $uyeIsyeriNo,
        public float $tutar,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            vkn: (string) ($data['vkn'] ?? ''),
            unvan: (string) ($data['unvan'] ?? ''),
            uyeIsyeriNo: (string) ($data['uyeIsyeriNo'] ?? ''),
            tutar: self::parseAmount($data['tutar'] ?? 0),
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
