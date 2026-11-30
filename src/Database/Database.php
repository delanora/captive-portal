<?php

declare(strict_types=1);

namespace App\Database;

use App\Config;
use PDO;

/**
 * Conexões PDO sob demanda: banco local (dados do sistema) e helpdesk (somente SELECT/INSERT na tabela de visitantes).
 */
final class Database
{
    private ?PDO $local = null;
    private ?PDO $helpdesk = null;

    public function __construct(private readonly Config $config)
    {
    }

    public function local(): PDO
    {
        return $this->local ??= self::connect($this->config->get('database'), 5);
    }

    public function helpdesk(): PDO
    {
        return $this->helpdesk ??= self::connect($this->config->get('helpdesk'), 3);
    }

    public function helpdeskTable(): string
    {
        $table = (string) $this->config->get('helpdesk.table', 'captive');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            throw new \RuntimeException('Nome de tabela do helpdesk inválido na configuração');
        }
        return $table;
    }

    /** @param array<string, mixed>|null $c */
    private static function connect(?array $c, int $timeout): PDO
    {
        if (!$c || empty($c['name']) || empty($c['user'])) {
            throw new \RuntimeException('Configuração de banco incompleta');
        }

        $dsn = !empty($c['socket'])
            ? "mysql:unix_socket={$c['socket']};dbname={$c['name']};charset=utf8mb4"
            : "mysql:host={$c['host']};port=" . (int) ($c['port'] ?? 3306) . ";dbname={$c['name']};charset=utf8mb4";

        return new PDO($dsn, (string) $c['user'], (string) ($c['password'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => $timeout,
        ]);
    }
}
