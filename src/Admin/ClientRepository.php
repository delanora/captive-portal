<?php

declare(strict_types=1);

namespace App\Admin;

use PDO;

final class ClientRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM clients WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT c.*, (SELECT COUNT(*) FROM sites s WHERE s.client_id = c.id) AS sites
               FROM clients c ORDER BY c.nome'
        )->fetchAll();
    }

    /** @return list<array{id: int, nome: string}> */
    public function options(): array
    {
        return $this->pdo->query('SELECT id, nome FROM clients ORDER BY nome')->fetchAll();
    }

    public function create(string $nome, ?int $helpdeskId): int
    {
        $this->assertUnico($helpdeskId, null);
        $this->pdo->prepare('INSERT INTO clients (nome, helpdesk_client_id) VALUES (?, ?)')->execute([trim($nome), $helpdeskId]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $nome, ?int $helpdeskId, bool $ativo): void
    {
        $this->assertUnico($helpdeskId, $id);
        $this->pdo->prepare('UPDATE clients SET nome = ?, helpdesk_client_id = ?, ativo = ? WHERE id = ?')
            ->execute([trim($nome), $helpdeskId, (int) $ativo, $id]);
    }

    private function assertUnico(?int $helpdeskId, ?int $exceto): void
    {
        if ($helpdeskId === null) {
            return;
        }
        $stmt = $this->pdo->prepare('SELECT id FROM clients WHERE helpdesk_client_id = ? AND id <> ?');
        $stmt->execute([$helpdeskId, $exceto ?? 0]);
        if ($stmt->fetchColumn()) {
            throw new \InvalidArgumentException('Já existe um cliente com este código do helpdesk.');
        }
    }
}
