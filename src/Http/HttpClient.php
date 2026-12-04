<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\Http;

use Composer\CaBundle\CaBundle;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Ibrcan\DijitalVergi\Config;
use Ibrcan\DijitalVergi\DTO\ApiMessage;
use Ibrcan\DijitalVergi\Enums\SortDirection;
use Ibrcan\DijitalVergi\Exceptions\ApiException;
use Ibrcan\DijitalVergi\Exceptions\AuthenticationException;
use Ibrcan\DijitalVergi\Exceptions\DijitalVergiException;
use JsonException;

final class HttpClient
{
    private ClientInterface $client;
    private ?string $token = null;

    public function __construct(
        private readonly Config $config = new Config(),
        ?ClientInterface $client = null,
    ) {
        $verify = $this->config->verifySsl === true
            ? CaBundle::getSystemCaRootBundlePath()
            : $this->config->verifySsl;

        $this->client = $client ?? new GuzzleClient([
            'timeout' => $this->config->timeout,
            'connect_timeout' => $this->config->connectTimeout,
            'verify' => $verify,
            'http_errors' => false,
        ]);
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function setToken(?string $token): void
    {
        $this->token = $token !== null && $token !== '' ? $token : null;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function isAuthenticated(): bool
    {
        return $this->token !== null;
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $extraHeaders
     * @return array<string, mixed>
     */
    public function get(
        string $url,
        array $query = [],
        ?string $pageName = null,
        array $extraHeaders = [],
        bool $sendAuth = true,
    ): array {
        $options = [
            'headers' => $this->buildHeaders($pageName, $extraHeaders, $sendAuth),
            'http_errors' => false,
        ];

        if ($query !== []) {
            $options['query'] = $query;
        }

        return $this->send('GET', $url, $options);
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, string> $extraHeaders
     * @return array<string, mixed>
     */
    public function post(
        string $url,
        ?array $json = null,
        ?string $pageName = null,
        array $extraHeaders = [],
        bool $sendAuth = true,
    ): array {
        $options = [
            'headers' => $this->buildHeaders($pageName, $extraHeaders, $sendAuth),
            'http_errors' => false,
        ];

        if ($json !== null) {
            $options['json'] = $json;
        }

        return $this->send('POST', $url, $options);
    }

    /**
     * GİB ListComponent standart POST zarfı ile istek gönderir.
     *
     * @param array<string, mixed> $data
     * @param list<array<string, mixed>> $filters
     * @return array<string, mixed>
     */
    public function postList(
        string $url,
        array $data = [],
        int $pageNo = 1,
        int $pageSize = 10,
        ?string $sortField = null,
        SortDirection $sortType = SortDirection::Desc,
        array $filters = [],
        ?string $pageName = null,
    ): array {
        $meta = [
            'pagination' => [
                'pageNo' => max(1, $pageNo),
                'pageSize' => max(1, $pageSize),
            ],
            'filters' => $filters,
        ];

        if ($sortField !== null && $sortField !== '') {
            $meta['sortFieldName'] = $sortField;
            $meta['sortType'] = $sortType->value;
        }

        $payload = ['meta' => $meta];

        if ($data !== []) {
            $payload['data'] = $data;
        }

        return $this->post($url, $payload, $pageName);
    }

    /**
     * GİB'den dönen `reportLink` (HTTP URL, data: URI veya ham base64) içeriğini binary olarak döndürür.
     */
    public function downloadReport(string $reportLink): string
    {
        $trimmed = trim($reportLink);
        if ($trimmed === '') {
            throw new DijitalVergiException('İndirilecek rapor bağlantısı boş olamaz.');
        }

        if (str_starts_with($trimmed, 'data:')) {
            $commaPos = strpos($trimmed, ',');
            if ($commaPos === false) {
                throw new DijitalVergiException('Geçersiz data URI formatı.');
            }

            $meta = substr($trimmed, 0, $commaPos);
            $payload = substr($trimmed, $commaPos + 1);

            if (str_contains($meta, ';base64')) {
                $decoded = base64_decode($payload, true);
                if ($decoded === false) {
                    throw new DijitalVergiException('Rapor data URI base64 içeriği çözümlenemedi.');
                }

                return $decoded;
            }

            return rawurldecode($payload);
        }

        if (preg_match('#^https?://#i', $trimmed) === 1) {
            $gatewayHost = parse_url($this->config->gatewayUrl, PHP_URL_HOST);
            $targetHost = parse_url($trimmed, PHP_URL_HOST);
            $sendAuth = is_string($gatewayHost) && is_string($targetHost)
                && strcasecmp($gatewayHost, $targetHost) === 0;

            try {
                $response = $this->client->request('GET', $trimmed, [
                    'headers' => $this->buildHeaders(null, ['Accept' => '*/*'], $sendAuth),
                    'http_errors' => false,
                ]);
            } catch (GuzzleException $e) {
                throw new ApiException(
                    message: 'Rapor indirilemedi: ' . $e->getMessage(),
                    statusCode: $e->getCode(),
                    previous: $e,
                );
            }

            $statusCode = $response->getStatusCode();
            if ($statusCode >= 400) {
                throw new ApiException(
                    message: sprintf('Rapor indirme hatası (HTTP %d).', $statusCode),
                    statusCode: $statusCode,
                );
            }

            return (string) $response->getBody();
        }

        $decoded = base64_decode($trimmed, true);
        if ($decoded === false) {
            throw new DijitalVergiException('Rapor bağlantısı ne geçerli bir URL ne de base64 içeriği.');
        }

        return $decoded;
    }

    /**
     * GİB'den dönen `reportLink` içeriğini indirip belirtilen dosya yoluna kaydeder.
     */
    public function saveReportToFile(string $reportLink, string $filePath): int
    {
        $binary = $this->downloadReport($reportLink);
        $written = file_put_contents($filePath, $binary);

        if ($written === false) {
            throw new DijitalVergiException(sprintf('Rapor dosyaya kaydedilemedi: %s', $filePath));
        }

        return $written;
    }

    /**
     * @param array<string, mixed> $body
     * @return list<ApiMessage>
     */
    public static function parseMessages(array $body): array
    {
        if (!isset($body['messages']) || !is_array($body['messages'])) {
            return [];
        }

        $messages = [];
        foreach ($body['messages'] as $item) {
            if (is_array($item)) {
                $messages[] = ApiMessage::fromArray($item);
            }
        }

        return $messages;
    }

    /**
     * @param array<string, string> $extraHeaders
     * @return array<string, string>
     */
    private function buildHeaders(?string $pageName, array $extraHeaders, bool $sendAuth): array
    {
        $headers = [
            'Accept' => 'application/json, text/plain, */*',
            'Referer' => $this->config->referer,
            'User-Agent' => $this->config->userAgent,
        ];

        if ($pageName !== null && $pageName !== '') {
            $headers['ui-client'] = 'fe';
            $headers['page-name'] = $pageName;
        }

        if ($sendAuth && $this->token !== null) {
            $headers['Authorization'] = 'Bearer ' . $this->token;
        }

        return array_merge($headers, $extraHeaders);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function send(string $method, string $url, array $options): array
    {
        try {
            $response = $this->client->request($method, $url, $options);
        } catch (GuzzleException $e) {
            throw new ApiException(
                message: 'HTTP isteği başarısız oldu: ' . $e->getMessage(),
                statusCode: $e->getCode(),
                previous: $e,
            );
        }

        $statusCode = $response->getStatusCode();
        $rawBody = trim((string) $response->getBody());
        $decoded = [];

        if ($rawBody !== '') {
            try {
                $parsed = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
                $decoded = is_array($parsed) ? $parsed : ['value' => $parsed];
            } catch (JsonException $e) {
                if ($statusCode >= 400) {
                    throw new ApiException(
                        message: sprintf('API hatası (HTTP %d): %s', $statusCode, $rawBody),
                        statusCode: $statusCode,
                        previous: $e,
                    );
                }

                throw new ApiException(
                    message: 'API yanıtı geçerli JSON değil: ' . $e->getMessage(),
                    statusCode: $statusCode,
                    previous: $e,
                );
            }
        }

        $apiMessages = self::parseMessages($decoded);

        if ($statusCode === 401 || $statusCode === 403) {
            throw new AuthenticationException(
                message: $this->extractErrorMessage($apiMessages, sprintf('Yetkilendirme hatası (HTTP %d).', $statusCode)),
                statusCode: $statusCode,
                apiMessages: $apiMessages,
                responseBody: $decoded,
            );
        }

        if ($statusCode >= 400) {
            throw new ApiException(
                message: $this->extractErrorMessage($apiMessages, sprintf('API hatası (HTTP %d).', $statusCode)),
                statusCode: $statusCode,
                apiMessages: $apiMessages,
                responseBody: $decoded,
            );
        }

        return $decoded;
    }

    /**
     * @param list<ApiMessage> $messages
     */
    private function extractErrorMessage(array $messages, string $fallback): string
    {
        $errorTexts = [];
        foreach ($messages as $msg) {
            if ($msg->isError() && $msg->text !== '') {
                $errorTexts[] = $msg->text;
            }
        }

        if ($errorTexts !== []) {
            return implode(' | ', $errorTexts);
        }

        foreach ($messages as $msg) {
            if ($msg->text !== '') {
                return $msg->text;
            }
        }

        return $fallback;
    }
}
