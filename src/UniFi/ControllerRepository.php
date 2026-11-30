<?php

declare(strict_types=1);

namespace App\UniFi;

use App\Security\Crypto;
use PDO;

final class ControllerRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly Crypto $crypto,
        private readonly string $cacheDir,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM controllers WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> sem a senha */
    public function all(): array
    {
        return $this->pdo->query('SELECT id, nome, url, username, tls_pin, created_at FROM controllers ORDER BY id')->fetchAll();
    }

    public function create(string $nome, string $url, string $username, string $password, ?string $tlsPin): int
    {
        self::assertUrl($url);
        self::assertPin($tlsPin);

        $stmt = $this->pdo->prepare(
            'INSERT INTO controllers (nome, url, username, password_enc, tls_pin) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nome, rtrim($url, '/'), $username, $this->crypto->encrypt($password), $tlsPin ?: null]);

        return (int) $this->pdo->lastInsertId();
    }

    /** Senha vazia mantém a atual. */
    public function update(int $id, string $nome, string $url, string $username, string $password, ?string $tlsPin): void
    {
        self::assertUrl($url);
        self::assertPin($tlsPin);

        $sql = 'UPDATE controllers SET nome = ?, url = ?, username = ?, tls_pin = ?';
        $params = [$nome, rtrim($url, '/'), $username, $tlsPin ?: null];
        if ($password !== '') {
            $sql .= ', password_enc = ?';
            $params[] = $this->crypto->encrypt($password);
        }
        $params[] = $id;
        $this->pdo->prepare($sql . ' WHERE id = ?')->execute($params);

        // Credenciais podem ter mudado: descarta a sessão em cache
        @unlink(rtrim($this->cacheDir, '/') . "/unifi-session-{$id}.bin");
    }

    public function client(int $id): Client
    {
        $c = $this->find($id) ?? throw new UniFiException("Controladora {$id} não cadastrada");

        return new Client(
            (int) $c['id'],
            (string) $c['url'],
            (string) $c['username'],
            $this->crypto->decrypt((string) $c['password_enc']),
            $c['tls_pin'] ?: null,
            $this->crypto,
            $this->cacheDir,
        );
    }

    private static function assertUrl(string $url): void
    {
        if (!preg_match('#^https://[A-Za-z0-9.\-]+(:\d{1,5})?/?$#', $url)) {
            throw new \InvalidArgumentException('URL da controladora deve ser https://host[:porta]');
        }
    }

    private static function assertPin(?string $pin): void
    {
        if ($pin !== null && $pin !== '' && !preg_match('#^sha256//[A-Za-z0-9+/]{43}=$#', $pin)) {
            throw new \InvalidArgumentException('Pin TLS deve estar no formato sha256//<base64>');
        }
    }
}
