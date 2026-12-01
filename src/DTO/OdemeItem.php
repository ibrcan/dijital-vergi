<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\DTO;

final readonly class OdemeItem
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $secureId,
        public string $orgOid,
        public string $alindiNo,
        public string $odemeBelgeNo,
        public string $vergiDairesi,
        public string $vergiTuru,
        public string $vergiDonem,
        public string $odemeTarihi,
        public float $odenen,
        public ?string $plakaNo = null,
        public ?string $ozellik = null,
        public ?string $thsIslemTuru = null,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            secureId: (string) ($data['secureId'] ?? ''),
            orgOid: (string) ($data['orgOid'] ?? ''),
            alindiNo: (string) ($data['alindiNo'] ?? ''),
            odemeBelgeNo: (string) ($data['odemeBelgeNo'] ?? ''),
            vergiDairesi: (string) ($data['vergiDairesi'] ?? ''),
            vergiTuru: (string) ($data['vergiTuru'] ?? ''),
            vergiDonem: (string) ($data['vergiDonem'] ?? ''),
            odemeTarihi: (string) ($data['odemeTarihi'] ?? ''),
            odenen: self::parseAmount($data['odenen'] ?? 0),
            plakaNo: self::nullableString($data['plakaNo'] ?? null),
            ozellik: self::nullableString($data['ozellik'] ?? null),
            thsIslemTuru: self::nullableString($data['thsIslemTuru'] ?? null),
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
