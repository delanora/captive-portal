<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Portal\FieldCatalog;
use App\Portal\Theme;
use App\Services;
use App\Validation\Validators;
use Throwable;

/**
 * Fluxo do visitante:
 *   GET  /guest/s/{site}/           (redirecionamento da UniFi com ?id=<mac>&ap=<mac>&ssid=...)
 *   POST /guest/s/{site}/conectar   (formulário)
 *   GET  /guest/s/{site}/termos
 *
 * O MAC do visitante vem só do redirecionamento da UniFi e fica na sessão; o POST nunca define MAC.
 */
final class PortalController
{
    private const CONTEXT_TTL = 1800;      // 30 min entre abrir o portal e enviar o formulário
    private const LIMIT_MAC = [5, 600];    // 5 envios por MAC a cada 10 min
    private const LIMIT_IP = [60, 600];    // por IP (vários visitantes podem sair pelo mesmo IP público)
    private const HELPDESK_MAX_TENTATIVAS = 10;

    public function __construct(private readonly Services $app)
    {
    }

    public function show(string $site): Response
    {
        $s = $this->app->sites()->findActive($site);
        if ($s === null) {
            return $this->page('portal/erro', ['titulo' => 'Rede não encontrada',
                'mensagem' => 'Este portal não está disponível. Procure o responsável pelo local.'], 404);
        }

        Session::start();
        $ctxKey = "portal.{$s['unifi_site']}";
        $mac = Validators::mac(Request::query('id'));

        if ($mac !== null) {
            Session::set($ctxKey, [
                'mac'  => $mac,
                'ap'   => Validators::mac(Request::query('ap')),
                'ssid' => mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', Request::query('ssid')) ?? '', 0, 64) ?: null,
                'em'   => time(),
            ]);
        } elseif (!$this->context($ctxKey)) {
            return $this->page('portal/erro', ['site' => $s, 'titulo' => 'Não foi possível identificar seu aparelho',
                'mensagem' => 'Desconecte e conecte novamente ao Wi-Fi para abrir o portal.'], 400);
        }

        return $this->form($s);
    }

    public function connect(string $site): Response
    {
        $s = $this->app->sites()->findActive($site);
        if ($s === null) {
            return $this->page('portal/erro', ['titulo' => 'Rede não encontrada',
                'mensagem' => 'Este portal não está disponível. Procure o responsável pelo local.'], 404);
        }

        Session::start();
        $ctxKey = "portal.{$s['unifi_site']}";
        $ctx = $this->context($ctxKey);

        if (!Session::checkCsrf(Request::post('_csrf')) || $ctx === null) {
            return $this->page('portal/erro', ['site' => $s, 'titulo' => 'Sessão expirada',
                'mensagem' => 'Desconecte e conecte novamente ao Wi-Fi para abrir o portal.'], 403);
        }

        $limiter = $this->app->rateLimiter();
        if (!$limiter->hit("mac:{$ctx['mac']}", ...self::LIMIT_MAC) || !$limiter->hit('ip:' . Request::ip(), ...self::LIMIT_IP)) {
            return $this->page('portal/erro', ['site' => $s, 'titulo' => 'Muitas tentativas',
                'mensagem' => 'Aguarde alguns minutos e tente novamente.'], 429);
        }

        // Validação de todos os campos configurados no site
        $dados = [];
        $erros = [];
        $old = [];
        foreach ($s['campos'] as $campo) {
            $nome = $campo['campo'];
            $valor = trim(Request::post($nome));
            $old[$nome] = mb_substr($valor, 0, 120);

            if ($valor === '') {
                if ($campo['obrigatorio']) {
                    $erros[$nome] = 'Campo obrigatório.';
                }
                continue;
            }

            $normalizado = FieldCatalog::validate($nome, $valor);
            if ($normalizado === null) {
                $erros[$nome] = FieldCatalog::definition($nome)['erro'];
            } else {
                $dados[$nome] = $normalizado;
            }
        }
        if (Request::post('termos') !== '1') {
            $erros['termos'] = 'É preciso aceitar os termos de uso.';
        }

        if ($erros !== []) {
            return $this->form($s, $old, $erros, 422);
        }

        // Registro local antes de liberar (auditoria do aceite e do resultado)
        $logins = $this->app->guestLogins();
        $exporta = $s['helpdesk_client_id'] !== null;
        $loginId = $logins->create(
            (int) $s['id'], $ctx['mac'], $ctx['ap'], $ctx['ssid'], Request::ip(), Request::userAgent(),
            $dados, (int) $s['termos_versao'], $exporta,
        );

        try {
            $this->app->controllers()->client((int) $s['controller_id'])->authorizeGuest(
                (string) $s['unifi_site'],
                $ctx['mac'],
                (int) $s['duracao_minutos'],
                $ctx['ap'],
                ['up_kbps' => $s['limite_up_kbps'], 'down_kbps' => $s['limite_down_kbps'], 'mbytes' => $s['limite_mb']],
            );
            $logins->markUnifi($loginId, true);
        } catch (Throwable $e) {
            $logins->markUnifi($loginId, false, $e->getMessage());
            error_log("[captive-portal] falha ao liberar login {$loginId} (site {$s['unifi_site']}): {$e->getMessage()}");
            return $this->page('portal/erro', ['site' => $s, 'titulo' => 'Não foi possível liberar sua conexão',
                'mensagem' => 'Tente novamente em instantes. Se persistir, procure o responsável pelo local.',
                'voltar' => true], 502);
        }

        // Exportação ao helpdesk: falha aqui não impede o acesso do visitante (fica para nova tentativa)
        if ($exporta) {
            try {
                $status = $this->app->helpdesk()->export((int) $s['helpdesk_client_id'], $ctx['mac'], $dados, new \DateTimeImmutable());
                $logins->markHelpdesk($loginId, $status);
            } catch (Throwable $e) {
                $logins->markHelpdesk($loginId, 'erro', $e->getMessage());
                error_log("[captive-portal] helpdesk: falha ao exportar login {$loginId}: {$e->getMessage()}");
            }
        }

        Session::forget($ctxKey);
        Session::regenerate();

        $redirect = $s['redirect_url'] ? Validators::url((string) $s['redirect_url']) : null;

        return $this->page('portal/sucesso', ['site' => $s, 'redirect' => $redirect]);
    }

