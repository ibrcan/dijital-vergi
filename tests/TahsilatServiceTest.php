<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Ibrcan\DijitalVergi\DijitalVergiClient;
use PHPUnit\Framework\TestCase;

final class TahsilatServiceTest extends TestCase
{
    public function testListReceiptsAndGetReceiptPdfLink(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'dataList' => [
                    [
                        'secureId' => 'sec-alindi-1',
                        'alindiNo' => 'ALN-2026-001',
                        'odemeKaynagi' => 'BANKA',
                        'odemeYeri' => 'ZİRAAT BANKASI',
                        'islemTarihi' => '25/11/2026',
                        'thsSekli' => 'E-TAHSİLAT',
                        'odemeSekli' => 'HAVALE',
                        'toplamOdenen' => '12.345,67',
                        'indir' => '1',
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'https://dijital.gib.gov.tr/download/alindi-1.pdf',
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $result = $client->tahsilat()->listReceipts(2026);

        self::assertCount(1, $result->items);
        $alindi = $result->items[0];
        self::assertSame('ALN-2026-001', $alindi->alindiNo);
        self::assertSame(12345.67, $alindi->toplamOdenen);
        self::assertTrue($alindi->downloadable);
        self::assertSame('2026', $alindi->year());

        $pdfLink = $client->tahsilat()->getReceiptPdfLink($alindi);
        self::assertSame('https://dijital.gib.gov.tr/download/alindi-1.pdf', $pdfLink);

        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahsilat-bilgilerim/alindi-sorgula',
            (string) $history[0]['request']->getUri(),
        );
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahsilat-bilgilerim/alindi-indir',
            (string) $history[1]['request']->getUri(),
        );

        $downloadPayload = json_decode((string) $history[1]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([
            'data' => [
                'alindiNo' => 'ALN-2026-001',
                'secureId' => 'sec-alindi-1',
            ],
            'toBeLink' => true,
        ], $downloadPayload);
    }

    public function testListPaymentsAndPaymentDetails(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'dataList' => [
                    [
                        'secureId' => 'sec-odeme-1',
                        'orgOid' => '006253',
                        'alindiNo' => 'ALN-2026-001',
                        'odemeBelgeNo' => 'BLG-999',
                        'vergiDairesi' => 'ANKARA VD',
                        'vergiTuru' => '0015 - KDV',
                        'vergiDonem' => '10/2026',
                        'odemeTarihi' => '25/11/2026',
                        'odenen' => '5.000,00',
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'dataList' => [
                    [
                        'vergiTuru' => '0015 - KDV',
                        'taksit' => '1',
                        'odenenTutar' => '4.800,00',
                        'gecikmeZammi' => '200,00',
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $payments = $client->tahsilat()->listPayments('ALN-2026-001', 'sec-alindi-1', 2026);
        self::assertCount(1, $payments->items);
        $odeme = $payments->items[0];
        self::assertSame('BLG-999', $odeme->odemeBelgeNo);
        self::assertSame(5000.0, $odeme->odenen);

        $details = $client->tahsilat()->listPaymentDetails($odeme);
        self::assertCount(1, $details->items);
        self::assertSame(4800.0, $details->items[0]->odenenTutar);
        self::assertSame(200.0, $details->items[0]->gecikmeZammi);

        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahsilat-bilgilerim/odeme-sorgula',
            (string) $history[0]['request']->getUri(),
        );
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahsilat-bilgilerim/odeme-detay-sorgula',
            (string) $history[1]['request']->getUri(),
        );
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
