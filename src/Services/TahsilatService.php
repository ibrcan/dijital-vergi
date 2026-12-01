<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\Services;

use DateTimeInterface;
use Ibrcan\DijitalVergi\DTO\AlindiItem;
use Ibrcan\DijitalVergi\DTO\OdemeDetayItem;
use Ibrcan\DijitalVergi\DTO\OdemeItem;
use Ibrcan\DijitalVergi\DTO\PageDetail;
use Ibrcan\DijitalVergi\DTO\PaginatedResult;
use Ibrcan\DijitalVergi\Enums\SortDirection;
use Ibrcan\DijitalVergi\Exceptions\ApiException;
use Ibrcan\DijitalVergi\Exceptions\DijitalVergiException;
use Ibrcan\DijitalVergi\Http\HttpClient;

final class TahsilatService
{
    private const string PAGE_NAME = 'odeme-alindilarim-ve-tahsilat-bilgilerim';

    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * Ödeme alındılarını yıla (ve opsiyonel filtrelere) göre sayfalı olarak listeler.
     *
     * @return PaginatedResult<AlindiItem>
     */
    public function listReceipts(
        int|string $year,
        ?string $vdKodu = null,
        ?string $vergiTuru = null,
        DateTimeInterface|string|null $startPeriod = null,
        DateTimeInterface|string|null $endPeriod = null,
        int $pageNo = 1,
        int $pageSize = 10,
        string $sortField = 'islemTarihi',
        SortDirection $sortType = SortDirection::Desc,
    ): PaginatedResult {
        $data = $this->buildReceiptFilters($year, $vdKodu, $vergiTuru, $startPeriod, $endPeriod);

        $response = $this->http->postList(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/alindi-sorgula'),
            data: $data,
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
                    $items[] = AlindiItem::fromArray($row);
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

    /**
     * Tek bir ödeme alındısının PDF indirme linkini (`reportLink`) döndürür.
     */
    public function getReceiptPdfLink(
        AlindiItem|string $alindiOrNo,
        ?string $secureId = null,
    ): string {
        if ($alindiOrNo instanceof AlindiItem) {
            $alindiNo = $alindiOrNo->alindiNo;
            $resolvedSecureId = $alindiOrNo->secureId;
        } else {
            $alindiNo = $alindiOrNo;
            $resolvedSecureId = $secureId ?? '';
        }

        if ($alindiNo === '' || $resolvedSecureId === '') {
            throw new DijitalVergiException('Alındı PDF linki için alindiNo ve secureId zorunludur.');
        }

        $response = $this->http->post(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/alindi-indir'),
            json: [
                'data' => [
                    'alindiNo' => $alindiNo,
                    'secureId' => $resolvedSecureId,
                ],
                'toBeLink' => true,
            ],
            pageName: self::PAGE_NAME,
        );

        $link = (string) ($response['reportLink'] ?? '');
        if ($link === '') {
            throw new ApiException(
                'Alındı PDF bağlantısı alınamadı.',
                200,
                HttpClient::parseMessages($response),
                $response,
            );
        }

        return $link;
    }

    /**
     * Alındı listesinin toplu PDF dışa aktarım bağlantısını (`reportLink`) döndürür.
     */
    public function exportReceiptsPdfLink(
        int|string $year,
        ?string $vdKodu = null,
        ?string $vergiTuru = null,
        DateTimeInterface|string|null $startPeriod = null,
        DateTimeInterface|string|null $endPeriod = null,
        string $sortField = 'islemTarihi',
        SortDirection $sortType = SortDirection::Desc,
    ): string {
        $data = $this->buildReceiptFilters($year, $vdKodu, $vergiTuru, $startPeriod, $endPeriod);

        $response = $this->http->post(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/alindi-sorgula'),
            json: [
                'data' => $data,
                'meta' => [
                    'sortFieldName' => $sortField,
                    'sortType' => $sortType->value,
                    'filters' => [],
                ],
                'reportType' => 'PDF',
                'returnType' => 'BASE64',
                'toBeReported' => true,
            ],
            pageName: self::PAGE_NAME,
        );

        $link = (string) ($response['reportLink'] ?? '');
        if ($link === '') {
            throw new ApiException(
                'Alındı listesi PDF bağlantısı alınamadı.',
                200,
                HttpClient::parseMessages($response),
                $response,
            );
        }

        return $link;
    }

    /**
     * Bir alındıya ait ödeme satırlarını listeler (`odeme-sorgula`).
     *
     * @return PaginatedResult<OdemeItem>
     */
    public function listPayments(
        AlindiItem|string $alindiOrNo,
        ?string $secureId = null,
        int|string|null $year = null,
        int $pageNo = 1,
        int $pageSize = 10,
    ): PaginatedResult {
        if ($alindiOrNo instanceof AlindiItem) {
            $alindiNo = $alindiOrNo->alindiNo;
            $resolvedSecureId = $alindiOrNo->secureId;
            $resolvedYear = $year !== null ? self::normalizeYear($year) : self::normalizeYear($alindiOrNo->year());
        } else {
            $alindiNo = $alindiOrNo;
            $resolvedSecureId = $secureId ?? '';
            $resolvedYear = $year !== null ? self::normalizeYear($year) : '';
        }

        if ($alindiNo === '' || $resolvedSecureId === '' || $resolvedYear === '') {
            throw new DijitalVergiException('Ödeme sorgulamak için alindiNo, secureId ve yil zorunludur.');
        }

        $response = $this->http->postList(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/odeme-sorgula'),
            data: [
                'alindiNo' => $alindiNo,
                'secureId' => $resolvedSecureId,
                'yil' => $resolvedYear,
            ],
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: null,
            pageName: self::PAGE_NAME,
        );

        $rows = $response['dataList'] ?? [];
        $items = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = OdemeItem::fromArray($row);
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

    /**
     * Bir ödeme kaydının vergi türü / taksit / gecikme zammı kırılımını listeler (`odeme-detay-sorgula`).
     *
     * @return PaginatedResult<OdemeDetayItem>
     */
    public function listPaymentDetails(
        OdemeItem|string $odemeOrBelgeNo,
        ?string $orgOid = null,
        ?string $secureId = null,
        int $pageNo = 1,
        int $pageSize = 10,
    ): PaginatedResult {
        if ($odemeOrBelgeNo instanceof OdemeItem) {
            $odemeBelgeNo = $odemeOrBelgeNo->odemeBelgeNo;
            $resolvedOrgOid = $odemeOrBelgeNo->orgOid;
            $resolvedSecureId = $odemeOrBelgeNo->secureId;
        } else {
            $odemeBelgeNo = $odemeOrBelgeNo;
            $resolvedOrgOid = $orgOid ?? '';
            $resolvedSecureId = $secureId ?? '';
        }

        if ($odemeBelgeNo === '' || $resolvedOrgOid === '' || $resolvedSecureId === '') {
            throw new DijitalVergiException('Ödeme detayı için odemeBelgeNo, orgOid ve secureId zorunludur.');
        }

        $response = $this->http->postList(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/odeme-detay-sorgula'),
            data: [
                'orgOid' => $resolvedOrgOid,
                'odemeBelgeNo' => $odemeBelgeNo,
                'secureId' => $resolvedSecureId,
            ],
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: null,
            pageName: self::PAGE_NAME,
        );

        $rows = $response['dataList'] ?? [];
        $items = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = OdemeDetayItem::fromArray($row);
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

    /**
     * @return array<string, string>
     */
    private function buildReceiptFilters(
        int|string $year,
        ?string $vdKodu,
        ?string $vergiTuru,
        DateTimeInterface|string|null $startPeriod,
        DateTimeInterface|string|null $endPeriod,
    ): array {
        $data = [
            'yil' => self::normalizeYear($year),
        ];

        if ($vdKodu !== null && trim($vdKodu) !== '') {
            $data['vdKodu'] = trim($vdKodu);
        }

        if ($vergiTuru !== null && trim($vergiTuru) !== '') {
            $data['vergiTuru'] = trim($vergiTuru);
        }

        if ($startPeriod !== null) {
            $data['vergiDonemBaslangic'] = self::formatPeriod($startPeriod);
        }

        if ($endPeriod !== null) {
            $data['vergiDonemBitis'] = self::formatPeriod($endPeriod);
        }

        return $data;
    }

    private static function normalizeYear(int|string $year): string
    {
        $str = trim((string) $year);
        if (preg_match('/^\d{4}$/', $str) !== 1) {
            throw new DijitalVergiException(sprintf('Geçersiz yıl değeri: "%s". Beklenen format: YYYY.', $str));
        }

        return $str;
    }

    private static function formatPeriod(DateTimeInterface|string $period): string
    {
        if ($period instanceof DateTimeInterface) {
            return $period->format('Ym');
        }

        $trimmed = trim($period);

        if (preg_match('/^\d{6}$/', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('/^(\d{4})[-\/.](\d{2})$/', $trimmed, $m) === 1) {
            return $m[1] . $m[2];
        }

        if (preg_match('/^(\d{2})[-\/.](\d{4})$/', $trimmed, $m) === 1) {
            return $m[2] . $m[1];
        }

        throw new DijitalVergiException(
            sprintf('Geçersiz dönem formatı: "%s". Beklenen formatlar: YYYYMM, YYYY-MM veya MM/YYYY.', $period),
        );
    }
}
