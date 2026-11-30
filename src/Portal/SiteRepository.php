<?php

declare(strict_types=1);

namespace App\Portal;

use PDO;

final class SiteRepository
{
    public const DURACAO_MAX = 43200; // 30 dias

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
        return $this->fetchOne(
            'SELECT s.*, c.helpdesk_client_id, c.nome AS cliente_nome
               FROM sites s LEFT JOIN clients c ON c.id = s.client_id
              WHERE s.unifi_site = ? AND s.ativo = 1 AND (c.id IS NULL OR c.ativo = 1)',
            [$unifiSite],
        );
    }

    /** Site pelo ID da UniFi, ativo ou não (para tema e logo, inclusive na prévia). */
    public function findByUnifiSite(string $unifiSite): ?array
    {
        return $this->fetchOne('SELECT s.*, NULL AS helpdesk_client_id FROM sites s WHERE s.unifi_site = ?', [$unifiSite]);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT s.*, c.helpdesk_client_id, c.nome AS cliente_nome, ct.nome AS controladora_nome
               FROM sites s
               LEFT JOIN clients c ON c.id = s.client_id
               JOIN controllers ct ON ct.id = s.controller_id
              WHERE s.id = ?',
            [$id],
        );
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

    /** @return list<string> IDs UniFi já cadastrados */
    public function registeredUnifiSites(): array
    {
        return $this->pdo->query('SELECT unifi_site FROM sites')->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @param array{controller_id: int, client_id?: ?int, unifi_site: string, nome: string, ativo?: bool,
     *              duracao_minutos?: int, limite_down_kbps?: ?int, limite_up_kbps?: ?int, limite_mb?: ?int,
     *              redirect_url?: ?string, titulo?: string, texto_boas_vindas?: ?string, cor_primaria?: ?string,
     *              form_fields?: list<array{campo: string, obrigatorio: bool}>, termos_texto: string} $d
     */
    public function create(array $d): int
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $d['unifi_site'])) {
            throw new \InvalidArgumentException('ID do site UniFi inválido');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO sites (controller_id, client_id, unifi_site, nome, ativo, duracao_minutos, limite_down_kbps,
                                limite_up_kbps, limite_mb, redirect_url, titulo, texto_boas_vindas, cor_primaria,
                                form_fields, termos_texto, termos_atualizados_em)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $d['controller_id'],
            $d['client_id'] ?? null,
            $d['unifi_site'],
            $d['nome'],
            (int) ($d['ativo'] ?? true),
            $d['duracao_minutos'] ?? 360,
            $d['limite_down_kbps'] ?? null,
            $d['limite_up_kbps'] ?? null,
            $d['limite_mb'] ?? null,
            $d['redirect_url'] ?? null,
            $d['titulo'] ?? $d['nome'],
            $d['texto_boas_vindas'] ?? null,
            $d['cor_primaria'] ?? null,
            json_encode($d['form_fields'] ?? FieldCatalog::DEFAULT, JSON_THROW_ON_ERROR),
            $d['termos_texto'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Atualiza a configuração. Se o texto dos termos mudar, a versão sobe (o aceite de cada visitante
     * fica registrado com a versão vigente).
     *
     * @param array<string, mixed> $d mesmas chaves de create(), exceto controller_id/unifi_site/ativo
     * @return bool true se os termos ganharam nova versão
     */
    public function update(int $id, array $d): bool
    {
        $atual = $this->find($id) ?? throw new \RuntimeException('Site não encontrado');
        $novaVersao = self::normalizarTermos((string) $atual['termos_texto']) !== self::normalizarTermos((string) $d['termos_texto']);

        $this->pdo->prepare(
            'UPDATE sites SET client_id = ?, nome = ?, duracao_minutos = ?, limite_down_kbps = ?, limite_up_kbps = ?,
                    limite_mb = ?, redirect_url = ?, titulo = ?, texto_boas_vindas = ?, cor_primaria = ?, form_fields = ?,
                    termos_texto = ?,
                    termos_versao = termos_versao + ?,
                    termos_atualizados_em = IF(? = 1, NOW(), termos_atualizados_em)
              WHERE id = ?'
        )->execute([
            $d['client_id'] ?? null,
            $d['nome'],
            $d['duracao_minutos'],
            $d['limite_down_kbps'] ?? null,
            $d['limite_up_kbps'] ?? null,
            $d['limite_mb'] ?? null,
            $d['redirect_url'] ?? null,
            $d['titulo'],
            $d['texto_boas_vindas'] ?? null,
            $d['cor_primaria'] ?? null,
            json_encode($d['form_fields'], JSON_THROW_ON_ERROR),
            $d['termos_texto'],
            (int) $novaVersao,
            (int) $novaVersao,
            $id,
        ]);

        return $novaVersao;
    }

    public function setAtivo(int $id, bool $ativo): void
    {
        $this->pdo->prepare('UPDATE sites SET ativo = ? WHERE id = ?')->execute([(int) $ativo, $id]);
    }

    public function setLogo(int $id, ?string $arquivo): void
    {
        $this->pdo->prepare('UPDATE sites SET logo_arquivo = ? WHERE id = ?')->execute([$arquivo, $id]);
    }

    private static function normalizarTermos(string $t): string
    {
        return trim(preg_replace("/\r\n?/", "\n", $t) ?? '');
    }

    /** @param list<mixed> $params */
    private function fetchOne(string $sql, array $params): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $site = $stmt->fetch();
        if (!$site) {
            return null;
        }
        $site['campos'] = FieldCatalog::parseSiteConfig((string) $site['form_fields']);
        return $site;
    }
}
