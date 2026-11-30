<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config;
use App\Http\Response;
use Throwable;

/**
 * Verificação de saúde para monitoramento (Zabbix).
 * Não expõe versões nem detalhes internos; o detalhe da falha vai para o log.
 */
final class HealthController
{
    public function __construct(private readonly Config $config)
    {
    }

    public function index(): Response
    {
        $checks = [
            'config' => $this->check(fn () => $this->config->appKey()),
        ];

        $ok = !in_array(false, $checks, true);

        return Response::json([
            'status' => $ok ? 'ok' : 'falha',
            'checks' => array_map(fn (bool $c) => $c ? 'ok' : 'falha', $checks),
        ], $ok ? 200 : 503);
    }

    private function check(callable $fn): bool
    {
        try {
            $fn();
            return true;
        } catch (Throwable $e) {
            error_log('[captive-portal] health: ' . $e->getMessage());
            return false;
        }
    }
}
