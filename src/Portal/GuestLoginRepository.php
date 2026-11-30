<?php

declare(strict_types=1);

namespace App\Portal;

use PDO;

final class GuestLoginRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, string> $dados campos validados e normalizados
     */
    public function create(
        int $siteId,
        string $mac,
        ?string $apMac,
        ?string $ssid,
        string $ip,
        string $userAgent,
        array $dados,
        int $termosVersao,
        bool $exportaHelpdesk,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO guest_logins (site_id, mac, ap_mac, ssid, ip, user_agent, dados, termos_versao, aceite_em, helpdesk_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)'
        );
        $stmt->execute([
            $siteId, $mac, $apMac, $ssid, $ip, $userAgent,
            json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $termosVersao,
            $exportaHelpdesk ? 'pendente' : 'nao_aplicavel',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function markUnifi(int $id, bool $ok, ?string $erro = null): void
    {
        $this->pdo->prepare('UPDATE guest_logins SET unifi_ok = ?, unifi_erro = ? WHERE id = ?')
            ->execute([(int) $ok, $erro !== null ? mb_substr($erro, 0, 255) : null, $id]);
    }

    public function markHelpdesk(int $id, string $status, ?string $erro = null): void
    {
        $this->pdo->prepare(
            'UPDATE guest_logins SET helpdesk_status = ?, helpdesk_erro = ?, helpdesk_tentativas = helpdesk_tentativas + 1 WHERE id = ?'
        )->execute([$status, $erro !== null ? mb_substr($erro, 0, 255) : null, $id]);
    }

    /**
     * Acessos liberados cuja exportação ao helpdesk ainda não foi concluída.
     *
     * @return list<array<string, mixed>>
     */
    public function pendingHelpdesk(int $maxTentativas, int $limit = 200): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT g.id, g.mac, g.dados, g.created_at, c.helpdesk_client_id
               FROM guest_logins g
               JOIN sites s ON s.id = g.site_id
               JOIN clients c ON c.id = s.client_id
              WHERE g.unifi_ok = 1 AND g.helpdesk_status IN ('pendente', 'erro')
                AND g.helpdesk_tentativas < ? AND c.helpdesk_client_id IS NOT NULL
              ORDER BY g.id LIMIT " . (int) $limit
        );
        $stmt->execute([$maxTentativas]);
        return $stmt->fetchAll();
    }
}
