<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi;

use GuzzleHttp\ClientInterface;
use Icannettr\DijitalVergi\Http\HttpClient;
use Icannettr\DijitalVergi\Services\AuthService;
use Icannettr\DijitalVergi\Services\DebtService;
use Icannettr\DijitalVergi\Services\EArsivService;
use Icannettr\DijitalVergi\Services\ETebligatService;
use Icannettr\DijitalVergi\Services\PosService;

final class DijitalVergiClient
{
    private readonly HttpClient $http;
    private ?AuthService $authService = null;
    private ?EArsivService $eArsivService = null;
    private ?DebtService $debtService = null;
    private ?ETebligatService $eTebligatService = null;
    private ?PosService $posService = null;

    public function __construct(
        ?Config $config = null,
        ?ClientInterface $httpClient = null,
    ) {
        $this->http = new HttpClient($config ?? new Config(), $httpClient);
    }

    public function auth(): AuthService
    {
        return $this->authService ??= new AuthService($this->http);
    }

    public function eArsiv(): EArsivService
    {
        return $this->eArsivService ??= new EArsivService($this->http);
    }

    public function debts(): DebtService
    {
        return $this->debtService ??= new DebtService($this->http);
    }

    public function eTebligat(): ETebligatService
    {
        return $this->eTebligatService ??= new ETebligatService($this->http);
    }

    public function pos(): PosService
    {
        return $this->posService ??= new PosService($this->http);
    }

    public function setToken(?string $token): self
    {
        $this->http->setToken($token);

        return $this;
    }

    public function getToken(): ?string
    {
        return $this->http->getToken();
    }

    public function isAuthenticated(): bool
    {
        return $this->http->isAuthenticated();
    }

    public function http(): HttpClient
    {
        return $this->http;
    }
}
