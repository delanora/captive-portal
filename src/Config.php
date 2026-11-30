<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Configuração carregada de um arquivo PHP fora do repositório e do webroot.
 */
final class Config
{
    /** @param array<string, mixed> $values */
    private function __construct(private readonly array $values)
    {
    }

    public static function load(string $path): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Arquivo de configuração não encontrado ou sem permissão de leitura: {$path}");
        }

        $values = require $path;
        if (!is_array($values)) {
            throw new RuntimeException("Arquivo de configuração inválido: {$path}");
        }

        return new self($values);
    }

    /** Lê um valor por caminho com ponto, ex.: get('database.host'). */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->values;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }

    /** Chave de criptografia (32 bytes) para libsodium. */
    public function appKey(): string
    {
        $key = base64_decode((string) $this->get('app.key', ''), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('app.key ausente ou inválida na configuração');
        }

        return $key;
    }
}
