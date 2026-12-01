<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Icannettr\DijitalVergi\DijitalVergiClient;
use PHPUnit\Framework\TestCase;

final class ETebligatServiceTest extends TestCase
{
    public function testGetCountsParsesNotificationCounts(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'digerKurumOkunmamisTebligatSayisi' => 3,
                'digerKurumOkunmusTebligatSayisi' => 12,
                'digerKurumArsivlenmisTebligatSayisi' => 5,
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $counts = $client->eTebligat()->getCounts();

        self::assertSame(3, $counts->okunmamis);
        self::assertSame(12, $counts->okunmus);
        self::assertSame(5, $counts->arsivlenmis);
        self::assertSame(20, $counts->total());
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/etebligat/etebligat/tebligat-sayilari',
            (string) $history[0]['request']->getUri(),
        );
    }

    public function testListNotificationsMapsItemsAndFilters(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'data' => [
                    'count' => 1,
                    'tebligatDtoList' => [
                        [
                            'tarafId' => 1001,
                            'tarafSecureId' => 'sec-taraf-1',
                            'tebligId' => 2002,
                            'tebligSecureId' => 'sec-teblig-2',
                            'kurumAciklama' => 'GELİR İDARESİ BAŞKANLIĞI',
                            'altKurum' => 'ANKARA VD',
                            'belgeTuruAciklama' => 'ÖDEME EMRİ',
                            'belgeNo' => 'TEB-2026-001',
                            'gonderimZamani' => '01/12/2026 09:00',
                            'tebligZamani' => '01/12/2026 09:05',
                            'mukellefOkumaZamani' => null,
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $result = $client->eTebligat()->listNotifications(archived: false, read: false, pageNo: 1, pageSize: 10);

        self::assertCount(1, $result->items);
        self::assertSame(1, $result->pageDetail->total);

        $item = $result->items[0];
        self::assertSame('1001', $item->tarafId);
        self::assertSame('TEB-2026-001', $item->belgeNo);
        self::assertFalse($item->isRead());

        $payload = json_decode((string) $history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([
            ['fieldName' => 'arsivDurum', 'values' => ['0'], 'oper' => 'EQUALS'],
            ['fieldName' => 'okunmaDurum', 'values' => ['0'], 'oper' => 'EQUALS'],
        ], $payload['meta']['filters']);
    }

    public function testListDocumentsAndGetDownloadLink(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'data' => [
                    'tebligatDtoList' => [[
                        'tarafId' => '1001',
                        'tarafSecureId' => 'sec-taraf-1',
                        'tebligId' => '2002',
                        'tebligSecureId' => 'sec-teblig-2',
                        'kurumAciklama' => 'GİB',
                        'belgeTuruAciklama' => 'BİLDİRİM',
                        'belgeNo' => 'TEB-1',
                    ]],
                ],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'tebligBelge' => [
                    'id' => '3003',
                    'secureId' => 'sec-doc-3',
                    'belgeTip' => 'TEBLIG',
                    'uzanti' => 'pdf',
                    'adi' => 'tebligat.pdf',
                ],
                'ekler' => [[
                    'id' => '3004',
                    'secureId' => 'sec-ek-4',
                    'belgeTip' => 'EK',
                    'uzanti' => 'pdf',
                    'adi' => 'ek1.pdf',
                ]],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'reportLink' => 'https://dijital.gib.gov.tr/download/tebligat.pdf',
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $item = $client->eTebligat()->listNotifications()->items[0];
        $docs = $client->eTebligat()->listDocuments($item->tebligId, $item->tebligSecureId);

        self::assertNotNull($docs->mainDocument);
        self::assertSame('tebligat.pdf', $docs->mainDocument->adi);
        self::assertCount(1, $docs->attachments);

        $link = $client->eTebligat()->getDocumentDownloadLink($item, $docs->mainDocument);
        self::assertSame('https://dijital.gib.gov.tr/download/tebligat.pdf', $link);

        $downloadBody = json_decode((string) $history[2]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('3003', $downloadBody['data']['id']);
        self::assertSame('1001', $downloadBody['data']['tarafId']);
        self::assertSame('tebligat.pdf', $downloadBody['data']['belgeAdi']);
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
