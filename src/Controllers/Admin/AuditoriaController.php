<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Admin\AuditLog;
use App\Http\Request;
use App\Http\Response;

final class AuditoriaController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $log = $this->app->audit();
        $acoes = $log->acoes();
        $acao = in_array(Request::query('acao'), $acoes, true) ? Request::query('acao') : '';
        $pagina = self::pagina();

        return $this->render('admin/auditoria/lista', [
            'resultado' => $log->page($pagina, $acao),
            'acoes'     => $acoes,
            'acao'      => $acao,
            'pagina'    => $pagina,
            'porPagina' => AuditLog::POR_PAGINA,
            'qs'        => $acao !== '' ? http_build_query(['acao' => $acao]) : '',
            'menu'      => 'auditoria',
        ]);
    }
}
