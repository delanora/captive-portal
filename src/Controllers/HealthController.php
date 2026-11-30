<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Services;
use Throwable;

/**
 * Verificação de saúde para monitoramento (Zabbix).
 * Não expõe versões nem detalhes internos; o detalhe da falha vai para o log.
 * Não consulta a controladora nem o helpdesk a cada chamada, para não gerar carga externa.
 */
final class HealthController
{
    public function __construct(private readonly Services $app)
    {
    }

    public function index(): Response
    {
        $checks = [
            'config' => $this->check(fn () => $this->app->config->appKey()),
            'banco'  => $this->check(fn () => $this->app->db()->local()->query('SELECT 1')->fetchColumn()),
            'disco'  => $this->check(function () {
                if (!is_writable($this->app->stateDir())) {
                    throw new \RuntimeException('diretório de estado sem permissão de escrita');
                }
            }),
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