    public function terms(string $site): Response
    {
        // Termos também de site inativo: não há dado sensível e a prévia do painel linka para cá
        $s = $this->app->sites()->findByUnifiSite($site);
        if ($s === null) {
            return $this->page('portal/erro', ['titulo' => 'Rede não encontrada',
                'mensagem' => 'Este portal não está disponível.'], 404);
        }

        return $this->page('portal/termos', ['site' => $s]);
    }

    /** CSS com a cor do site (arquivo separado por causa da CSP sem estilo inline). */
    public function tema(string $site): Response
    {
        $s = $this->app->sites()->findByUnifiSite($site);
        $css = $s && $s['cor_primaria'] ? Theme::css((string) $s['cor_primaria']) : '';

        return (new Response($css, 200, ['Content-Type' => 'text/css; charset=utf-8']))
            ->withHeader('Cache-Control', 'public, max-age=300');
    }

    /** Logo do site, sempre servido como PNG (o arquivo foi regravado no envio). */
    public function logo(string $site): Response
    {
        $s = $this->app->sites()->findByUnifiSite($site);
        $file = $s ? $this->app->logos()->file($s['logo_arquivo']) : null;
        if ($file === null) {
            return Response::redirect('/assets/logo.png');
        }

        return Response::stream(static function () use ($file): void {
            readfile($file);
        }, [
            'Content-Type'   => 'image/png',
            'Content-Length' => (string) filesize($file),
            'Cache-Control'  => 'public, max-age=300',
        ]);
    }

    /**
     * @param array<string, string> $old
     * @param array<string, string> $erros
     */
    private function form(array $s, array $old = [], array $erros = [], int $status = 200): Response
    {
        return $this->page('portal/formulario', [
            'site'  => $s,
            'old'   => $old,
            'erros' => $erros,
            'csrf'  => Session::csrfToken(),
        ], $status);
    }

    /** @return array{mac: string, ap: ?string, ssid: ?string, em: int}|null */
    private function context(string $key): ?array
    {
        $ctx = Session::get($key);
        if (!is_array($ctx) || !isset($ctx['mac'], $ctx['em']) || time() - (int) $ctx['em'] > self::CONTEXT_TTL) {
            return null;
        }
        return $ctx;
    }

    /** @param array<string, mixed> $vars */
    private function page(string $template, array $vars, int $status = 200): Response
    {
        $vars['site'] ??= null;
        return Response::html($this->app->view()->render($template, $vars), $status);
    }

    public static function helpdeskMaxTentativas(): int
    {
        return self::HELPDESK_MAX_TENTATIVAS;
    }
}
