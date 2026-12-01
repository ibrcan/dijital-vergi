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
use Icannettr\DijitalVergi\Exceptions\DijitalVergiException;
use PHPUnit\Framework\TestCase;

final class PosServiceTest extends TestCase
{
    public function testListBankTransactionsPadsMonthAndMapsItems(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'dataList' => [
                    [
                        'vkn' => '1234567890',
                        'unvan' => 'ÖRNEK BANKA A.Ş.',
                        'uyeIsyeriNo' => '000012345678',
                        'tutar' => '45.678,90',
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $result = $client->pos()->listBankTransactions(2026, 9, pageNo: 1, pageSize: 10, sortType: SortDirection::Desc);

        self::assertCount(1, $result->items);
        self::assertSame('1234567890', $result->items[0]->vkn);
        self::assertSame('ÖRNEK BANKA A.Ş.', $result->items[0]->unvan);
        self::assertSame('000012345678', $result->items[0]->uyeIsyeriNo);
        self::assertSame(45678.9, $result->items[0]->tutar);

        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/mali-bilgiler/pos-islem/banka-bilgileri',
            (string) $history[0]['request']->getUri(),
        );
        self::assertSame('pos-islem-bilgilerim', $history[0]['request']->getHeaderLine('page-name'));

        $payload = json_decode((string) $history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['yil' => '2026', 'ay' => '09'], $payload['data']);
    }

    public function testListPaymentInstitutionTransactionsUsesExpectedEndpoint(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'pageDetail' => ['total' => 1, 'pageNo' => 1, 'pageSize' => 10],
                'dataList' => [
                    [
                        'vkn' => '9876543210',
                        'unvan' => 'ÖRNEK ÖDEME HİZMETLERİ A.Ş.',
                        'uyeIsyeriNo' => 'PAY-999',
                        'tutar' => 12500.0,
                    ],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);
        $client->setToken('jwt-token');

        $result = $client->pos()->listPaymentInstitutionTransactions('2026', '11');

        self::assertCount(1, $result->items);
        self::assertSame(12500.0, $result->items[0]->tutar);
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/mali-bilgiler/pos-islem/odeme-kurulus-bilgileri',
            (string) $history[0]['request']->getUri(),
        );
    }

    public function testInvalidMonthThrowsException(): void
    {
        $history = [];
        $client = $this->createMockedClient([], $history);

        $this->expectException(DijitalVergiException::class);

        $client->pos()->listBankTransactions(2026, 13);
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
