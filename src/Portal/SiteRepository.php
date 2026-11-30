<?php

declare(strict_types=1);

namespace App\Portal;

use PDO;

final class SiteRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null site ativo pelo ID da UniFi */
    public function findActive(string $unifiSite): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sites WHERE unifi_site = ? AND ativo = 1');
        $stmt->execute([$unifiSite]);
        $site = $stmt->fetch();

        if (!$site) {
            return null;
        }

        $site['campos'] = FieldCatalog::parseSiteConfig((string) $site['form_fields']);
        return $site;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT id, controller_id, unifi_site, nome, ativo, helpdesk_client_id, duracao_minutos FROM sites ORDER BY nome'
        )->fetchAll();
    }

    /**
     * @param array{controller_id: int, unifi_site: string, nome: string, helpdesk_client_id?: ?int,
     *              duracao_minutos?: int, redirect_url?: ?string, titulo?: string, texto_boas_vindas?: ?string,
     *              form_fields?: list<array{campo: string, obrigatorio: bool}>, termos_texto: string} $d
     */
    public function create(array $d): int
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $d['unifi_site'])) {
            throw new \InvalidArgumentException('ID do site UniFi inválido');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO sites (controller_id, unifi_site, nome, helpdesk_client_id, duracao_minutos, redirect_url,
                                titulo, texto_boas_vindas, form_fields, termos_texto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $d['controller_id'],
            $d['unifi_site'],
            $d['nome'],
            $d['helpdesk_client_id'] ?? null,
            $d['duracao_minutos'] ?? 360,
            $d['redirect_url'] ?? null,
            $d['titulo'] ?? $d['nome'],
            $d['texto_boas_vindas'] ?? null,
            json_encode($d['form_fields'] ?? FieldCatalog::DEFAULT, JSON_THROW_ON_ERROR),
            $d['termos_texto'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
