<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Request;
use App\Http\Response;
use App\Http\Session;
use App\Portal\FieldCatalog;
use App\Portal\SiteRepository;
use App\Portal\Theme;
use App\Validation\Validators;
use Throwable;

/**
 * Cadastro de sites pela web:
 *   1. escolher a controladora  →  2. escolher o site na lista da API  →  3. configurar (cria inativo)
 *   →  conferir a prévia e o diagnóstico  →  ativar.
 */
final class SitesController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('admin/sites/lista', ['sites' => $this->app->sites()->all(), 'menu' => 'sites']);
    }

    /** Passos 1 e 2: controladora e site da UniFi. */
    public function novo(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $controladoras = $this->app->controllers()->all();
        $ctrlId = self::intOrNull(Request::query('controladora'))
            ?? (count($controladoras) === 1 ? (int) $controladoras[0]['id'] : null);

        $sitesUnifi = null;
        $erro = null;
        if ($ctrlId !== null) {
            try {
                $cadastrados = array_flip($this->app->sites()->registeredUnifiSites());
                $sitesUnifi = array_map(
                    fn (array $s) => $s + ['cadastrado' => isset($cadastrados[$s['name']])],
                    $this->app->controllers()->client($ctrlId)->listSites(),
                );
                // Ainda não cadastrados primeiro; depois por nome
                usort($sitesUnifi, fn (array $a, array $b) => [$a['cadastrado'], mb_strtolower($a['desc'])] <=> [$b['cadastrado'], mb_strtolower($b['desc'])]);
            } catch (Throwable $e) {
                $erro = 'Não foi possível consultar a controladora: ' . $e->getMessage();
            }
        }

        return $this->render('admin/sites/novo', [
            'controladoras' => $controladoras,
            'ctrlId'        => $ctrlId,
            'sitesUnifi'    => $sitesUnifi,
            'busca'         => mb_substr(trim(Request::query('busca')), 0, 60),
            'erro'          => $erro,
            'menu'          => 'sites',
        ]);
    }

    /** Passo 3: formulário de configuração para um site escolhido na controladora. */
    public function configurar(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $ctrlId = self::intOrNull(Request::query('controladora'));
        $unifi = Request::query('site');
        $desc = mb_substr(trim(Request::query('nome')), 0, 150);

        if ($ctrlId === null || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $unifi)) {
            return Response::redirect('/admin/sites/novo');
        }

        return $this->form([
            'id' => null, 'controller_id' => $ctrlId, 'unifi_site' => $unifi, 'client_id' => null,
            'nome' => $desc !== '' ? $desc : $unifi, 'titulo' => $desc !== '' ? $desc : 'Wi-Fi',
            'texto_boas_vindas' => '', 'cor_primaria' => '', 'duracao_minutos' => 360,
            'limite_down_kbps' => '', 'limite_up_kbps' => '', 'limite_mb' => '', 'redirect_url' => '',
            'campos' => FieldCatalog::DEFAULT, 'termos_texto' => $this->termosPadrao(), 'termos_versao' => 1,
            'ativo' => 0, 'logo_arquivo' => null,
        ]);
    }

    public function criar(): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }

        [$d, $erros] = $this->lerFormulario();
        $d['id'] = null;
        $d['controller_id'] = (int) Request::post('controller_id');
        $d['unifi_site'] = Request::post('unifi_site');
        $d['ativo'] = 0;
        $d['logo_arquivo'] = null;

        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $d['unifi_site'])) {
            return Response::redirect('/admin/sites/novo');
        }
        if (in_array($d['unifi_site'], $this->app->sites()->registeredUnifiSites(), true)) {
            $erros['geral'] = 'Este site da UniFi já está cadastrado.';
        }

        // Confirma na controladora que o site existe (também testa a conexão antes de salvar)
        if ($erros === []) {
            try {
                $nomes = array_column($this->app->controllers()->client($d['controller_id'])->listSites(), 'name');
                if (!in_array($d['unifi_site'], $nomes, true)) {
                    $erros['geral'] = 'O site não foi encontrado nesta controladora.';
                }
            } catch (Throwable $e) {
                $erros['geral'] = 'Não foi possível confirmar o site na controladora: ' . $e->getMessage();
            }
        }

        if ($erros !== []) {
            return $this->form($d, $erros, 422);
        }

        $id = $this->app->sites()->create($d + ['ativo' => false]);
        $this->audit('site_criado', "site:{$id}", ['unifi_site' => $d['unifi_site'], 'nome' => $d['nome']]);
        Session::flash('ok', 'Site criado inativo. Confira a prévia e o diagnóstico antes de ativar.');

        return Response::redirect("/admin/sites/{$id}");
    }

    public function editar(string $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $s = $this->app->sites()->find((int) $id);
        return $s ? $this->form($s) : Response::redirect('/admin/sites');
    }

    public function salvar(string $id): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $atual = $this->app->sites()->find((int) $id);
        if (!$atual) {
            return Response::redirect('/admin/sites');
        }

        [$d, $erros] = $this->lerFormulario();
        if ($erros !== []) {
            return $this->form($d + array_intersect_key($atual, array_flip(
                ['id', 'controller_id', 'unifi_site', 'ativo', 'logo_arquivo', 'termos_versao', 'controladora_nome', 'termos_atualizados_em']
            )), $erros, 422);
        }

        $novaVersao = $this->app->sites()->update((int) $id, $d);
        $this->audit('site_alterado', "site:{$id}", ['termos_nova_versao' => $novaVersao]);
        Session::flash('ok', $novaVersao
            ? 'Site salvo. Os termos mudaram e passaram para a versão ' . ((int) $atual['termos_versao'] + 1) . '.'
            : 'Site salvo.');

        return Response::redirect("/admin/sites/{$id}");
    }

    public function ativo(string $id): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $s = $this->app->sites()->find((int) $id);
        if ($s) {
            $ativar = Request::post('ativo') === '1';
            $this->app->sites()->setAtivo((int) $id, $ativar);
            $this->audit($ativar ? 'site_ativado' : 'site_desativado', "site:{$id}", ['unifi_site' => $s['unifi_site']]);
            Session::flash('ok', $ativar ? 'Site ativado: o portal já atende os visitantes.' : 'Site desativado: o portal deixou de atender. O histórico foi mantido.');
        }
        return Response::redirect("/admin/sites/{$id}");
    }

    public function logo(string $id): Response
    {
        if ($r = $this->guardPost()) {
            return $r;
        }
        $s = $this->app->sites()->find((int) $id);
        if (!$s) {
            return Response::redirect('/admin/sites');
        }

        $logos = $this->app->logos();
        try {
            if (Request::post('remover') === '1') {
                $logos->delete($s['logo_arquivo']);
                $this->app->sites()->setLogo((int) $id, null);
                $this->audit('site_logo_removido', "site:{$id}");
                Session::flash('ok', 'Logo removido. O portal volta a usar o logo padrão.');
            } else {
                $novo = $logos->store((int) $id, is_array($_FILES['logo'] ?? null) ? $_FILES['logo'] : []);
                $this->app->sites()->setLogo((int) $id, $novo);
                $logos->delete($s['logo_arquivo']);
                $this->audit('site_logo_alterado', "site:{$id}");
                Session::flash('ok', 'Logo atualizado.');
            }
        } catch (\InvalidArgumentException $e) {
            Session::flash('erro', $e->getMessage());
        }

        return Response::redirect("/admin/sites/{$id}");
    }

    /** Prévia do portal com a configuração salva (envio desativado). */
    public function previa(string $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $s = $this->app->sites()->find((int) $id);
        if (!$s) {
            return Response::redirect('/admin/sites');
        }

        $html = $this->app->view()->render('portal/formulario', [
            'site' => $s, 'old' => [], 'erros' => [], 'csrf' => '', 'previa' => true,
        ], 'portal/layout');

        return Response::html($html)->withHeader('X-Robots-Tag', 'noindex');
    }

    /**
     * Lê e valida o formulário de configuração.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function lerFormulario(): array
    {
        $erros = [];
        $num = function (string $campo, int $min, int $max, ?string $rotulo = null, bool $obrigatorio = false) use (&$erros): ?int {
            $v = trim(Request::post($campo));
            if ($v === '') {
                if ($obrigatorio) {
                    $erros[$campo] = 'Obrigatório.';
                }
                return null;
            }
            if (!ctype_digit($v) || (int) $v < $min || (int) $v > $max) {
                $erros[$campo] = sprintf('%s: informe um número entre %d e %d.', $rotulo ?? 'Valor', $min, $max);
                return null;
            }
            return (int) $v;
        };

        $d = [
            'nome'              => trim(Request::post('nome')),
            'titulo'            => trim(Request::post('titulo')),
            'texto_boas_vindas' => trim(Request::post('texto_boas_vindas')),
            'client_id'         => self::intOrNull(Request::post('client_id')),
            'duracao_minutos'   => $num('duracao_minutos', 1, SiteRepository::DURACAO_MAX, 'Duração', true),
            'limite_down_kbps'  => $num('limite_down_kbps', 64, 10_000_000, 'Download'),
            'limite_up_kbps'    => $num('limite_up_kbps', 64, 10_000_000, 'Upload'),
            'limite_mb'         => $num('limite_mb', 1, 1_000_000, 'Volume'),
            'redirect_url'      => trim(Request::post('redirect_url')),
            'cor_primaria'      => trim(Request::post('cor_primaria')),
            'termos_texto'      => str_replace("\r\n", "\n", trim(Request::post('termos_texto'))),
        ];

        if ($d['nome'] === '' || mb_strlen($d['nome']) > 150) {
            $erros['nome'] = 'Informe o nome (até 150 caracteres).';
        }
        if ($d['titulo'] === '' || mb_strlen($d['titulo']) > 150) {
            $erros['titulo'] = 'Informe o título exibido no portal (até 150 caracteres).';
        }
        if (mb_strlen($d['texto_boas_vindas']) > 500) {
            $erros['texto_boas_vindas'] = 'Até 500 caracteres.';
        }
        $d['texto_boas_vindas'] = $d['texto_boas_vindas'] !== '' ? $d['texto_boas_vindas'] : null;

        if ($d['client_id'] !== null && !$this->app->clients()->find($d['client_id'])) {
            $erros['client_id'] = 'Cliente inválido.';
        }

        if ($d['redirect_url'] !== '') {
            $url = Validators::url($d['redirect_url']);
            if ($url === null) {
                $erros['redirect_url'] = 'Informe um endereço completo, começando com https://.';
            } else {
                $d['redirect_url'] = $url;
            }
        } else {
            $d['redirect_url'] = null;
        }

        if ($d['cor_primaria'] !== '') {
            $cor = Theme::cor($d['cor_primaria']);
            if ($cor === null) {
                $erros['cor_primaria'] = 'Use o formato #RRGGBB.';
            } elseif (Theme::contrasteComBranco($cor) < Theme::CONTRASTE_MIN) {
                $erros['cor_primaria'] = sprintf('Cor clara demais: o texto branco do botão ficaria ilegível (contraste %.1f:1, mínimo 4,5:1).', Theme::contrasteComBranco($cor));
            } else {
                $d['cor_primaria'] = $cor === Theme::PADRAO ? null : $cor;
            }
        } else {
            $d['cor_primaria'] = null;
        }

        // Campos do formulário: só os do catálogo, na ordem do catálogo
        $post = is_array($_POST['campos'] ?? null) ? $_POST['campos'] : [];
        $campos = [];
        foreach (FieldCatalog::available() as $campo) {
            $c = is_array($post[$campo] ?? null) ? $post[$campo] : [];
            if (($c['usar'] ?? '') === '1') {
                $campos[] = ['campo' => $campo, 'obrigatorio' => ($c['obrigatorio'] ?? '') === '1'];
            }
        }
        if ($campos === []) {
            $erros['campos'] = 'Escolha pelo menos um campo.';
            $campos = FieldCatalog::DEFAULT;
        }
        $d['form_fields'] = $campos;
        $d['campos'] = $campos;

        if ($d['termos_texto'] === '' || mb_strlen($d['termos_texto']) > 20000) {
            $erros['termos_texto'] = 'Informe os termos de uso (até 20.000 caracteres).';
        }

        return [$d, $erros];
    }

    /**
     * @param array<string, mixed> $s
     * @param array<string, string> $erros
     */
    private function form(array $s, array $erros = [], int $status = 200): Response
    {
        $diagnostico = null;
        if (!empty($s['id'])) {
            $diagnostico = $this->diagnostico($s);
        }

        return $this->render('admin/sites/form', [
            'site'        => $s,
            'erros'       => $erros,
            'clientes'    => $this->app->clients()->options(),
            'catalogo'    => FieldCatalog::available(),
            'diagnostico' => $diagnostico,
            'portalIp'    => $this->app->portalIp(),
            'menu'        => 'sites',
        ], $status);
    }

    /**
     * Confere na controladora se o portal externo do site aponta para este servidor (somente leitura).
     *
     * @param array<string, mixed> $s
     * @return array{ok: bool, itens: list<array{rotulo: string, ok: bool, valor: string}>, erro: ?string}
     */
    private function diagnostico(array $s): array
    {
        try {
            $g = $this->app->controllers()->client((int) $s['controller_id'])->guestAccess((string) $s['unifi_site']);
        } catch (Throwable $e) {
            return ['ok' => false, 'itens' => [], 'erro' => 'Controladora inacessível: ' . $e->getMessage()];
        }
        if ($g === null) {
            return ['ok' => false, 'itens' => [], 'erro' => 'A controladora não retornou a configuração de visitantes deste site.'];
        }

        $ip = $this->app->portalIp();
        $itens = [
            ['rotulo' => 'Portal de visitantes', 'ok' => $g['portal_ativo'], 'valor' => $g['portal_ativo'] ? 'Ativado' : 'Desativado'],
            ['rotulo' => 'Autenticação', 'ok' => $g['portal_externo'], 'valor' => $g['portal_externo'] ? 'Portal externo' : 'Outro método'],
            ['rotulo' => 'Endereço do portal', 'ok' => $g['ip_portal'] === $ip, 'valor' => $g['ip_portal'] !== '' ? $g['ip_portal'] : '—'],
        ];

        return ['ok' => !in_array(false, array_column($itens, 'ok'), true), 'itens' => $itens, 'erro' => null];
    }

    private function termosPadrao(): string
    {
        return trim((string) @file_get_contents(dirname(__DIR__, 3) . '/config/termos-padrao.txt'));
    }
}
