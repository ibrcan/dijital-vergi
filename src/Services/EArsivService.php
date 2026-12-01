<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Services;

use DateTimeImmutable;
use DateTimeInterface;
use Icannettr\DijitalVergi\DTO\EArsivInvoice;
use Icannettr\DijitalVergi\DTO\MucbirSebepStatus;
use Icannettr\DijitalVergi\DTO\PageDetail;
use Icannettr\DijitalVergi\DTO\PaginatedResult;
use Icannettr\DijitalVergi\Enums\SortDirection;
use Icannettr\DijitalVergi\Exceptions\DijitalVergiException;
use Icannettr\DijitalVergi\Http\HttpClient;

final class EArsivService
{
    private const string PAGE_NAME = 'e-arsiv-faturalarim';

    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * Mücbir sebep yetkisini kontrol eder (yetki=false ise maks. 7 gün, true ise maks. 15 gün).
     */
    public function checkMucbirSebep(): MucbirSebepStatus
    {
        $response = $this->http->post(
            url: $this->http->config()->eIslemlerUrl('earsiv/mucbir-sebep'),
            pageName: self::PAGE_NAME,
        );

        return new MucbirSebepStatus(
            yetki: (bool) ($response['yetki'] ?? false),
            messages: HttpClient::parseMessages($response),
            raw: $response,
        );
    }

    /**
     * Adıma (firmaya) düzenlenen gelen e-Arşiv faturalarını sayfalı olarak listeler.
     *
     * @param DateTimeInterface|string $startDate DateTimeInterface, 'YYYY-MM-DD' veya 'DD/MM/YYYY'
     * @param DateTimeInterface|string $endDate   DateTimeInterface, 'YYYY-MM-DD' veya 'DD/MM/YYYY'
     * @return PaginatedResult<EArsivInvoice>
     */
    public function listIncomingInvoices(
        DateTimeInterface|string $startDate,
        DateTimeInterface|string $endDate,
        int $pageNo = 1,
        int $pageSize = 10,
        string $sortField = 'faturaNo',
        SortDirection $sortType = SortDirection::Desc,
    ): PaginatedResult {
        $response = $this->http->postList(
            url: $this->http->config()->eIslemlerUrl('earsiv/alici-list'),
            data: [
                'duzenlenmeTarihiBas' => self::formatDate($startDate),
                'duzenlenmeTarihiSon' => self::formatDate($endDate),
            ],
            pageNo: $pageNo,
            pageSize: $pageSize,
            sortField: $sortField,
            sortType: $sortType,
            pageName: self::PAGE_NAME,
        );

        $rows = $response['resultListDenormalized'] ?? [];
        $items = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = EArsivInvoice::fromArray($row);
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
     * Belirtilen tarih aralığındaki tüm sayfaları sırayla çekip tek liste halinde döndürür.
     *
     * @return list<EArsivInvoice>
     */
    public function listAllIncomingInvoices(
        DateTimeInterface|string $startDate,
        DateTimeInterface|string $endDate,
        int $pageSize = 50,
        string $sortField = 'faturaNo',
        SortDirection $sortType = SortDirection::Desc,
    ): array {
        $all = [];
        $pageNo = 1;

        do {
            $page = $this->listIncomingInvoices(
                startDate: $startDate,
                endDate: $endDate,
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

    private static function formatDate(DateTimeInterface|string $date): string
    {
        if ($date instanceof DateTimeInterface) {
            return $date->format('d/m/Y');
        }

        $trimmed = trim($date);
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $trimmed) === 1) {
            return $trimmed;
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $trimmed)
            ?: DateTimeImmutable::createFromFormat('d.m.Y', $trimmed);

        if ($parsed === false) {
            throw new DijitalVergiException(
                sprintf('Geçersiz tarih formatı: "%s". Beklenen formatlar: DD/MM/YYYY, YYYY-MM-DD veya DD.MM.YYYY.', $date),
            );
        }

        return $parsed->format('d/m/Y');
    }
}
