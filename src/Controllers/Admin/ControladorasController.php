<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\UniFi\TlsPin;
use Throwable;

final class ControladorasController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('admin/controladoras/lista', ['controladoras' => $this->app->controllers()->all(), 'menu' => 'controladoras']);
    }

    public function novo(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->form(['id' => null, 'nome' => '', 'url' => 'https://', 'username' => '', 'tls_pin' => '']);
    }

    public function editar(string $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $c = $this->app->controllers()->find((int) $id);
        return $c ? $this->form($c) : Response::redirect('/admin/controladoras');
    }

    public function salvar(string $id = ''): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }

        $c = [
            'id'       => $id !== '' ? (int) $id : null,
            'nome'     => trim(Request::post('nome')),
            'url'      => trim(Request::post('url')),
            'username' => trim(Request::post('username')),
            'tls_pin'  => trim(Request::post('tls_pin')),
        ];
        $senha = Request::post('password');
        $certificado = null;

        // Botão "Buscar certificado": mostra o pin para conferência, sem salvar
        if (Request::post('acao') === 'buscar_pin') {
            try {
                $certificado = TlsPin::fetch($c['url']);
                $c['tls_pin'] = $certificado['pin'];
                $this->audit('controladora_pin_consultado', null, ['url' => $c['url'], 'cn' => $certificado['cn']]);
            } catch (Throwable $e) {
                return $this->form($c, $e->getMessage(), 422);
            }
            return $this->form($c, null, 200, $certificado);
        }

        $erro = match (true) {
            $c['nome'] === ''                                => 'Informe o nome.',
            $c['username'] === ''                            => 'Informe o usuário.',
            $c['id'] === null && $senha === ''               => 'Informe a senha.',
            default                                          => null,
        };

        if ($erro === null) {
            try {
                $repo = $this->app->controllers();
                if ($c['id'] === null) {
                    $novo = $repo->create($c['nome'], $c['url'], $c['username'], $senha, $c['tls_pin'] ?: null);
                    $this->audit('controladora_criada', "controladora:{$novo}", ['url' => $c['url'], 'usuario' => $c['username']]);
                } else {
                    $repo->update($c['id'], $c['nome'], $c['url'], $c['username'], $senha, $c['tls_pin'] ?: null);
                    $this->audit('controladora_alterada', "controladora:{$c['id']}", [
                        'url' => $c['url'], 'usuario' => $c['username'], 'senha_alterada' => $senha !== '',
                    ]);
                }
                Session::flash('ok', 'Controladora salva. Use "Testar conexão" para confirmar.');
                return Response::redirect('/admin/controladoras');
            } catch (\InvalidArgumentException $e) {
                $erro = $e->getMessage();
            }
        }

        return $this->form($c, $erro, 422);
    }

    public function testar(string $id): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        try {
            $sites = $this->app->controllers()->client((int) $id)->listSites();
            Session::flash('ok', 'Conexão OK: ' . count($sites) . ' site(s) visíveis para este usuário.');
            $this->audit('controladora_testada', "controladora:{$id}", ['ok' => true, 'sites' => count($sites)]);
        } catch (Throwable $e) {
            Session::flash('erro', 'Falha na conexão: ' . $e->getMessage());
            $this->audit('controladora_testada', "controladora:{$id}", ['ok' => false]);
        }
        return Response::redirect('/admin/controladoras');
    }

    /**
     * @param array<string, mixed> $c
     * @param array<string, string>|null $certificado
     */
    private function form(array $c, ?string $erro = null, int $status = 200, ?array $certificado = null): Response
    {
        return $this->render('admin/controladoras/form', [
            'controladora' => $c, 'erro' => $erro, 'certificado' => $certificado, 'menu' => 'controladoras',
        ], $status);
    }
}
