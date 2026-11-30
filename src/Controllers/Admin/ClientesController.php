<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;

final class ClientesController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('admin/clientes/lista', ['clientes' => $this->app->clients()->all(), 'menu' => 'clientes']);
    }

    public function novo(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->form(['id' => null, 'nome' => '', 'helpdesk_client_id' => '', 'ativo' => 1]);
    }

    public function editar(string $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $c = $this->app->clients()->find((int) $id);
        return $c ? $this->form($c) : Response::redirect('/admin/clientes');
    }

    public function salvar(string $id = ''): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }

        $dados = [
            'id'                 => $id !== '' ? (int) $id : null,
            'nome'               => trim(Request::post('nome')),
            'helpdesk_client_id' => trim(Request::post('helpdesk_client_id')),
            'ativo'              => Request::post('ativo') === '1' ? 1 : 0,
        ];
        $helpdesk = self::intOrNull($dados['helpdesk_client_id']);

        $erro = null;
        if ($dados['nome'] === '' || mb_strlen($dados['nome']) > 150) {
            $erro = 'Informe o nome do cliente (até 150 caracteres).';
        } elseif ($dados['helpdesk_client_id'] !== '' && $helpdesk === null) {
            $erro = 'O código do helpdesk deve ser numérico.';
        }

        if ($erro === null) {
            try {
                if ($dados['id'] === null) {
                    $novo = $this->app->clients()->create($dados['nome'], $helpdesk);
                    $this->audit('cliente_criado', "cliente:{$novo}", ['nome' => $dados['nome'], 'helpdesk' => $helpdesk]);
                } else {
                    $this->app->clients()->update($dados['id'], $dados['nome'], $helpdesk, (bool) $dados['ativo']);
                    $this->audit('cliente_alterado', "cliente:{$dados['id']}", ['nome' => $dados['nome'], 'helpdesk' => $helpdesk, 'ativo' => $dados['ativo']]);
                }
                Session::flash('ok', 'Cliente salvo.');
                return Response::redirect('/admin/clientes');
            } catch (\InvalidArgumentException $e) {
                $erro = $e->getMessage();
            }
        }

        return $this->form($dados, $erro, 422);
    }

    /** @param array<string, mixed> $c */
    private function form(array $c, ?string $erro = null, int $status = 200): Response
    {
        return $this->render('admin/clientes/form', ['cliente' => $c, 'erro' => $erro, 'menu' => 'clientes'], $status);
    }
}
