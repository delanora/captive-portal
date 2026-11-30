<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Response;

final class DashboardController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $pdo = $this->app->db()->local();
        $n = static fn (string $sql) => (int) $pdo->query($sql)->fetchColumn();

        $indicadores = [
            'sites_ativos'       => $n('SELECT COUNT(*) FROM sites WHERE ativo = 1'),
            'acessos_hoje'       => $n('SELECT COUNT(*) FROM guest_logins WHERE created_at >= CURDATE() AND unifi_ok = 1'),
            'acessos_7d'         => $n('SELECT COUNT(*) FROM guest_logins WHERE created_at >= CURDATE() - INTERVAL 6 DAY AND unifi_ok = 1'),
            'falhas_hoje'        => $n('SELECT COUNT(*) FROM guest_logins WHERE created_at >= CURDATE() AND unifi_ok = 0'),
            'helpdesk_pendentes' => $n("SELECT COUNT(*) FROM guest_logins WHERE unifi_ok = 1 AND helpdesk_status IN ('pendente', 'erro')"),
        ];

        $porSite = $pdo->query(
            'SELECT s.nome, COUNT(g.id) AS acessos
               FROM sites s LEFT JOIN guest_logins g ON g.site_id = s.id AND g.unifi_ok = 1 AND g.created_at >= CURDATE() - INTERVAL 6 DAY
              WHERE s.ativo = 1 GROUP BY s.id ORDER BY acessos DESC, s.nome LIMIT 10'
        )->fetchAll();

        $falhas = $pdo->query(
            'SELECT g.created_at, s.nome AS site, g.unifi_erro
               FROM guest_logins g JOIN sites s ON s.id = g.site_id
              WHERE g.unifi_ok = 0 ORDER BY g.id DESC LIMIT 5'
        )->fetchAll();

        return $this->render('admin/dashboard', compact('indicadores', 'porSite', 'falhas') + ['menu' => 'inicio']);
    }
}
