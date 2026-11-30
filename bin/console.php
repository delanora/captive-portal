#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Comandos de administração pela linha de comando (uso como root no servidor).
 * Os cadastros aqui são provisórios até o painel (Fases 2 e 3).
 *
 *   php bin/console.php migrate
 *   php bin/console.php controller:add --nome=... --url=https://host:porta [--pin=sha256//...]
 *        (lê {"username": "...", "password": "..."} da entrada padrão, nunca da linha de comando)
 *   php bin/console.php controller:pin <url>
 *   php bin/console.php controller:test <id>
 *   php bin/console.php site:add --controller=<id> --unifi-site=<id> --nome=... [--cliente=<id>]
 *        [--minutos=360] [--redirect=https://...] [--termos-arquivo=caminho]
 *   php bin/console.php site:list
 *   php bin/console.php helpdesk:retry
 *   php bin/console.php admin:create --email=... --nome="..."   (pede a senha sem exibir)
 *   php bin/console.php admin:list
 *   php bin/console.php admin:unlock <email>
 */

use App\Admin\AdminUserRepository;
use App\Config;
use App\Controllers\PortalController;
use App\UniFi\TlsPin;
use App\Database\Migrator;
use App\Portal\FieldCatalog;
use App\Services;
use App\Validation\Validators;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new Services(Config::load(getenv('CAPTIVE_CONFIG') ?: '/etc/captive-portal/config.php'));
date_default_timezone_set((string) $app->config->get('app.timezone', 'America/Sao_Paulo'));

$cmd = $argv[1] ?? '';
$args = [];
$pos = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z-]+)=(.*)$/s', $a, $m)) {
        $args[$m[1]] = $m[2];
    } else {
        $pos[] = $a;
    }
}

$fail = static function (string $msg): never {
    fwrite(STDERR, "ERRO: {$msg}\n");
    exit(1);
};

