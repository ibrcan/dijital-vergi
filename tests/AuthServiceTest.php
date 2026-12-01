<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Icannettr\DijitalVergi\DijitalVergiClient;
use Icannettr\DijitalVergi\Enums\TwoFactorChannel;
use Icannettr\DijitalVergi\Exceptions\AuthenticationException;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    public function testGetCaptchaReturnsChallenge(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'captchaImgBase64' => base64_encode('fake-png-bytes'),
                'cid' => 'cid-12345',
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $captcha = $client->auth()->getCaptcha();

        self::assertSame('cid-12345', $captcha->cid);
        self::assertSame('fake-png-bytes', $captcha->toBinary());
        self::assertStringStartsWith('data:image/png;base64,', $captcha->toDataUri());
        self::assertCount(1, $history);
        self::assertSame('GET', $history[0]['request']->getMethod());
        self::assertSame(
            'https://dijital.gib.gov.tr/apigateway/captcha/getnewcaptcha',
            (string) $history[0]['request']->getUri(),
        );
    }

    public function testLoginStoresBearerTokenAndSendsExpectedPayload(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'token' => 'jwt-token-xyz',
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $result = $client->auth()->login('1234567890', '654321', 'AB12CD', 'cid-12345');

        self::assertTrue($result->authenticated);
        self::assertFalse($result->twoFactorRequired);
        self::assertSame('jwt-token-xyz', $result->token);
        self::assertSame('jwt-token-xyz', $client->getToken());
        self::assertTrue($client->isAuthenticated());

        $request = $history[0]['request'];
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://dijital.gib.gov.tr/apigateway/auth/tdvd/login', (string) $request->getUri());
        self::assertSame('fe', $request->getHeaderLine('ui-client'));
        self::assertSame('login', $request->getHeaderLine('page-name'));

        $body = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([
            'userid' => '1234567890',
            'sifre' => '654321',
            'dk' => 'AB12CD',
            'imageId' => 'cid-12345',
        ], $body);
    }

    public function testTwoFactorFlowCompletesLogin(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'uuid' => '2fa-uuid-999',
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'messages' => [['type' => 'INFO', 'text' => 'SMS gönderildi.']],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'token' => 'jwt-after-2fa',
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $first = $client->auth()->login('1234567890', '654321', 'AB12CD', 'cid-12345');
        self::assertFalse($first->authenticated);
        self::assertTrue($first->twoFactorRequired);
        self::assertSame('2fa-uuid-999', $first->twoFactorUuid);

        $client->auth()->sendOtp($first->twoFactorUuid, TwoFactorChannel::Sms);
        $verified = $client->auth()->verifyOtp($first->twoFactorUuid, '123456');

        self::assertTrue($verified->authenticated);
        self::assertSame('jwt-after-2fa', $client->getToken());

        $sendOtpBody = json_decode((string) $history[1]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['uuid' => '2fa-uuid-999', 'notificationType' => 'SMS'], $sendOtpBody);

        $verifyBody = json_decode((string) $history[2]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['uuid' => '2fa-uuid-999', 'onayKodu' => '123456'], $verifyBody);
    }

    public function testLoginThrowsAuthenticationExceptionOnErrorMessages(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'messages' => [
                    ['type' => 'ERROR', 'text' => 'Doğrulama kodu hatalı.', 'code' => 'CAPTCHA_ERR'],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Doğrulama kodu hatalı.');

        $client->auth()->login('1234567890', '654321', 'WRONG', 'cid-12345');
    }

    public function testLogoutClearsToken(): void
    {
        $history = [];
        $client = $this->createMockedClient([
            new Response(200, ['Content-Type' => 'application/json'], '{}'),
        ], $history);

        $client->setToken('active-token');
        $client->auth()->logout();

        self::assertNull($client->getToken());
        self::assertFalse($client->isAuthenticated());
        self::assertSame('Bearer active-token', $history[0]['request']->getHeaderLine('Authorization'));
        self::assertSame('https://dijital.gib.gov.tr/apigateway/auth/tdvd/logout', (string) $history[0]['request']->getUri());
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
