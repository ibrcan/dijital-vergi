<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Icannettr\DijitalVergi\DijitalVergiClient;
use Icannettr\DijitalVergi\Enums\SortDirection;
use PHPUnit\Framework\TestCase;

final class DebtServiceTest extends TestCase
{
    public function testGetSummaryParsesCategoriesAndTotal(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'ozetBilgi' => [
                    'vergi' => ['toplam' => '1.250,50'],
                    'mtv' => ['toplam' => 750.0],
                ],
                'messages' => [],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $summary = $client->debts()->getSummary(useCache: false);

        self::assertTrue($summary->hasDebt());
        self::assertSame(1250.5, $summary->categories['vergi']);
        self::assertSame(750.0, $summary->categories['mtv']);
        self::assertSame(2000.5, $summary->totalDebt());

        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/payment/api/debtinformation-homepage-summary/false',
            (string) $history[0]['request']->getUri(),
        );
        self::assertSame('Bearer jwt-token', $history[0]['request']->getHeaderLine('Authorization'));
        self::assertSame('odeme-borc-islemleri', $history[0]['request']->getHeaderLine('page-name'));
    }

    public function testListDebtsMapsDebtItemsAndFilters(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'tumBorclar' => '3.450,75',
                'seciliBorclar' => '0',
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 20],
                'borclar' => [
                    [
                        'vdAdi' => 'ANKARA VD',
                        'belgeNo' => '202611010001',
                        'vergiTuru' => '0015 - KDV',
                        'donem' => '10/2026-10/2026',
                        'vadeTarihi' => '28/11/2026',
                        'asilBorc' => '3.200,00',
                        'gecikmeZammi' => '250,75',
                        'toplam' => '3.450,75',
                        'plaka' => '',
                        'ozelPlaka' => null,
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $filters = [
            ['fieldName' => 'vergiTuruHizli', 'values' => ['0015'], 'oper' => 'EQUALS'],
        ];

        $result = $client->debts()->listDebts(
            useCache: true,
            pageNo: 1,
            pageSize: 20,
            sortField: 'vdAdi',
            sortType: SortDirection::Asc,
            filters: $filters,
        );

        self::assertSame(3450.75, $result->tumBorclar);
        self::assertCount(1, $result->items);

        $item = $result->items[0];
        self::assertSame('ANKARA VD', $item->vdAdi);
        self::assertSame('202611010001', $item->belgeNo);
        self::assertSame('0015 - KDV', $item->vergiTuru);
        self::assertSame(3200.0, $item->asilBorc);
        self::assertSame(250.75, $item->gecikmeZammi);
        self::assertSame(3450.75, $item->toplam);
        self::assertNull($item->plaka);

        $payload = json_decode((string) $history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([
            'meta' => [
                'pagination' => ['pageNo' => 1, 'pageSize' => 20],
                'filters' => $filters,
                'sortFieldName' => 'vdAdi',
                'sortType' => 'ASC',
            ],
        ], $payload);
    }

    public function testListAllDebtsFetchesMultiplePages(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 2, 'pageNo' => 1, 'pageSize' => 1],
                'borclar' => [
                    ['vdAdi' => 'VD-1', 'belgeNo' => 'B1', 'toplam' => 100],
                ],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 2, 'pageNo' => 2, 'pageSize' => 1],
                'borclar' => [
                    ['vdAdi' => 'VD-2', 'belgeNo' => 'B2', 'toplam' => 200],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $all = $client->debts()->listAllDebts(pageSize: 1);

        self::assertCount(2, $all);
        self::assertSame('B1', $all[0]->belgeNo);
        self::assertSame('B2', $all[1]->belgeNo);
        self::assertCount(2, $history);
    }

    /**
     * @param list<Response> $responses
     * @param array<int, array<string, mixed>> $history
     */
    private function createMockedClient(array $responses, array &$history): DijitalVergiClient
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        return new DijitalVergiClient(httpClient: new GuzzleClient(['handler' => $stack]));
    }
}
