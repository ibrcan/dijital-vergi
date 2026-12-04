<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi;

use GuzzleHttp\ClientInterface;
use Ibrcan\DijitalVergi\Http\HttpClient;
use Ibrcan\DijitalVergi\Services\AuthService;
use Ibrcan\DijitalVergi\Services\DebtService;
use Ibrcan\DijitalVergi\Services\EArsivService;
use Ibrcan\DijitalVergi\Services\ETebligatService;
use Ibrcan\DijitalVergi\Services\PosService;
use Ibrcan\DijitalVergi\Services\TahakkukService;
use Ibrcan\DijitalVergi\Services\TahsilatService;

final class DijitalVergiClient
{
    private readonly HttpClient $http;
    private ?AuthService $authService = null;
    private ?EArsivService $eArsivService = null;
    private ?DebtService $debtService = null;
    private ?ETebligatService $eTebligatService = null;
    private ?PosService $posService = null;
    private ?TahakkukService $tahakkukService = null;
    private ?TahsilatService $tahsilatService = null;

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

    public function tahakkuk(): TahakkukService
    {
        return $this->tahakkukService ??= new TahakkukService($this->http);
    }

    public function tahsilat(): TahsilatService
    {
        return $this->tahsilatService ??= new TahsilatService($this->http);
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

    /**
     * Herhangi bir servisten dönen `reportLink` (PDF/Excel URL veya data URI) içeriğini binary olarak indirir.
     */
    public function downloadReport(string $reportLink): string
    {
        return $this->http->downloadReport($reportLink);
    }

    /**
     * Herhangi bir servisten dönen `reportLink` içeriğini belirtilen dosya yoluna kaydeder.
     */
    public function saveReportToFile(string $reportLink, string $filePath): int
    {
        return $this->http->saveReportToFile($reportLink, $filePath);
    }
}
