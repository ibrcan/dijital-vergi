<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Services;

use Icannettr\DijitalVergi\DTO\ETebligatCounts;
use Icannettr\DijitalVergi\DTO\ETebligatDocument;
use Icannettr\DijitalVergi\DTO\ETebligatDocuments;
use Icannettr\DijitalVergi\DTO\ETebligatItem;
use Icannettr\DijitalVergi\DTO\PageDetail;
use Icannettr\DijitalVergi\DTO\PaginatedResult;
use Icannettr\DijitalVergi\Exceptions\ApiException;
use Icannettr\DijitalVergi\Http\HttpClient;

final class ETebligatService
{
    private const string PAGE_NAME = 'e-tebligat';

    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * e-Tebligat aktivasyon durumunu sorgular.
     *
     * @return array<string, mixed>
     */
    public function checkActivation(): array
    {
        return $this->http->get(
            url: $this->http->config()->eTebligatUrl('etebligat/aktivasyon-sorgula'),
            pageName: self::PAGE_NAME,
        );
    }

    /**
     * Okunmamış, okunmuş ve arşivlenmiş tebligat sayılarını getirir.
     */
    public function getCounts(): ETebligatCounts
    {
        $response = $this->http->get(
            url: $this->http->config()->eTebligatUrl('etebligat/tebligat-sayilari'),
            pageName: self::PAGE_NAME,
        );

        return ETebligatCounts::fromArray($response);
    }

    /**
     * e-Tebligat kayıtlarını sayfalı olarak listeler.
     *
     * @param list<array{fieldName: string, values: list<string>, oper: string}> $extraFilters
     * @return PaginatedResult<ETebligatItem>
     */
    public function listNotifications(
        bool $archived = false,
        ?bool $read = null,
        int $pageNo = 1,
        int $pageSize = 10,
        array $extraFilters = [],
    ): PaginatedResult {
        $filters = [
            [
                'fieldName' => 'arsivDurum',
                'values' => [$archived ? '1' : '0'],
                'oper' => 'EQUALS',
            ],
        ];

        if ($read !== null) {
            $filters[] = [
                'fieldName' => 'okunmaDurum',
                'values' => [$read ? '1' : '0'],
                'oper' => 'EQUALS',
            ];
        }

        foreach ($extraFilters as $filter) {
            $filters[] = $filter;
        }

        $response = $this->http->postList(
            url: $this->http->config()->eTebligatUrl('etebligat/tebligat-listele'),
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: null,
            filters: $filters,
            pageName: self::PAGE_NAME,
        );

        $dataBlock = is_array($response['data'] ?? null) ? $response['data'] : [];
        $rows = $dataBlock['tebligatDtoList'] ?? [];

        $items = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = ETebligatItem::fromArray($row);
                }
            }
        }

        $pageDetailData = is_array($response['pageDetail'] ?? null)
            ? $response['pageDetail']
            : [
                'total' => (int) ($dataBlock['count'] ?? count($items)),
                'pageNo' => $pageNo,
                'pageSize' => $pageSize,
            ];

        return new PaginatedResult(
            items: $items,
            pageDetail: PageDetail::fromArray($pageDetailData),
            messages: HttpClient::parseMessages($response),
            raw: $response,
        );
    }

    /**
     * Tebligat zarfını açar / detayını sorgular.
     *
     * @return array<string, mixed>
     */
    public function openEnvelope(int|string $tarafId, string $tarafSecureId): array
    {
        return $this->http->post(
            url: $this->http->config()->eTebligatUrl('etebligat/zarf-detay-sorgula'),
            json: [
                'tarafId' => $tarafId,
                'tarafSecureId' => $tarafSecureId,
            ],
            pageName: self::PAGE_NAME,
        );
    }

    /**
     * Tebligat ana belgesini ve eklerini listeler.
     */
    public function listDocuments(int|string $tebligId, string $tebligSecureId): ETebligatDocuments
    {
        $response = $this->http->post(
            url: $this->http->config()->eTebligatUrl('etebligat/belge-ek-listele'),
            json: [
                'tebligId' => $tebligId,
                'tebligSecureId' => $tebligSecureId,
            ],
            pageName: self::PAGE_NAME,
        );

        return ETebligatDocuments::fromArray($response);
    }

    /**
     * Belirli bir tebligat belgesi veya eki için indirme bağlantısını (`reportLink`) döndürür.
     */
    public function getDocumentDownloadLink(ETebligatItem $item, ETebligatDocument $document): string
    {
        $response = $this->http->post(
            url: $this->http->config()->eTebligatUrl('etebligat/belge-getir'),
            json: [
                'data' => [
                    'id' => $document->id,
                    'secureId' => $document->secureId,
                    'belgeTip' => $document->belgeTip,
                    'tarafId' => $item->tarafId,
                    'tarafSecureId' => $item->tarafSecureId,
                    'uzanti' => $document->uzanti,
                    'belgeAdi' => $document->adi,
                ],
            ],
            pageName: self::PAGE_NAME,
        );

        $link = (string) ($response['reportLink'] ?? '');
        if ($link === '') {
            throw new ApiException('Tebligat belge indirme bağlantısı alınamadı.', 200, HttpClient::parseMessages($response), $response);
        }

        return $link;
    }

    /**
     * Seçili tebligatları arşivler ($archive = true) veya arşivden çıkarır ($archive = false).
     *
     * @param list<array{tarafId: int|string, tarafSecureId: string}> $targets
     * @return array<string, mixed>
     */
    public function setArchived(array $targets, bool $archive = true): array
    {
        return $this->http->postList(
            url: $this->http->config()->eTebligatUrl('etebligat/arsiv-islemleri'),
            data: [
                'tarafIdList' => $targets,
                'arsivDurum' => $archive ? '1' : '0',
            ],
            pageNo: 1,
            pageSize: 5,
            sortField: null,
            pageName: self::PAGE_NAME,
        );
    }
}
