<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Admin\AdminUserRepository;
use App\Http\Request;
use App\Http\Response;
use App\Http\Session;

final class AuthController extends AdminController
{
    private const LIMITE_IP = [20, 900]; // 20 tentativas por IP a cada 15 min

    public function form(): Response
    {
        if (!$this->networkAllowed()) {
            return Response::html('Acesso negado.', 403);
        }
        if (is_int(Session::get('admin_id'))) {
            return Response::redirect('/admin');
        }
        return $this->render('admin/login', ['email' => '']);
    }

    public function login(): Response
    {
        if (!$this->networkAllowed()) {
            return Response::html('Acesso negado.', 403);
        }

        $email = mb_strtolower(trim(Request::post('email')));
        $senha = Request::post('senha');
        $erro = 'E-mail ou senha incorretos.';

        if (!Session::checkCsrf(Request::post('_csrf'))) {
            Session::flash('erro', 'A página expirou. Tente novamente.');
            return Response::redirect('/admin/login');
        }

        if (!$this->app->rateLimiter()->hit('admin-login:' . Request::ip(), ...self::LIMITE_IP)) {
            $this->app->audit()->log(null, $email, 'login_limite_ip', null, [], Request::ip());
            return $this->render('admin/login', ['email' => $email, 'erro' => 'Muitas tentativas. Aguarde alguns minutos.'], 429);
        }

        $repo = $this->app->adminUsers();
        $u = $email !== '' ? $repo->findByEmail($email) : null;

        if ($u === null || !(int) $u['ativo']) {
            // Mesmo custo de uma verificação real, para não revelar se o e-mail existe
            password_verify($senha, AdminUserRepository::hash('senha-inexistente-' . $email));
            $this->app->audit()->log(null, $email, 'login_falha', null, ['motivo' => $u ? 'inativo' : 'inexistente'], Request::ip());
            return $this->render('admin/login', ['email' => $email, 'erro' => $erro], 401);
        }

        if (AdminUserRepository::bloqueado($u)) {
            $this->app->audit()->log((int) $u['id'], $email, 'login_bloqueado', null, [], Request::ip());
            return $this->render('admin/login', ['email' => $email,
                'erro' => 'Acesso temporariamente bloqueado por excesso de tentativas. Aguarde ' . AdminUserRepository::BLOQUEIO_MINUTOS . ' minutos.'], 423);
        }

        if (!password_verify($senha, (string) $u['senha_hash'])) {
            $repo->registrarFalha((int) $u['id']);
            $this->app->audit()->log((int) $u['id'], $email, 'login_falha', null, ['motivo' => 'senha'], Request::ip());
            return $this->render('admin/login', ['email' => $email, 'erro' => $erro], 401);
        }

        $novoHash = password_needs_rehash((string) $u['senha_hash'], PASSWORD_ARGON2ID) ? AdminUserRepository::hash($senha) : null;
        $repo->registrarLogin((int) $u['id'], $novoHash);

        Session::regenerate();
        Session::set('admin_id', (int) $u['id']);
        Session::set('admin_inicio', time());
        Session::set('admin_atividade', time());
        $this->app->audit()->log((int) $u['id'], $email, 'login_ok', null, [], Request::ip());

        return Response::redirect((int) $u['trocar_senha'] ? '/admin/conta/senha' : '/admin');
    }

    public function logout(): Response
    {
        if (Session::checkCsrf(Request::post('_csrf')) && is_int($id = Session::get('admin_id'))) {
            $this->app->audit()->log($id, null, 'logout', null, [], Request::ip());
        }
        Session::destroy();
        return Response::redirect('/admin/login');
    }
}
