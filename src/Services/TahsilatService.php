<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\Services;

use DateTimeInterface;
use Ibrcan\DijitalVergi\DTO\AlindiItem;
use Ibrcan\DijitalVergi\DTO\AlindiListResult;
use Ibrcan\DijitalVergi\DTO\OdemeDetayItem;
use Ibrcan\DijitalVergi\DTO\OdemeItem;
use Ibrcan\DijitalVergi\DTO\PageDetail;
use Ibrcan\DijitalVergi\DTO\PaginatedResult;
use Ibrcan\DijitalVergi\DTO\VergiDairesiOption;
use Ibrcan\DijitalVergi\DTO\VergiTuruOption;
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
     * Yanıtla birlikte portalın döndüğü vergi daireleri ve vergi türleri filtre seçeneklerini de verir.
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
    ): AlindiListResult {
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

        $vergiTurleri = [];
        if (isset($response['vergiTurleriList']) && is_array($response['vergiTurleriList'])) {
            foreach ($response['vergiTurleriList'] as $opt) {
                if (is_array($opt)) {
                    $vergiTurleri[] = VergiTuruOption::fromArray($opt);
                }
            }
        }

        $vergiDaireleri = [];
        if (isset($response['vergiDairesiList']) && is_array($response['vergiDairesiList'])) {
            foreach ($response['vergiDairesiList'] as $opt) {
                if (is_array($opt)) {
                    $vergiDaireleri[] = VergiDairesiOption::fromArray($opt);
                }
            }
        }

        $pageDetailData = is_array($response['pageDetail'] ?? null)
            ? $response['pageDetail']
            : ['total' => count($items), 'pageNo' => $pageNo, 'pageSize' => $pageSize];

        return new AlindiListResult(
            items: $items,
            pageDetail: PageDetail::fromArray($pageDetailData),
            vergiTurleri: $vergiTurleri,
            vergiDaireleri: $vergiDaireleri,
            messages: HttpClient::parseMessages($response),
            raw: $response,
        );
    }

    /**
     * Belirtilen yıl ve filtrelere ait tüm sayfalardaki ödeme alındılarını tek liste halinde döndürür.
     *
     * @return list<AlindiItem>
     */
    public function listAllReceipts(
        int|string $year,
        ?string $vdKodu = null,
        ?string $vergiTuru = null,
        DateTimeInterface|string|null $startPeriod = null,
        DateTimeInterface|string|null $endPeriod = null,
        int $pageSize = 50,
        string $sortField = 'islemTarihi',
        SortDirection $sortType = SortDirection::Desc,
    ): array {
        $all = [];
        $pageNo = 1;

        do {
            $page = $this->listReceipts(
                year: $year,
                vdKodu: $vdKodu,
                vergiTuru: $vergiTuru,
                startPeriod: $startPeriod,
                endPeriod: $endPeriod,
                pageNo: $pageNo,
                pageSize: $pageSize,
                sortField: $sortField,
                sortType: $sortType,
            );

            array_push($all, ...$page->items);
            $pageNo++;
        } while ($page->pageDetail->hasNextPage() && !$page->isEmpty());

        return $all;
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

        return $this->requireReportLink($response, 'Alındı PDF bağlantısı alınamadı.');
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

        return $this->requireReportLink($response, 'Alındı listesi PDF bağlantısı alınamadı.');
    }

    /**
     * Alındı listesinin detaylı (`alindi-detayli-excel`) veya özet (`alindi-detaysiz-excel`) Excel bağlantısını döndürür.
     */
    public function exportReceiptsExcelLink(
        int|string $year,
        bool $detailed = true,
        ?string $vdKodu = null,
        ?string $vergiTuru = null,
        DateTimeInterface|string|null $startPeriod = null,
        DateTimeInterface|string|null $endPeriod = null,
    ): string {
        $data = $this->buildReceiptFilters($year, $vdKodu, $vergiTuru, $startPeriod, $endPeriod);
        $path = $detailed
            ? 'tahsilat-bilgilerim/alindi-detayli-excel'
            : 'tahsilat-bilgilerim/alindi-detaysiz-excel';

        $response = $this->http->post(
            url: $this->http->config()->apiUrl($path),
            json: [
                'data' => $data,
                'meta' => ['filters' => []],
                'toBeLink' => true,
            ],
            pageName: self::PAGE_NAME,
        );

        return $this->requireReportLink($response, 'Alındı listesi Excel bağlantısı alınamadı.');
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
        $data = $this->resolvePaymentQueryData($alindiOrNo, $secureId, $year);

        $response = $this->http->postList(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/odeme-sorgula'),
            data: $data,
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
     * Bir alındıya ait tüm sayfalardaki ödeme satırlarını tek liste halinde döndürür.
     *
     * @return list<OdemeItem>
     */
    public function listAllPayments(
        AlindiItem|string $alindiOrNo,
        ?string $secureId = null,
        int|string|null $year = null,
        int $pageSize = 50,
    ): array {
        $all = [];
        $pageNo = 1;

        do {
            $page = $this->listPayments(
                alindiOrNo: $alindiOrNo,
                secureId: $secureId,
                year: $year,
                pageNo: $pageNo,
                pageSize: $pageSize,
            );

            array_push($all, ...$page->items);
            $pageNo++;
        } while ($page->pageDetail->hasNextPage() && !$page->isEmpty());

        return $all;
    }

    /**
     * Bir alındıya ait ödeme listesinin PDF dışa aktarım bağlantısını (`reportLink`) döndürür.
     */
    public function exportPaymentsPdfLink(
        AlindiItem|string $alindiOrNo,
        ?string $secureId = null,
        int|string|null $year = null,
        string $sortField = 'islemTarihi',
        SortDirection $sortType = SortDirection::Asc,
        int $pageSize = 100,
    ): string {
        $data = $this->resolvePaymentQueryData($alindiOrNo, $secureId, $year);

        $response = $this->http->post(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/odeme-sorgula'),
            json: [
                'data' => $data,
                'meta' => [
                    'sortFieldName' => $sortField,
                    'sortType' => $sortType->value,
                    'filters' => [],
                    'pagination' => ['pageNo' => 1, 'pageSize' => max(1, $pageSize)],
                ],
                'reportType' => 'PDF',
                'returnType' => 'BASE64',
                'toBeReported' => true,
            ],
            pageName: self::PAGE_NAME,
        );

        return $this->requireReportLink($response, 'Ödeme listesi PDF bağlantısı alınamadı.');
    }

    /**
     * Bir alındıya ait tahsilat listesinin detaylı (`tahsilat-detayli-excel`) veya özet (`tahsilat-detaysiz-excel`) Excel bağlantısını döndürür.
     */
    public function exportPaymentsExcelLink(
        AlindiItem|string $alindiOrNo,
        bool $detailed = true,
        ?string $secureId = null,
        int|string|null $year = null,
    ): string {
        $data = $this->resolvePaymentQueryData($alindiOrNo, $secureId, $year);
        $path = $detailed
            ? 'tahsilat-bilgilerim/tahsilat-detayli-excel'
            : 'tahsilat-bilgilerim/tahsilat-detaysiz-excel';

        $response = $this->http->post(
            url: $this->http->config()->apiUrl($path),
            json: [
                'data' => $data,
                'meta' => ['filters' => []],
                'toBeLink' => true,
            ],
            pageName: self::PAGE_NAME,
        );

        return $this->requireReportLink($response, 'Tahsilat listesi Excel bağlantısı alınamadı.');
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
        $data = $this->resolvePaymentDetailQueryData($odemeOrBelgeNo, $orgOid, $secureId);

        $response = $this->http->postList(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/odeme-detay-sorgula'),
            data: $data,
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
     * Bir ödeme kaydının kırılım detayını PDF veya EXCEL olarak dışa aktarım bağlantısını (`reportLink`) döndürür.
     */
    public function exportPaymentDetailsLink(
        OdemeItem|string $odemeOrBelgeNo,
        string $reportType = 'PDF',
        ?string $orgOid = null,
        ?string $secureId = null,
        int $pageSize = 100,
    ): string {
        $data = $this->resolvePaymentDetailQueryData($odemeOrBelgeNo, $orgOid, $secureId);

        $response = $this->http->post(
            url: $this->http->config()->apiUrl('tahsilat-bilgilerim/odeme-detay-sorgula'),
            json: [
                'data' => $data,
                'meta' => [
                    'pagination' => ['pageNo' => 1, 'pageSize' => max(1, $pageSize)],
                    'filters' => [],
                ],
                'toBeReported' => true,
                'returnType' => 'BASE64',
                'reportType' => strtoupper($reportType),
            ],
            pageName: self::PAGE_NAME,
        );

        return $this->requireReportLink($response, 'Ödeme detay raporu bağlantısı alınamadı.');
    }

    /**
     * @return array{alindiNo: string, secureId: string, yil: string}
     */
    private function resolvePaymentQueryData(
        AlindiItem|string $alindiOrNo,
        ?string $secureId,
        int|string|null $year,
    ): array {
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

        return [
            'alindiNo' => $alindiNo,
            'secureId' => $resolvedSecureId,
            'yil' => $resolvedYear,
        ];
    }

    /**
     * @return array{orgOid: string, odemeBelgeNo: string, secureId: string}
     */
    private function resolvePaymentDetailQueryData(
        OdemeItem|string $odemeOrBelgeNo,
        ?string $orgOid,
        ?string $secureId,
    ): array {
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

        return [
            'orgOid' => $resolvedOrgOid,
            'odemeBelgeNo' => $odemeBelgeNo,
            'secureId' => $resolvedSecureId,
        ];
    }

    /**
     * @param array<string, mixed> $response
     */
    private function requireReportLink(array $response, string $errorMessage): string
    {
        $link = (string) ($response['reportLink'] ?? '');
        if ($link === '') {
            throw new ApiException(
                $errorMessage,
                200,
                HttpClient::parseMessages($response),
                $response,
            );
        }

        return $link;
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
