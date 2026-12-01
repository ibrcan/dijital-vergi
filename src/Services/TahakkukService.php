<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\Services;

use DateTimeInterface;
use Ibrcan\DijitalVergi\DTO\PageDetail;
use Ibrcan\DijitalVergi\DTO\PaginatedResult;
use Ibrcan\DijitalVergi\DTO\TahakkukItem;
use Ibrcan\DijitalVergi\Enums\SortDirection;
use Ibrcan\DijitalVergi\Exceptions\ApiException;
use Ibrcan\DijitalVergi\Exceptions\DijitalVergiException;
use Ibrcan\DijitalVergi\Http\HttpClient;

final class TahakkukService
{
    private const string PAGE_NAME = 'tahakkuk-bilgilerim';

    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * Belirtilen dönem aralığındaki tahakkuk fişlerini sayfalı olarak listeler.
     *
     * @param DateTimeInterface|string $startPeriod DateTimeInterface, 'YYYYMM', 'YYYY-MM' veya 'MM/YYYY'
     * @param DateTimeInterface|string $endPeriod   DateTimeInterface, 'YYYYMM', 'YYYY-MM' veya 'MM/YYYY'
     * @return PaginatedResult<TahakkukItem>
     */
    public function listAccruals(
        DateTimeInterface|string $startPeriod,
        DateTimeInterface|string $endPeriod,
        ?string $vdKodu = null,
        int $pageNo = 1,
        int $pageSize = 10,
        string $sortField = 'kabulTarihi',
        SortDirection $sortType = SortDirection::Desc,
    ): PaginatedResult {
        $data = [
            'baslangicTarihi' => self::formatPeriod($startPeriod),
            'bitisTarihi' => self::formatPeriod($endPeriod),
        ];

        if ($vdKodu !== null && trim($vdKodu) !== '') {
            $data['vdKodu'] = trim($vdKodu);
        }

        $response = $this->http->postList(
            url: $this->http->config()->apiUrl('tahakkuklarim/tahakkuk-sorgula'),
            data: $data,
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: $sortField,
            sortType: $sortType,
            pageName: self::PAGE_NAME,
        );

        $rows = $response['tahakkukList'] ?? [];
        $items = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = TahakkukItem::fromArray($row);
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
     * Tek bir tahakkuk fişinin PDF görüntüleme / indirme linkini (`reportLink`) döndürür.
     */
    public function getSlipPdfLink(
        TahakkukItem|string $tahakkukOrFisNo,
        ?string $secureId = null,
        ?string $orgOid = null,
    ): string {
        if ($tahakkukOrFisNo instanceof TahakkukItem) {
            $fisNo = $tahakkukOrFisNo->fisNo;
            $resolvedSecureId = $tahakkukOrFisNo->secureId;
            $resolvedOrgOid = $tahakkukOrFisNo->orgOid;
        } else {
            $fisNo = $tahakkukOrFisNo;
            $resolvedSecureId = $secureId ?? '';
            $resolvedOrgOid = $orgOid ?? '';
        }

        if ($fisNo === '' || $resolvedSecureId === '' || $resolvedOrgOid === '') {
            throw new DijitalVergiException('Tahakkuk fişi PDF linki için fisNo, secureId ve orgOid zorunludur.');
        }

        $response = $this->http->post(
            url: $this->http->config()->apiUrl('tahakkuklarim/tahakkuk-goruntule'),
            json: [
                'data' => [
                    'secureId' => $resolvedSecureId,
                    'orgoid' => $resolvedOrgOid,
                    'thkFisNo' => $fisNo,
                ],
            ],
        );

        $link = (string) ($response['reportLink'] ?? '');
        if ($link === '') {
            throw new ApiException(
                'Tahakkuk fişi PDF bağlantısı alınamadı.',
                200,
                HttpClient::parseMessages($response),
                $response,
            );
        }

        return $link;
    }

    /**
     * Tahakkuk listesini PDF veya EXCEL olarak dışa aktarım bağlantısını (`reportLink`) döndürür.
     */
    public function exportListLink(
        DateTimeInterface|string $startPeriod,
        DateTimeInterface|string $endPeriod,
        string $reportType = 'PDF',
        ?string $vdKodu = null,
        int $totalRows = 100,
        string $sortField = 'kabulTarihi',
        SortDirection $sortType = SortDirection::Desc,
    ): string {
        $data = [
            'baslangicTarihi' => self::formatPeriod($startPeriod),
            'bitisTarihi' => self::formatPeriod($endPeriod),
            'body' => ['totalRows' => max(1, $totalRows)],
        ];

        if ($vdKodu !== null && trim($vdKodu) !== '') {
            $data['vdKodu'] = trim($vdKodu);
        }

        $response = $this->http->post(
            url: $this->http->config()->apiUrl('tahakkuklarim/tahakkuk-sorgula'),
            json: [
                'meta' => [
                    'pagination' => ['pageNo' => 1, 'pageSize' => max(1, $totalRows)],
                    'sortFieldName' => $sortField,
                    'sortType' => $sortType->value,
                    'filters' => [],
                ],
                'data' => $data,
                'toBeReported' => true,
                'returnType' => 'BASE64',
                'reportType' => strtoupper($reportType),
            ],
            pageName: self::PAGE_NAME,
        );

        $link = (string) ($response['reportLink'] ?? '');
        if ($link === '') {
            throw new ApiException(
                'Tahakkuk liste raporu bağlantısı alınamadı.',
                200,
                HttpClient::parseMessages($response),
                $response,
            );
        }

        return $link;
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
