<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Ibrcan\DijitalVergi\DijitalVergiClient;
use Ibrcan\DijitalVergi\DTO\AlindiListResult;
use PHPUnit\Framework\TestCase;

final class TahsilatServiceTest extends TestCase
{
    public function testListReceiptsParsesFilterOptionsAndGetReceiptPdfLink(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'vergiTurleriList' => [
                    ['vergiKodu' => '0015', 'vergiUzunAdi' => 'KATMA DEĞER VERGİSİ'],
                ],
                'vergiDairesiList' => [
                    ['orgOid' => '006253', 'vdAdi' => 'ANKARA VD'],
                ],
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

        self::assertInstanceOf(AlindiListResult::class, $result);
        self::assertCount(1, $result->items);
        self::assertCount(1, $result->vergiTurleri);
        self::assertSame('0015', $result->vergiTurleri[0]->vergiKodu);
        self::assertCount(1, $result->vergiDaireleri);
        self::assertSame('006253', $result->vergiDaireleri[0]->orgOid);
        self::assertSame('ANKARA VD', $result->vergiDaireleri[0]->vdAdi);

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

    public function testListAllReceiptsFetchesAllPages(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 2, 'pageNo' => 1, 'pageSize' => 1],
                'dataList' => [['secureId' => 's1', 'alindiNo' => 'ALN-1', 'toplamOdenen' => 100]],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 2, 'pageNo' => 2, 'pageSize' => 1],
                'dataList' => [['secureId' => 's2', 'alindiNo' => 'ALN-2', 'toplamOdenen' => 200]],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $all = $client->tahsilat()->listAllReceipts(2026, pageSize: 1);

        self::assertCount(2, $all);
        self::assertSame('ALN-1', $all[0]->alindiNo);
        self::assertSame('ALN-2', $all[1]->alindiNo);
        self::assertCount(2, $history);
    }

    public function testExportReceiptsExcelDetailedAndSummary(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'https://dijital.gib.gov.tr/download/alindi-detayli.xlsx',
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'https://dijital.gib.gov.tr/download/alindi-detaysiz.xlsx',
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $detailed = $client->tahsilat()->exportReceiptsExcelLink(2026, detailed: true);
        $summary = $client->tahsilat()->exportReceiptsExcelLink(2026, detailed: false);

        self::assertSame('https://dijital.gib.gov.tr/download/alindi-detayli.xlsx', $detailed);
        self::assertSame('https://dijital.gib.gov.tr/download/alindi-detaysiz.xlsx', $summary);
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahsilat-bilgilerim/alindi-detayli-excel',
            (string) $history[0]['request']->getUri(),
        );
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahsilat-bilgilerim/alindi-detaysiz-excel',
            (string) $history[1]['request']->getUri(),
        );
    }

    public function testListPaymentsDetailsAndExports(): void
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
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'data:application/pdf;base64,' . base64_encode('%PDF-1.4-payments'),
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'https://dijital.gib.gov.tr/download/tahsilat.xlsx',
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'data:application/pdf;base64,' . base64_encode('%PDF-1.4-detail'),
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

        $payPdfLink = $client->tahsilat()->exportPaymentsPdfLink('ALN-2026-001', 'sec-alindi-1', 2026);
        self::assertSame('%PDF-1.4-payments', $client->downloadReport($payPdfLink));

        $payExcelLink = $client->tahsilat()->exportPaymentsExcelLink('ALN-2026-001', detailed: true, secureId: 'sec-alindi-1', year: 2026);
        self::assertSame('https://dijital.gib.gov.tr/download/tahsilat.xlsx', $payExcelLink);
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahsilat-bilgilerim/tahsilat-detayli-excel',
            (string) $history[3]['request']->getUri(),
        );

        $detailPdfLink = $client->tahsilat()->exportPaymentDetailsLink($odeme, 'PDF');
        self::assertSame('%PDF-1.4-detail', $client->downloadReport($detailPdfLink));
    }

    public function testDownloadReportSupportsHttpUrlAndSaveToFile(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.7-binary-content'),
        ], $history);
        $client->setToken('jwt-token');

        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dijital-vergi-test-' . uniqid('', true) . '.pdf';

        try {
            $bytes = $client->saveReportToFile('https://dijital.gib.gov.tr/download/alindi.pdf', $tmpFile);

            self::assertSame(strlen('%PDF-1.7-binary-content'), $bytes);
            self::assertSame('%PDF-1.7-binary-content', file_get_contents($tmpFile));
            self::assertSame('Bearer jwt-token', $history[0]['request']->getHeaderLine('Authorization'));
        } finally {
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }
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
