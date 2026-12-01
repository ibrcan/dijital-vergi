<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\DTO;

use Icannettr\DijitalVergi\Exceptions\DijitalVergiException;

final readonly class CaptchaChallenge
{
    public function __construct(
        public string $cid,
        public string $imageBase64,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $cid = (string) ($data['cid'] ?? '');
        $imageBase64 = (string) ($data['captchaImgBase64'] ?? '');

        if ($cid === '' || $imageBase64 === '') {
            throw new DijitalVergiException('Geçersiz CAPTCHA yanıtı alındı.');
        }

        return new self(
            cid: $cid,
            imageBase64: $imageBase64,
        );
    }

    public function toDataUri(): string
    {
        return 'data:image/png;base64,' . $this->imageBase64;
    }

    public function toBinary(): string
    {
        $decoded = base64_decode($this->imageBase64, true);

        if ($decoded === false) {
            throw new DijitalVergiException('CAPTCHA görseli base64 olarak çözümlenemedi.');
        }

        return $decoded;
    }

    public function saveToFile(string $path): void
    {
        $written = file_put_contents($path, $this->toBinary());

        if ($written === false) {
            throw new DijitalVergiException(sprintf('CAPTCHA görseli kaydedilemedi: %s', $path));
        }
    }
}
