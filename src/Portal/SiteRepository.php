<?php

declare(strict_types=1);

namespace App\Portal;

use PDO;

final class SiteRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Site ativo pelo ID da UniFi. Site de cliente inativo também é tratado como inativo.
     * Inclui helpdesk_client_id do cliente (NULL = não exporta).
     *
     * @return array<string, mixed>|null
     */
    public function findActive(string $unifiSite): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.*, c.helpdesk_client_id, c.nome AS cliente_nome
               FROM sites s LEFT JOIN clients c ON c.id = s.client_id
              WHERE s.unifi_site = ? AND s.ativo = 1 AND (c.id IS NULL OR c.ativo = 1)'
        );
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
            'SELECT s.id, s.controller_id, s.client_id, s.unifi_site, s.nome, s.ativo, s.duracao_minutos,
                    c.nome AS cliente_nome, c.helpdesk_client_id, ct.nome AS controladora_nome,
                    (SELECT MAX(g.created_at) FROM guest_logins g WHERE g.site_id = s.id) AS ultimo_acesso
               FROM sites s
               LEFT JOIN clients c ON c.id = s.client_id
               JOIN controllers ct ON ct.id = s.controller_id
              ORDER BY s.nome'
        )->fetchAll();
    }

    /** @return list<array{id: int, nome: string}> para filtros */
    public function options(): array
    {
        return $this->pdo->query('SELECT id, nome FROM sites ORDER BY nome')->fetchAll();
    }

    /**
     * @param array{controller_id: int, client_id?: ?int, unifi_site: string, nome: string,
     *              duracao_minutos?: int, redirect_url?: ?string, titulo?: string, texto_boas_vindas?: ?string,
     *              form_fields?: list<array{campo: string, obrigatorio: bool}>, termos_texto: string} $d
     */
    public function create(array $d): int
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $d['unifi_site'])) {
            throw new \InvalidArgumentException('ID do site UniFi inválido');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO sites (controller_id, client_id, unifi_site, nome, duracao_minutos, redirect_url,
                                titulo, texto_boas_vindas, form_fields, termos_texto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $d['controller_id'],
            $d['client_id'] ?? null,
            $d['unifi_site'],
            $d['nome'],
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
