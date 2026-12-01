<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

final readonly class EArsivInvoice
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $tcknVkn,
        public string $unvan,
        public string $faturaNo,
        public string $duzenlenmeTarihi,
        public float $toplamTutar,
        public float $vergilerTutari,
        public float $odenecekTutar,
        public string $paraBirimi,
        public ?string $tesisatNumarasi = null,
        public ?string $gonderimSekli = null,
        public ?string $iptalItirazDurum = null,
        public ?string $iptalItirazTarihi = null,
        public array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            tcknVkn: (string) ($data['tcknVkn'] ?? ''),
            unvan: (string) ($data['unvan'] ?? ''),
            faturaNo: (string) ($data['faturaNo'] ?? ''),
            duzenlenmeTarihi: (string) ($data['duzenlenmeTarihi'] ?? ''),
            toplamTutar: self::parseAmount($data['toplamTutar'] ?? 0),
            vergilerTutari: self::parseAmount($data['vergilerTutari'] ?? 0),
            odenecekTutar: self::parseAmount($data['odenecekTutar'] ?? 0),
            paraBirimi: (string) ($data['paraBirimi'] ?? 'TRY'),
            tesisatNumarasi: self::nullableString($data['tesisatNumarasi'] ?? null),
            gonderimSekli: self::nullableString($data['gonderimSekli'] ?? null),
            iptalItirazDurum: self::nullableString($data['iptalItirazDurum'] ?? null),
            iptalItirazTarihi: self::nullableString($data['iptalItirazTarihi'] ?? null),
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

        // Türkçe sayı formatı (örn. "1.234,56") gelirse normalize et
        if (str_contains($str, ',')) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        }

        return (float) $str;
    }
}
