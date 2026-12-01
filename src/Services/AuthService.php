<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Services;

use Icannettr\DijitalVergi\DTO\CaptchaChallenge;
use Icannettr\DijitalVergi\DTO\LoginResult;
use Icannettr\DijitalVergi\DTO\UserInfo;
use Icannettr\DijitalVergi\Enums\TwoFactorChannel;
use Icannettr\DijitalVergi\Exceptions\AuthenticationException;
use Icannettr\DijitalVergi\Http\HttpClient;

final class AuthService
{
    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * Giriş ekranı için yeni resim doğrulama kodu (CAPTCHA) ve cid üretir.
     */
    public function getCaptcha(): CaptchaChallenge
    {
        $response = $this->http->get(
            url: $this->http->config()->captchaUrl('getnewcaptcha'),
            sendAuth: false,
        );

        return CaptchaChallenge::fromArray($response);
    }

    /**
     * Kullanıcı kodu (TCKN/VKN), şifre, kullanıcının okuduğu doğrulama kodu ve cid ile giriş yapar.
     *
     * Standart girişte token'ı istemciye otomatik kaydeder.
     * 2FA aktifse twoFactorRequired=true ve twoFactorUuid ile döner.
     */
    public function login(
        string $userId,
        string $password,
        string $captchaCode,
        string $captchaId,
    ): LoginResult {
        $response = $this->http->post(
            url: $this->http->config()->authUrl('tdvd/login'),
            json: [
                'userid' => trim($userId),
                'sifre' => $password,
                'dk' => trim($captchaCode),
                'imageId' => $captchaId,
            ],
            pageName: 'login',
            sendAuth: false,
        );

        $messages = HttpClient::parseMessages($response);

        if (isset($response['token']) && is_string($response['token']) && $response['token'] !== '') {
            $this->http->setToken($response['token']);

            return new LoginResult(
                authenticated: true,
                token: $response['token'],
                twoFactorRequired: false,
                messages: $messages,
                raw: $response,
            );
        }

        if (isset($response['uuid']) && is_string($response['uuid']) && $response['uuid'] !== '') {
            return new LoginResult(
                authenticated: false,
                token: null,
                twoFactorRequired: true,
                twoFactorUuid: $response['uuid'],
                messages: $messages,
                raw: $response,
            );
        }

        throw new AuthenticationException(
            message: $this->firstErrorText($messages, 'Giriş başarısız oldu. Bilgilerinizi veya doğrulama kodunu kontrol edin.'),
            statusCode: 200,
            apiMessages: $messages,
            responseBody: $response,
        );
    }

    /**
     * 2FA aktif hesaplar için SMS veya mobil bildirim (OTP) gönderir.
     *
     * @return array<string, mixed>
     */
    public function sendOtp(
        string $twoFactorUuid,
        TwoFactorChannel $channel = TwoFactorChannel::Sms,
    ): array {
        return $this->http->post(
            url: $this->http->config()->authUrl('tdvd/two-factor/send-otp'),
            json: [
                'uuid' => $twoFactorUuid,
                'notificationType' => $channel->value,
            ],
            pageName: 'login',
            sendAuth: false,
        );
    }

    /**
     * 2FA OTP kodunu doğrular ve giriş işlemini tamamlar.
     */
    public function verifyOtp(string $twoFactorUuid, ?string $otpCode = null): LoginResult
    {
        $payload = ['uuid' => $twoFactorUuid];
        if ($otpCode !== null && trim($otpCode) !== '') {
            $payload['onayKodu'] = trim($otpCode);
        }

        $response = $this->http->post(
            url: $this->http->config()->authUrl('tdvd/two-factor/otp-onay-login'),
            json: $payload,
            pageName: 'login',
            sendAuth: false,
        );

        $messages = HttpClient::parseMessages($response);

        if (isset($response['token']) && is_string($response['token']) && $response['token'] !== '') {
            $this->http->setToken($response['token']);

            return new LoginResult(
                authenticated: true,
                token: $response['token'],
                twoFactorRequired: false,
                twoFactorUuid: $twoFactorUuid,
                messages: $messages,
                raw: $response,
            );
        }

        throw new AuthenticationException(
            message: $this->firstErrorText($messages, '2FA doğrulaması başarısız oldu.'),
            statusCode: 200,
            apiMessages: $messages,
            responseBody: $response,
        );
    }

    /**
     * Devam eden 2FA giriş oturumunu iptal eder.
     *
     * @return array<string, mixed>
     */
    public function cancelTwoFactor(string $twoFactorUuid): array
    {
        return $this->http->post(
            url: $this->http->config()->authUrl('tdvd/two-factor/cancel'),
            json: ['uuid' => $twoFactorUuid],
            pageName: 'login',
            sendAuth: false,
        );
    }

    /**
     * Oturum açmış kullanıcının portal profil ve yetki bilgisini getirir.
     */
    public function getUserInfo(): UserInfo
    {
        $response = $this->http->get(
            url: $this->http->config()->authUrl('tdvd/user-info'),
        );

        return UserInfo::fromArray($response);
    }

    /**
     * Mevcut oturumu sonlandırır ve istemcideki token'ı temizler.
     */
    public function logout(): void
    {
        try {
            if ($this->http->isAuthenticated()) {
                $this->http->post(
                    url: $this->http->config()->authUrl('tdvd/logout'),
                );
            }
        } finally {
            $this->http->setToken(null);
        }
    }

    /**
     * @param list<\Icannettr\DijitalVergi\DTO\ApiMessage> $messages
     */
    private function firstErrorText(array $messages, string $fallback): string
    {
        foreach ($messages as $message) {
            if ($message->isError() && $message->text !== '') {
                return $message->text;
            }
        }

        foreach ($messages as $message) {
            if ($message->text !== '') {
                return $message->text;
            }
        }

        return $fallback;
    }
}
