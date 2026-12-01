<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Http;

use Composer\CaBundle\CaBundle;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Icannettr\DijitalVergi\Config;
use Icannettr\DijitalVergi\DTO\ApiMessage;
use Icannettr\DijitalVergi\Enums\SortDirection;
use Icannettr\DijitalVergi\Exceptions\ApiException;
use Icannettr\DijitalVergi\Exceptions\AuthenticationException;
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
