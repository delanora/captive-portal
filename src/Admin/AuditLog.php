<?php

declare(strict_types=1);

namespace App\Admin;

use PDO;

/**
 * Registro de quem fez o quê no painel. Nunca gravar senhas ou dados pessoais de visitantes em "detalhes".
 */
final class AuditLog
{
    public const POR_PAGINA = 50;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, mixed> $detalhes */
    public function log(?int $adminId, ?string $email, string $acao, ?string $alvo = null, array $detalhes = [], ?string $ip = null): void
    {
        $this->pdo->prepare(
            'INSERT INTO audit_log (admin_id, email, acao, alvo, detalhes, ip) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $adminId,
            $email !== null ? mb_substr($email, 0, 190) : null,
            $acao,
            $alvo !== null ? mb_substr($alvo, 0, 100) : null,
            $detalhes ? json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            $ip,
        ]);
    }

    /** @return array{itens: list<array<string, mixed>>, total: int} */
    public function page(int $pagina, string $acao = ''): array
    {
        $where = $acao !== '' ? 'WHERE acao = ?' : '';
        $params = $acao !== '' ? [$acao] : [];

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM audit_log {$where}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = max(0, ($pagina - 1) * self::POR_PAGINA);
        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.nome AS admin_nome FROM audit_log a LEFT JOIN admin_users u ON u.id = a.admin_id
             {$where} ORDER BY a.id DESC LIMIT " . self::POR_PAGINA . " OFFSET {$offset}"
        );
        $stmt->execute($params);

        return ['itens' => $stmt->fetchAll(), 'total' => $total];
    }

    /** @return list<string> */
    public function acoes(): array
    {
        return $this->pdo->query('SELECT DISTINCT acao FROM audit_log ORDER BY acao')->fetchAll(PDO::FETCH_COLUMN);
    }
}
