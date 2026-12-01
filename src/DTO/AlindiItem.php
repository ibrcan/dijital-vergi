<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\DTO;

final readonly class AlindiItem
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $secureId,
        public string $alindiNo,
        public string $odemeKaynagi,
        public string $odemeYeri,
        public string $islemTarihi,
        public string $thsSekli,
        public string $odemeSekli,
        public float $toplamOdenen,
        public bool $downloadable,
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
            alindiNo: (string) ($data['alindiNo'] ?? ''),
            odemeKaynagi: (string) ($data['odemeKaynagi'] ?? ''),
            odemeYeri: (string) ($data['odemeYeri'] ?? ''),
            islemTarihi: (string) ($data['islemTarihi'] ?? ''),
            thsSekli: (string) ($data['thsSekli'] ?? ''),
            odemeSekli: (string) ($data['odemeSekli'] ?? ''),
            toplamOdenen: self::parseAmount($data['toplamOdenen'] ?? 0),
            downloadable: ((string) ($data['indir'] ?? '')) === '1',
            raw: $data,
        );
    }

    /**
     * İşlem tarihinden 4 haneli yılı çıkarır (örn. "15/11/2026" -> "2026").
     */
    public function year(): string
    {
        if (preg_match('/(\d{4})/', $this->islemTarihi, $matches) === 1) {
            return $matches[1];
        }

        return substr(trim($this->islemTarihi), -4);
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
