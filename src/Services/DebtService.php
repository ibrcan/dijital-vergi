<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Services;

use Icannettr\DijitalVergi\DTO\DebtInquiryResult;
use Icannettr\DijitalVergi\DTO\DebtItem;
use Icannettr\DijitalVergi\DTO\DebtSummary;
use Icannettr\DijitalVergi\DTO\PageDetail;
use Icannettr\DijitalVergi\Enums\SortDirection;
use Icannettr\DijitalVergi\Http\HttpClient;

final class DebtService
{
    private const string PAGE_NAME = 'odeme-borc-islemleri';

    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * Ana sayfadaki kategori bazlı borç özetini getirir.
     */
    public function getSummary(
        bool $useCache = true,
        int $pageNo = 1,
        int $pageSize = 50,
    ): DebtSummary {
        $cacheFlag = $useCache ? 'true' : 'false';

        $response = $this->http->postList(
            url: $this->http->config()->paymentUrl('api/debtinformation-homepage-summary/' . $cacheFlag),
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: null,
            pageName: self::PAGE_NAME,
        );

        $categories = [];
        $ozet = $response['ozetBilgi'] ?? [];
        if (is_array($ozet)) {
            foreach ($ozet as $category => $entry) {
                if (is_array($entry) && isset($entry['toplam'])) {
                    $categories[(string) $category] = self::parseAmount($entry['toplam']);
                } elseif (is_numeric($entry)) {
                    $categories[(string) $category] = (float) $entry;
                }
            }
        }

        return new DebtSummary(
            categories: $categories,
            messages: HttpClient::parseMessages($response),
            raw: $response,
        );
    }

    /**
     * Detaylı borç kalemlerini sayfalı olarak listeler.
     *
     * @param list<array{fieldName: string, values: list<string>, oper: string}> $filters
     */
    public function listDebts(
        bool $useCache = true,
        int $pageNo = 1,
        int $pageSize = 20,
        string $sortField = 'vdAdi',
        SortDirection $sortType = SortDirection::Asc,
        array $filters = [],
    ): DebtInquiryResult {
        $cacheFlag = $useCache ? 'true' : 'false';

        $response = $this->http->postList(
            url: $this->http->config()->paymentUrl('api/debtinformation/' . $cacheFlag),
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: $sortField,
            sortType: $sortType,
            filters: $filters,
            pageName: self::PAGE_NAME,
        );

        $rows = $response['borclar'] ?? [];
        $items = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = DebtItem::fromArray($row);
                }
            }
        }

        $pageDetailData = is_array($response['pageDetail'] ?? null)
            ? $response['pageDetail']
            : ['total' => count($items), 'pageNo' => $pageNo, 'pageSize' => $pageSize];

        return new DebtInquiryResult(
            items: $items,
            pageDetail: PageDetail::fromArray($pageDetailData),
            tumBorclar: self::parseAmount($response['tumBorclar'] ?? 0),
            seciliBorclar: self::parseAmount($response['seciliBorclar'] ?? 0),
            messages: HttpClient::parseMessages($response),
            raw: $response,
        );
    }

    /**
     * Tüm sayfalardaki borç kalemlerini tek liste halinde döndürür.
     *
     * @param list<array{fieldName: string, values: list<string>, oper: string}> $filters
     * @return list<DebtItem>
     */
    public function listAllDebts(
        bool $useCache = true,
        int $pageSize = 50,
        string $sortField = 'vdAdi',
        SortDirection $sortType = SortDirection::Asc,
        array $filters = [],
    ): array {
        $all = [];
        $pageNo = 1;

        do {
            $page = $this->listDebts(
                useCache: $useCache,
                pageNo: $pageNo,
                pageSize: $pageSize,
                sortField: $sortField,
                sortType: $sortType,
                filters: $filters,
            );

            array_push($all, ...$page->items);
            $pageNo++;
        } while ($page->pageDetail->hasNextPage() && !$page->isEmpty());

        return $all;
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