try {
    switch ($cmd) {
        case 'migrate':
            $done = (new Migrator($app->db()->local(), dirname(__DIR__) . '/database/migrations'))->run();
            echo $done ? 'Aplicadas: ' . implode(', ', $done) . "\n" : "Nenhuma migration pendente.\n";
            break;

        case 'controller:pin':
            $c = TlsPin::fetch($pos[0] ?? $fail('informe a URL'));
            echo "Certificado: CN={$c['cn']}, emissor={$c['emissor']}, válido até {$c['valido_ate']}\n{$c['pin']}\n";
            break;

        case 'admin:create':
            // Interativo: a senha é digitada sem eco e nunca aparece na linha de comando
            $email = $args['email'] ?? $fail('--email obrigatório');
            $nome = $args['nome'] ?? $fail('--nome obrigatório');
            if (!Validators::email($email)) {
                $fail('e-mail inválido');
            }
            $ler = static function (string $prompt): string {
                fwrite(STDOUT, $prompt);
                shell_exec('stty -echo 2>/dev/null');
                $v = rtrim((string) fgets(STDIN), "\r\n");
                shell_exec('stty echo 2>/dev/null');
                fwrite(STDOUT, "\n");
                return $v;
            };
            $s1 = $ler('Senha (mín. ' . AdminUserRepository::SENHA_MIN . ' caracteres): ');
            $s2 = $ler('Repita a senha: ');
            if ($s1 !== $s2) {
                $fail('as senhas não conferem');
            }
            $id = $app->adminUsers()->create($nome, $email, $s1, false);
            $app->audit()->log(null, $email, 'admin_criado_cli', "admin:{$id}");
            echo "Administrador criado: id {$id}. Acesse /admin/login pela rede interna.\n";
            break;

        case 'admin:list':
            foreach ($app->adminUsers()->all() as $u) {
                printf("%3d  %-30s %-35s ativo=%d ultimo_login=%s\n", $u['id'], $u['nome'], $u['email'], $u['ativo'], $u['ultimo_login_em'] ?? '-');
            }
            break;

        case 'admin:unlock':
            $u = $app->adminUsers()->findByEmail($pos[0] ?? $fail('informe o e-mail')) ?? $fail('administrador não encontrado');
            $app->adminUsers()->desbloquear((int) $u['id']);
            $app->audit()->log(null, (string) $u['email'], 'admin_desbloqueado_cli', "admin:{$u['id']}");
            echo "Desbloqueado.\n";
            break;

        case 'controller:add':
            $creds = json_decode((string) stream_get_contents(STDIN), true);
            if (!is_array($creds) || empty($creds['username']) || empty($creds['password'])) {
                $fail('envie {"username": "...", "password": "..."} pela entrada padrão');
            }
            $id = $app->controllers()->create(
                $args['nome'] ?? $fail('--nome obrigatório'),
                $args['url'] ?? $fail('--url obrigatório'),
                (string) $creds['username'],
                (string) $creds['password'],
                $args['pin'] ?? null,
            );
            echo "Controladora cadastrada: id {$id}\n";
            break;

        case 'controller:test':
            $id = (int) ($pos[0] ?? $fail('informe o id'));
            $sites = $app->controllers()->client($id)->listSites();
            echo 'Login OK. Sites visíveis: ' . count($sites) . "\n";
            foreach ($sites as $s) {
                printf("  %-12s %s\n", $s['name'], $s['desc']);
            }
            break;

        case 'site:add':
            $termos = isset($args['termos-arquivo'])
                ? (string) file_get_contents($args['termos-arquivo'])
                : $fail('--termos-arquivo obrigatório');
            $redirect = isset($args['redirect']) ? (Validators::url($args['redirect']) ?? $fail('--redirect inválido')) : null;
            $id = $app->sites()->create([
                'controller_id'      => (int) ($args['controller'] ?? $fail('--controller obrigatório')),
                'client_id'          => isset($args['cliente']) ? (int) $args['cliente'] : null,
                'unifi_site'         => $args['unifi-site'] ?? $fail('--unifi-site obrigatório'),
                'nome'               => $args['nome'] ?? $fail('--nome obrigatório'),
                'duracao_minutos'    => (int) ($args['minutos'] ?? 360),
                'redirect_url'       => $redirect,
                'form_fields'        => FieldCatalog::DEFAULT,
                'termos_texto'       => trim($termos),
            ]);
            echo "Site cadastrado: id {$id}\n";
            break;

        case 'site:list':
            foreach ($app->sites()->all() as $s) {
                printf("%3d  %-12s %-30s ativo=%d cliente=%s helpdesk=%s %d min\n", $s['id'], $s['unifi_site'], $s['nome'],
                    $s['ativo'], $s['cliente_nome'] ?? '-', $s['helpdesk_client_id'] ?? '-', $s['duracao_minutos']);
            }
            break;

        case 'helpdesk:retry':
            $logins = $app->guestLogins();
            $pend = $logins->pendingHelpdesk(PortalController::helpdeskMaxTentativas());
            $ok = 0;
            foreach ($pend as $p) {
                try {
                    $status = $app->helpdesk()->export((int) $p['helpdesk_client_id'], (string) $p['mac'],
                        json_decode((string) $p['dados'], true), new DateTimeImmutable((string) $p['created_at']));
                    $logins->markHelpdesk((int) $p['id'], $status);
                    $ok++;
                } catch (Throwable $e) {
                    $logins->markHelpdesk((int) $p['id'], 'erro', $e->getMessage());
                    error_log("[captive-portal] helpdesk:retry login {$p['id']}: {$e->getMessage()}");
                }
            }
            $app->rateLimiter()->purgeExpired();
            echo 'Pendentes: ' . count($pend) . ", reenviados: {$ok}\n";
            break;

        default:
            fwrite(STDERR, "Comandos: migrate, controller:add, controller:pin, controller:test, site:add, site:list, helpdesk:retry, admin:create, admin:list, admin:unlock\n");
            exit(1);
    }
} catch (Throwable $e) {
    $fail($e->getMessage());
}
