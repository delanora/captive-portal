<?php

declare(strict_types=1);

namespace App\Admin;

use PDO;

/**
 * Consulta de acessos de visitantes com filtros, usada pela listagem e pela exportação CSV.
 */
final class VisitorQuery
{
    public const POR_PAGINA = 50;

    /** @var array{cliente: ?int, site: ?int, de: ?string, ate: ?string, busca: string, status: string} */
    public readonly array $filtros;

    /** @param array<string, string> $input normalmente $_GET */
    public function __construct(private readonly PDO $pdo, array $input)
    {
        $data = static function (?string $v): ?string {
            return $v !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : null;
        };

        $this->filtros = [
            'cliente' => ctype_digit($input['cliente'] ?? '') ? (int) $input['cliente'] : null,
            'site'    => ctype_digit($input['site'] ?? '') ? (int) $input['site'] : null,
            'de'      => $data($input['de'] ?? null),
            'ate'     => $data($input['ate'] ?? null),
            'busca'   => mb_substr(trim((string) ($input['busca'] ?? '')), 0, 100),
            'status'  => in_array($input['status'] ?? '', ['liberado', 'falha'], true) ? $input['status'] : '',
        ];
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function where(): array
    {
        $w = [];
        $p = [];
        $f = $this->filtros;

        if ($f['cliente'] !== null) { $w[] = 's.client_id = ?'; $p[] = $f['cliente']; }
        if ($f['site'] !== null)    { $w[] = 'g.site_id = ?';   $p[] = $f['site']; }
        if ($f['de'] !== null)      { $w[] = 'g.created_at >= ?'; $p[] = $f['de'] . ' 00:00:00'; }
        if ($f['ate'] !== null)     { $w[] = 'g.created_at < ? + INTERVAL 1 DAY'; $p[] = $f['ate']; }
        if ($f['status'] === 'liberado') { $w[] = 'g.unifi_ok = 1'; }
        if ($f['status'] === 'falha')    { $w[] = 'g.unifi_ok = 0'; }
        if ($f['busca'] !== '') {
            // Busca no JSON dos dados (nome, CPF, telefone, e-mail) e no MAC; curingas do LIKE escapados
            $like = '%' . addcslashes($f['busca'], '%_\\') . '%';
            $w[] = '(g.dados LIKE ? OR g.mac LIKE ?)';
            $p[] = $like;
            $p[] = $like;
        }

        return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $p];
    }

    private const SELECT = 'SELECT g.id, g.created_at, g.mac, g.ap_mac, g.ssid, g.ip, g.dados, g.termos_versao,
                                   g.unifi_ok, g.unifi_erro, g.helpdesk_status,
                                   s.nome AS site_nome, s.unifi_site, c.nome AS cliente_nome
                              FROM guest_logins g
                              JOIN sites s ON s.id = g.site_id
                              LEFT JOIN clients c ON c.id = s.client_id ';

    /** @return array{itens: list<array<string, mixed>>, total: int} */
    public function page(int $pagina): array
    {
        [$where, $params] = $this->where();

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM guest_logins g JOIN sites s ON s.id = g.site_id {$where}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = max(0, ($pagina - 1) * self::POR_PAGINA);
        $stmt = $this->pdo->prepare(self::SELECT . "{$where} ORDER BY g.id DESC LIMIT " . self::POR_PAGINA . " OFFSET {$offset}");
        $stmt->execute($params);

        return ['itens' => array_map(self::decode(...), $stmt->fetchAll()), 'total' => $total];
    }

    /** Percorre todas as linhas do filtro sem carregar tudo em memória. */
    public function each(callable $fn): int
    {
        [$where, $params] = $this->where();
        $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $stmt = $this->pdo->prepare(self::SELECT . "{$where} ORDER BY g.id");
        $stmt->execute($params);

        $n = 0;
        while ($row = $stmt->fetch()) {
            $fn(self::decode($row));
            $n++;
        }
        $stmt->closeCursor();
        $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);

        return $n;
    }

    /** Filtros atuais como query string (para paginação e link de exportação). */
    public function queryString(): string
    {
        return http_build_query(array_filter($this->filtros, fn ($v) => $v !== null && $v !== ''));
    }

    /** @param array<string, mixed> $row */
    private static function decode(array $row): array
    {
        $d = json_decode((string) $row['dados'], true);
        $row['dados'] = is_array($d) ? $d : [];
        return $row;
    }

    /** Neutraliza injeção de fórmulas ao abrir o CSV em planilhas. */
    public static function csvCell(mixed $v): string
    {
        $v = (string) $v;
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $v : $v;
    }
}
