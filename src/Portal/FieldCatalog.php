<?php

declare(strict_types=1);

namespace App\Portal;

use App\Validation\Validators;

/**
 * Campos que um site pode pedir ao visitante. O site escolhe quais usar e se são obrigatórios
 * (coluna sites.form_fields); o catálogo define rótulo, tipo de input e validação.
 * Novos campos entram aqui, nunca vindos do banco, para manter a validação sob controle do código.
 */
final class FieldCatalog
{
    /** @var array<string, array{label: string, type: string, inputmode: string, autocomplete: string, placeholder: string, mask: string, erro: string}> */
    private const FIELDS = [
        'nome' => [
            'label' => 'Nome completo', 'type' => 'text', 'inputmode' => 'text', 'autocomplete' => 'name',
            'placeholder' => 'Seu nome completo', 'mask' => '', 'erro' => 'Informe seu nome completo.',
        ],
        'cpf' => [
            'label' => 'CPF', 'type' => 'text', 'inputmode' => 'numeric', 'autocomplete' => 'off',
            'placeholder' => '000.000.000-00', 'mask' => 'cpf', 'erro' => 'CPF inválido. Confira os números.',
        ],
        'telefone' => [
            'label' => 'Telefone', 'type' => 'tel', 'inputmode' => 'tel', 'autocomplete' => 'tel',
            'placeholder' => '(00) 00000-0000', 'mask' => 'telefone', 'erro' => 'Telefone inválido. Informe com DDD.',
        ],
        'email' => [
            'label' => 'E-mail', 'type' => 'email', 'inputmode' => 'email', 'autocomplete' => 'email',
            'placeholder' => 'voce@exemplo.com', 'mask' => '', 'erro' => 'E-mail inválido.',
        ],
    ];

    /** Configuração padrão (paridade com o portal antigo). */
    public const DEFAULT = [
        ['campo' => 'nome', 'obrigatorio' => true],
        ['campo' => 'cpf', 'obrigatorio' => true],
        ['campo' => 'telefone', 'obrigatorio' => true],
        ['campo' => 'email', 'obrigatorio' => true],
    ];

    /** @return list<string> */
    public static function available(): array
    {
        return array_keys(self::FIELDS);
    }

    /** @return array{label: string, type: string, inputmode: string, autocomplete: string, placeholder: string, mask: string, erro: string} */
    public static function definition(string $field): array
    {
        return self::FIELDS[$field] ?? throw new \InvalidArgumentException("Campo desconhecido: {$field}");
    }

    public static function validate(string $field, string $value): ?string
    {
        return match ($field) {
            'nome'     => Validators::nome($value),
            'cpf'      => Validators::cpf($value),
            'telefone' => Validators::telefone($value),
            'email'    => Validators::email($value),
            default    => throw new \InvalidArgumentException("Campo desconhecido: {$field}"),
        };
    }

    /**
     * Lê e saneia a configuração JSON de um site: ignora campos desconhecidos e repetidos.
     *
     * @return list<array{campo: string, obrigatorio: bool}>
     */
    public static function parseSiteConfig(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return self::DEFAULT;
        }

        $out = [];
        foreach ($data as $item) {
            $field = is_array($item) ? ($item['campo'] ?? null) : null;
            if (!is_string($field) || !isset(self::FIELDS[$field]) || isset($out[$field])) {
                continue;
            }
            $out[$field] = ['campo' => $field, 'obrigatorio' => (bool) ($item['obrigatorio'] ?? true)];
        }

        return $out === [] ? self::DEFAULT : array_values($out);
    }
}
