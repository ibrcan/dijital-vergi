<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi;

final readonly class Config
{
    public const string DEFAULT_GATEWAY_URL = 'https://dijital.gib.gov.tr/apigateway';
    public const string DEFAULT_REFERER = 'https://dijital.gib.gov.tr/';
    public const string DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36';

    public function __construct(
        public string $gatewayUrl = self::DEFAULT_GATEWAY_URL,
        public float $timeout = 30.0,
        public float $connectTimeout = 10.0,
        public string $userAgent = self::DEFAULT_USER_AGENT,
        public string $referer = self::DEFAULT_REFERER,
        public bool|string $verifySsl = true,
    ) {
    }

    public function authUrl(string $path = ''): string
    {
        return $this->joinUrl('auth', $path);
    }

    public function captchaUrl(string $path = ''): string
    {
        return $this->joinUrl('captcha', $path);
    }

    public function apiUrl(string $path = ''): string
    {
        return $this->joinUrl('api', $path);
    }

    public function eIslemlerUrl(string $path = ''): string
    {
        return $this->joinUrl('eislemler', $path);
    }

    public function paymentUrl(string $path = ''): string
    {
        return $this->joinUrl('payment', $path);
    }

    public function eTebligatUrl(string $path = ''): string
    {
        return $this->joinUrl('etebligat', $path);
    }

    public function maliBilgilerUrl(string $path = ''): string
    {
        return $this->joinUrl('mali-bilgiler', $path);
    }

    private function joinUrl(string $segment, string $path): string
    {
        $base = rtrim($this->gatewayUrl, '/') . '/' . trim($segment, '/');
        $trimmedPath = ltrim($path, '/');

        return $trimmedPath === '' ? $base : $base . '/' . $trimmedPath;
    }
}
