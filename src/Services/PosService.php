<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Services;

use Icannettr\DijitalVergi\DTO\PageDetail;
use Icannettr\DijitalVergi\DTO\PaginatedResult;
use Icannettr\DijitalVergi\DTO\PosTransaction;
use Icannettr\DijitalVergi\Enums\SortDirection;
use Icannettr\DijitalVergi\Exceptions\DijitalVergiException;
use Icannettr\DijitalVergi\Http\HttpClient;

final class PosService
{
    private const string PAGE_NAME = 'pos-islem-bilgilerim';

    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * Banka POS işlem bilgilerini yıl ve aya göre listeler.
     *
     * @return PaginatedResult<PosTransaction>
     */
    public function listBankTransactions(
        int|string $year,
        int|string $month,
        int $pageNo = 1,
        int $pageSize = 10,
        string $sortField = 'tutar',
        SortDirection $sortType = SortDirection::Desc,
    ): PaginatedResult {
        return $this->query(
            path: 'pos-islem/banka-bilgileri',
            year: $year,
            month: $month,
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: $sortField,
            sortType: $sortType,
        );
    }

    /**
     * Ödeme / e-Para kuruluşu POS işlem bilgilerini yıl ve aya göre listeler.
     *
     * @return PaginatedResult<PosTransaction>
     */
    public function listPaymentInstitutionTransactions(
        int|string $year,
        int|string $month,
        int $pageNo = 1,
        int $pageSize = 10,
        string $sortField = 'tutar',
        SortDirection $sortType = SortDirection::Desc,
    ): PaginatedResult {
        return $this->query(
            path: 'pos-islem/odeme-kurulus-bilgileri',
            year: $year,
            month: $month,
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: $sortField,
            sortType: $sortType,
        );
    }

    /**
     * @return PaginatedResult<PosTransaction>
     */
    private function query(
        string $path,
        int|string $year,
        int|string $month,
        int $pageNo,
        int $pageSize,
        string $sortField,
        SortDirection $sortType,
    ): PaginatedResult {
        $normalizedYear = self::normalizeYear($year);
        $normalizedMonth = self::normalizeMonth($month);

        $response = $this->http->postList(
            url: $this->http->config()->maliBilgilerUrl($path),
            data: [
                'yil' => $normalizedYear,
                'ay' => $normalizedMonth,
            ],
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: $sortField,
            sortType: $sortType,
            pageName: self::PAGE_NAME,
        );

        $rows = $response['dataList'] ?? [];
        $items = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = PosTransaction::fromArray($row);
                }
            }
        }

        $pageDetailData = is_array($response['pageDetail'] ?? null)
            ? $response['pageDetail']
            : ['total' => count($items), 'pageNo' => $pageNo, 'pageSize' => $pageSize];

        return new PaginatedResult(
            items: $items,
            pageDetail: PageDetail::fromArray($pageDetailData),
            messages: HttpClient::parseMessages($response),
            raw: $response,
        );
    }

    private static function normalizeYear(int|string $year): string
    {
        $str = trim((string) $year);
        if (preg_match('/^\d{4}$/', $str) !== 1) {
            throw new DijitalVergiException(sprintf('Geçersiz yıl değeri: "%s". Beklenen format: YYYY.', $str));
        }

        return $str;
    }

    private static function normalizeMonth(int|string $month): string
    {
        $int = (int) ltrim(trim((string) $month), '0');
        if ($int < 1 || $int > 12) {
            throw new DijitalVergiException(sprintf('Geçersiz ay değeri: "%s". 1 ile 12 arasında olmalıdır.', (string) $month));
        }

        return str_pad((string) $int, 2, '0', STR_PAD_LEFT);
    }
}
