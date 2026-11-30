<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Validation\Validators;
use App\Http\Request;
use App\Http\Response;
use App\Http\Session;

final class AdministradoresController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('admin/administradores/lista', ['admins' => $this->app->adminUsers()->all(), 'menu' => 'administradores']);
    }

    public function novo(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->form(['id' => null, 'nome' => '', 'email' => '', 'ativo' => 1]);
    }

    public function editar(string $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $a = $this->app->adminUsers()->find((int) $id);
        return $a ? $this->form($a) : Response::redirect('/admin/administradores');
    }

    public function salvar(string $id = ''): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }

        $repo = $this->app->adminUsers();
        $a = [
            'id'    => $id !== '' ? (int) $id : null,
            'nome'  => trim(Request::post('nome')),
            'email' => mb_strtolower(trim(Request::post('email'))),
            'ativo' => Request::post('ativo') === '1' ? 1 : 0,
        ];

        if ($a['nome'] === '' || mb_strlen($a['nome']) > 150) {
            return $this->form($a, 'Informe o nome.', 422);
        }

        if ($a['id'] === null) {
            if (Validators::email($a['email']) === null) {
                return $this->form($a, 'E-mail inválido.', 422);
            }
            if ($repo->findByEmail($a['email'])) {
                return $this->form($a, 'Já existe um administrador com este e-mail.', 422);
            }
            $temporaria = self::senhaTemporaria();
            $novo = $repo->create($a['nome'], $a['email'], $temporaria, true);
            $this->audit('admin_criado', "admin:{$novo}", ['email' => $a['email']]);
            Session::flash('senha', "Senha temporária de {$a['email']}: {$temporaria} (exibida uma única vez; troca obrigatória no primeiro acesso)");
            return Response::redirect('/admin/administradores');
        }

        if ($a['id'] === (int) $this->user['id'] && !$a['ativo']) {
            return $this->form($a + ['email' => $this->user['email']], 'Você não pode desativar a própria conta.', 422);
        }

        $repo->update($a['id'], $a['nome'], (bool) $a['ativo']);
        $this->audit('admin_alterado', "admin:{$a['id']}", ['ativo' => $a['ativo']]);
        Session::flash('ok', 'Administrador salvo.');
        return Response::redirect('/admin/administradores');
    }

    public function redefinirSenha(string $id): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $a = $this->app->adminUsers()->find((int) $id);
        if (!$a) {
            return Response::redirect('/admin/administradores');
        }
        $temporaria = self::senhaTemporaria();
        $this->app->adminUsers()->setSenha((int) $id, $temporaria, true);
        $this->audit('admin_senha_redefinida', "admin:{$id}");
        Session::flash('senha', "Nova senha temporária de {$a['email']}: {$temporaria} (exibida uma única vez; troca obrigatória no primeiro acesso)");
        return Response::redirect('/admin/administradores');
    }

    public function desbloquear(string $id): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $this->app->adminUsers()->desbloquear((int) $id);
        $this->audit('admin_desbloqueado', "admin:{$id}");
        Session::flash('ok', 'Administrador desbloqueado.');
        return Response::redirect('/admin/administradores');
    }

    /** Senha temporária forte, exibida uma única vez; a troca é obrigatória no primeiro acesso. */
    private static function senhaTemporaria(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $s = '';
        for ($i = 0; $i < 16; $i++) {
            $s .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        return $s;
    }

    /** @param array<string, mixed> $a */
    private function form(array $a, ?string $erro = null, int $status = 200): Response
    {
        return $this->render('admin/administradores/form', ['admin' => $a, 'erro' => $erro, 'menu' => 'administradores'], $status);
    }
}
