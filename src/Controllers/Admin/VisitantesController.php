<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Admin\VisitorQuery;
use App\Http\Response;

final class VisitantesController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $q = $this->app->visitors(self::queryInput());
        $pagina = self::pagina();

        return $this->render('admin/visitantes/lista', [
            'resultado' => $q->page($pagina),
            'filtros'   => $q->filtros,
            'qs'        => $q->queryString(),
            'pagina'    => $pagina,
            'porPagina' => VisitorQuery::POR_PAGINA,
            'clientes'  => $this->app->clients()->options(),
            'sites'     => $this->app->sites()->options(),
            'menu'      => 'visitantes',
        ]);
    }

    public function exportar(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $q = $this->app->visitors(self::queryInput());
        $this->audit('visitantes_exportados', null, ['filtros' => array_filter($q->filtros, fn ($v) => $v !== null && $v !== '')]);

        $arquivo = 'visitantes-' . date('Ymd-His') . '.csv';

        return Response::stream(static function () use ($q): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para o Excel reconhecer UTF-8
            $c = VisitorQuery::csvCell(...);
            fputcsv($out, ['data', 'cliente', 'site', 'nome', 'cpf', 'telefone', 'email', 'mac', 'ap', 'ssid',
                'termos_versao', 'liberado', 'helpdesk'], ';', '"', '');
            $q->each(static function (array $r) use ($out, $c): void {
                $d = $r['dados'];
                fputcsv($out, array_map($c, [
                    $r['created_at'], $r['cliente_nome'] ?? '', $r['site_nome'],
                    $d['nome'] ?? '', $d['cpf'] ?? '', $d['telefone'] ?? '', $d['email'] ?? '',
                    $r['mac'], $r['ap_mac'] ?? '', $r['ssid'] ?? '', $r['termos_versao'],
                    $r['unifi_ok'] ? 'sim' : 'não', $r['helpdesk_status'],
                ]), ';', '"', '');
            });
            fclose($out);
        }, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $arquivo . '"',
        ]);
    }

    /** @return array<string, string> */
    private static function queryInput(): array
    {
        return array_map(fn ($v) => is_string($v) ? $v : '', $_GET);
    }
}
