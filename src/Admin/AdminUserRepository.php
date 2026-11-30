<?php

declare(strict_types=1);

namespace App\Admin;

use PDO;

final class AdminUserRepository
{
    public const MAX_FALHAS = 5;
    public const BLOQUEIO_MINUTOS = 15;
    public const SENHA_MIN = 12;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM admin_users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM admin_users WHERE email = ?');
        $stmt->execute([mb_strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT id, nome, email, role, ativo, trocar_senha, bloqueado_ate, ultimo_login_em, created_at
               FROM admin_users ORDER BY nome'
        )->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    }

    public function create(string $nome, string $email, string $senha, bool $trocarSenha): int
    {
        $email = mb_strtolower(trim($email));
        self::assertSenha($senha, $email);

        $stmt = $this->pdo->prepare(
            'INSERT INTO admin_users (nome, email, senha_hash, role, trocar_senha) VALUES (?, ?, ?, \'super_admin\', ?)'
        );
        $stmt->execute([trim($nome), $email, self::hash($senha), (int) $trocarSenha]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $nome, bool $ativo): void
    {
        $this->pdo->prepare('UPDATE admin_users SET nome = ?, ativo = ? WHERE id = ?')->execute([trim($nome), (int) $ativo, $id]);
    }

    public function setSenha(int $id, string $senha, bool $trocarSenha): void
    {
        $u = $this->find($id) ?? throw new \RuntimeException('Administrador não encontrado');
        self::assertSenha($senha, (string) $u['email']);

        $this->pdo->prepare(
            'UPDATE admin_users SET senha_hash = ?, trocar_senha = ?, falhas_login = 0, bloqueado_ate = NULL WHERE id = ?'
        )->execute([self::hash($senha), (int) $trocarSenha, $id]);
    }

    public function registrarFalha(int $id): void
    {
        // Ao atingir o limite, bloqueia por alguns minutos e zera o contador
        $this->pdo->prepare(
            'UPDATE admin_users
                SET bloqueado_ate = IF(falhas_login + 1 >= ?, NOW() + INTERVAL ? MINUTE, bloqueado_ate),
                    falhas_login  = IF(falhas_login + 1 >= ?, 0, falhas_login + 1)
              WHERE id = ?'
        )->execute([self::MAX_FALHAS, self::BLOQUEIO_MINUTOS, self::MAX_FALHAS, $id]);
    }

    public function registrarLogin(int $id, ?string $novoHash): void
    {
        $sql = 'UPDATE admin_users SET falhas_login = 0, bloqueado_ate = NULL, ultimo_login_em = NOW()'
            . ($novoHash !== null ? ', senha_hash = ?' : '') . ' WHERE id = ?';
        $this->pdo->prepare($sql)->execute($novoHash !== null ? [$novoHash, $id] : [$id]);
    }

    public function desbloquear(int $id): void
    {
        $this->pdo->prepare('UPDATE admin_users SET falhas_login = 0, bloqueado_ate = NULL WHERE id = ?')->execute([$id]);
    }

    public static function bloqueado(array $u): bool
    {
        return !empty($u['bloqueado_ate']) && strtotime((string) $u['bloqueado_ate']) > time();
    }

    public static function hash(string $senha): string
    {
        return password_hash($senha, PASSWORD_ARGON2ID);
    }

    /** Senha forte o bastante para um painel com dados pessoais. */
    public static function assertSenha(string $senha, string $email): void
    {
        if (mb_strlen($senha) < self::SENHA_MIN) {
            throw new \InvalidArgumentException('A senha deve ter pelo menos ' . self::SENHA_MIN . ' caracteres.');
        }
        if (mb_strlen($senha) > 200) {
            throw new \InvalidArgumentException('Senha longa demais.');
        }
        $local = mb_strtolower((string) strstr($email, '@', true));
        if ($local !== '' && str_contains(mb_strtolower($senha), $local)) {
            throw new \InvalidArgumentException('A senha não pode conter o e-mail.');
        }
        if (count(array_unique(mb_str_split($senha))) < 5) {
            throw new \InvalidArgumentException('A senha é repetitiva demais.');
        }
    }
}
