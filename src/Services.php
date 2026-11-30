<?php

declare(strict_types=1);

namespace App;

use App\Admin\AdminUserRepository;
use App\Admin\AuditLog;
use App\Admin\ClientRepository;
use App\Admin\VisitorQuery;
use App\Database\Database;
use App\Portal\GuestLoginRepository;
use App\Portal\HelpdeskExporter;
use App\Portal\LogoStore;
use App\Portal\SiteRepository;
use App\Security\Crypto;
use App\Security\RateLimiter;
use App\UniFi\ControllerRepository;

/**
 * Montagem dos serviços da aplicação, criados sob demanda (uma instância por requisição).
 */
final class Services
{
    private ?Database $db = null;
    private ?Crypto $crypto = null;

    public function __construct(public readonly Config $config)
    {
    }

    public function db(): Database
    {
        return $this->db ??= new Database($this->config);
    }

    public function crypto(): Crypto
    {
        return $this->crypto ??= new Crypto($this->config->appKey());
    }

    public function sites(): SiteRepository
    {
        return new SiteRepository($this->db()->local());
    }

    public function guestLogins(): GuestLoginRepository
    {
        return new GuestLoginRepository($this->db()->local());
    }

    public function controllers(): ControllerRepository
    {
        return new ControllerRepository($this->db()->local(), $this->crypto(), $this->stateDir());
    }

    public function rateLimiter(): RateLimiter
    {
        return new RateLimiter($this->db()->local());
    }

    public function helpdesk(): HelpdeskExporter
    {
        return new HelpdeskExporter($this->db()->helpdesk(), $this->db()->helpdeskTable());
    }

    public function adminUsers(): AdminUserRepository
    {
        return new AdminUserRepository($this->db()->local());
    }

    public function clients(): ClientRepository
    {
        return new ClientRepository($this->db()->local());
    }

    public function audit(): AuditLog
    {
        return new AuditLog($this->db()->local());
    }

    /** @param array<string, string> $filtros */
    public function visitors(array $filtros): VisitorQuery
    {
        return new VisitorQuery($this->db()->local(), $filtros);
    }

    public function logos(): LogoStore
    {
        return new LogoStore($this->stateDir() . '/logos');
    }

    /** IP que as controladoras devem usar como portal externo (para o diagnóstico dos sites). */
    public function portalIp(): string
    {
        return (string) $this->config->get('portal.ip', '172.16.31.172');
    }

    public function stateDir(): string
    {
        return (string) $this->config->get('app.state_dir', '/var/lib/captive-portal');
    }

    public function view(): View
    {
        return new View(dirname(__DIR__) . '/templates');
    }
}
