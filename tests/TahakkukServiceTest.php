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

final class TahakkukServiceTest extends TestCase
{
    public function testListAccrualsAndGetSlipPdfLink(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'tahakkukList' => [
                    [
                        'fisNo' => '20261115000001',
                        'secureId' => 'sec-thk-1',
                        'orgOid' => '006253',
                        'vdAdi' => 'ANKARA VD',
                        'vergiKodu' => '0015 - KDV',
                        'vergiDonem' => '10/2026-10/2026',
                        'kabulTarihi' => '26/11/2026',
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'https://dijital.gib.gov.tr/download/tahakkuk-1.pdf',
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $result = $client->tahakkuk()->listAccruals('2026-01', '2026-12', vdKodu: '006253');

        self::assertCount(1, $result->items);
        $item = $result->items[0];
        self::assertSame('20261115000001', $item->fisNo);
        self::assertSame('sec-thk-1', $item->secureId);
        self::assertSame('006253', $item->orgOid);

        $listPayload = json_decode((string) $history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahakkuklarim/tahakkuk-sorgula',
            (string) $history[0]['request']->getUri(),
        );
        self::assertSame([
            'baslangicTarihi' => '202601',
            'bitisTarihi' => '202612',
            'vdKodu' => '006253',
        ], $listPayload['data']);

        $pdfLink = $client->tahakkuk()->getSlipPdfLink($item);
        self::assertSame('https://dijital.gib.gov.tr/download/tahakkuk-1.pdf', $pdfLink);

        $viewPayload = json_decode((string) $history[1]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/api/tahakkuklarim/tahakkuk-goruntule',
            (string) $history[1]['request']->getUri(),
        );
        self::assertSame([
            'data' => [
                'secureId' => 'sec-thk-1',
                'orgoid' => '006253',
                'thkFisNo' => '20261115000001',
            ],
        ], $viewPayload);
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
