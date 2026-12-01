<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Tests;

use DateTimeImmutable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Icannettr\DijitalVergi\DijitalVergiClient;
use Icannettr\DijitalVergi\Enums\SortDirection;
use PHPUnit\Framework\TestCase;

final class EArsivServiceTest extends TestCase
{
    public function testCheckMucbirSebepReturnsMaxRange(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'yetki' => true,
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $status = $client->eArsiv()->checkMucbirSebep();

        self::assertTrue($status->yetki);
        self::assertSame(15, $status->maxDateRangeDays());
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/eislemler/earsiv/mucbir-sebep',
            (string) $history[0]['request']->getUri(),
        );
        self::assertSame('Bearer jwt-token', $history[0]['request']->getHeaderLine('Authorization'));
        self::assertSame('e-arsiv-faturalarim', $history[0]['request']->getHeaderLine('page-name'));
    }

    public function testListIncomingInvoicesSendsListEnvelopeAndMapsDtos(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => [
                    'total' => 2,
                    'pageNo' => 1,
                    'pageSize' => 10,
                ],
                'resultListDenormalized' => [
                    [
                        'tcknVkn' => '1111111111',
                        'unvan' => 'ÖRNEK TEDARİKÇİ A.Ş.',
                        'faturaNo' => 'GIB2026000000001',
                        'duzenlenmeTarihi' => '05/11/2026',
                        'toplamTutar' => '1.000,00',
                        'vergilerTutari' => '200,00',
                        'odenecekTutar' => '1.200,00',
                        'paraBirimi' => 'TRY',
                        'tesisatNumarasi' => null,
                        'gonderimSekli' => 'ELEKTRONIK',
                        'iptalItirazDurum' => '',
                        'iptalItirazTarihi' => null,
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $result = $client->eArsiv()->listIncomingInvoices(
            startDate: new DateTimeImmutable('2026-11-01'),
            endDate: '2026-11-07',
            pageNo: 1,
            pageSize: 10,
            sortField: 'faturaNo',
            sortType: SortDirection::Desc,
        );

        self::assertSame(2, $result->pageDetail->total);
        self::assertCount(1, $result->items);

        $invoice = $result->items[0];
        self::assertSame('1111111111', $invoice->tcknVkn);
        self::assertSame('ÖRNEK TEDARİKÇİ A.Ş.', $invoice->unvan);
        self::assertSame('GIB2026000000001', $invoice->faturaNo);
        self::assertSame(1000.0, $invoice->toplamTutar);
        self::assertSame(200.0, $invoice->vergilerTutari);
        self::assertSame(1200.0, $invoice->odenecekTutar);
        self::assertSame('TRY', $invoice->paraBirimi);
        self::assertNull($invoice->iptalItirazDurum);

        $payload = json_decode((string) $history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([
            'meta' => [
                'pagination' => ['pageNo' => 1, 'pageSize' => 10],
                'filters' => [],
                'sortFieldName' => 'faturaNo',
                'sortType' => 'DESC',
            ],
            'data' => [
                'duzenlenmeTarihiBas' => '01/11/2026',
                'duzenlenmeTarihiSon' => '07/11/2026',
            ],
        ], $payload);
    }

    public function testListAllIncomingInvoicesFetchesMultiplePages(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 2, 'pageNo' => 1, 'pageSize' => 1],
                'resultListDenormalized' => [
                    ['faturaNo' => 'INV-1', 'odenecekTutar' => 100],
                ],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 2, 'pageNo' => 2, 'pageSize' => 1],
                'resultListDenormalized' => [
                    ['faturaNo' => 'INV-2', 'odenecekTutar' => 250],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $all = $client->eArsiv()->listAllIncomingInvoices('01/11/2026', '07/11/2026', pageSize: 1);

        self::assertCount(2, $all);
        self::assertSame('INV-1', $all[0]->faturaNo);
        self::assertSame('INV-2', $all[1]->faturaNo);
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
