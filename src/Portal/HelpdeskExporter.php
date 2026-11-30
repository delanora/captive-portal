<?php

declare(strict_types=1);

namespace App\Portal;

use PDO;

/**
 * Grava o visitante na tabela do helpdesk (embracloudhd.captive) sem alterar sua estrutura.
 * Regra: uma linha por pessoa por cliente (id_cliente). A pessoa é identificada pelo CPF;
 * sem CPF no formulário, pelo telefone; sem telefone, pelo e-mail.
 */
final class HelpdeskExporter
{
    public const ENVIADO = 'enviado';
    public const DUPLICADO = 'duplicado';

    public function __construct(private readonly PDO $pdo, private readonly string $table)
    {
    }

    /**
     * @param array<string, string> $dados
     * @return self::ENVIADO|self::DUPLICADO
     */
    public function export(int $idCliente, string $mac, array $dados, \DateTimeInterface $quando): string
    {
        $chave = null;
        foreach (['cpf', 'telefone', 'email'] as $campo) {
            if (!empty($dados[$campo])) {
                $chave = $campo;
                break;
            }
        }

        if ($chave !== null) {
            // $chave vem de lista fixa acima, nunca da entrada do usuário
            $stmt = $this->pdo->prepare("SELECT 1 FROM {$this->table} WHERE id_cliente = ? AND {$chave} = ? LIMIT 1");
            $stmt->execute([$idCliente, $dados[$chave]]);
            if ($stmt->fetchColumn()) {
                return self::DUPLICADO;
            }
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->table} (nome, cpf, telefone, email, dia, mac, id_cliente) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $dados['nome'] ?? null,
            $dados['cpf'] ?? null,
            $dados['telefone'] ?? null,
            $dados['email'] ?? null,
            $quando->format('Y-m-d H:i:s'),
            $mac,
            $idCliente,
        ]);

        return self::ENVIADO;
    }
}
