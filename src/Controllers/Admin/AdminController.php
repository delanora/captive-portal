<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Admin\Network;
use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Services;

/**
 * Base do painel: restrição de rede, sessão própria (cookie cp_adm em /admin, SameSite=Strict),
 * expiração por inatividade e absoluta, troca de senha obrigatória, CSRF em todo POST e auditoria.
 *
 * Uso em cada ação:  if ($r = $this->guard()) return $r;      (GET)
 *                    if ($r = $this->guardPost()) return $r;  (POST)
 */
abstract class AdminController
{
    protected const INATIVIDADE = 1800;      // 30 min
    protected const DURACAO_MAXIMA = 28800;  // 8 h

    /** @var array<string, mixed>|null */
    protected ?array $user = null;

    public function __construct(protected readonly Services $app)
    {
        Session::start('cp_adm', '/admin', 'Strict');
    }

    /** Rede permitida para o painel (defesa em profundidade; o nginx também restringe). */
    protected function networkAllowed(): bool
    {
        $nets = (array) $this->app->config->get('admin.allowed_networks', ['172.16.31.0/24', '127.0.0.1/32']);
        return Network::allowed(Request::ip(), array_map('strval', $nets));
    }

    protected function guard(bool $permitirTrocaSenha = false): ?Response
    {
        if (!$this->networkAllowed()) {
            return Response::html('Acesso negado.', 403);
        }

        $id = Session::get('admin_id');
        $inicio = (int) Session::get('admin_inicio', 0);
        $atividade = (int) Session::get('admin_atividade', 0);
        $agora = time();

        if (!is_int($id) || $agora - $atividade > self::INATIVIDADE || $agora - $inicio > self::DURACAO_MAXIMA) {
            if (is_int($id)) {
                Session::destroy();
                Session::start('cp_adm', '/admin', 'Strict');
                Session::flash('aviso', 'Sua sessão expirou. Entre novamente.');
            }
            return Response::redirect('/admin/login');
        }

        $user = $this->app->adminUsers()->find($id);
        if ($user === null || !(int) $user['ativo']) {
            Session::destroy();
            return Response::redirect('/admin/login');
        }

        Session::set('admin_atividade', $agora);
        $this->user = $user;

        if ((int) $user['trocar_senha'] && !$permitirTrocaSenha) {
            return Response::redirect('/admin/conta/senha');
        }

        return null;
    }

    protected function guardPost(bool $permitirTrocaSenha = false): ?Response
    {
        if ($r = $this->guard($permitirTrocaSenha)) {
            return $r;
        }
        if (!Session::checkCsrf(Request::post('_csrf'))) {
            return Response::html('Requisição inválida (token expirado). Volte e tente novamente.', 403);
        }
        return null;
    }

    /** @param array<string, mixed> $vars */
    protected function render(string $template, array $vars = [], int $status = 200): Response
    {
        $html = $this->app->view()->render($template, $vars + [
            'usuario' => $this->user,
            'csrf'    => Session::csrfToken(),
            'flash'   => Session::takeFlash(),
            'menu'    => $vars['menu'] ?? '',
        ], 'admin/layout');

        return Response::html($html, $status)->withHeader('X-Robots-Tag', 'noindex');
    }

    /** @param array<string, mixed> $detalhes */
    protected function audit(string $acao, ?string $alvo = null, array $detalhes = []): void
    {
        $this->app->audit()->log(
            $this->user !== null ? (int) $this->user['id'] : null,
            $this->user['email'] ?? null,
            $acao,
            $alvo,
            $detalhes,
            Request::ip(),
        );
    }

    protected static function intOrNull(string $v): ?int
    {
        $v = trim($v);
        return $v !== '' && ctype_digit($v) ? (int) $v : null;
    }

    protected static function pagina(): int
    {
        $p = Request::query('pagina');
        return ctype_digit($p) && (int) $p > 0 ? (int) $p : 1;
    }
}
