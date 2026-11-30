<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * Validação e normalização de dados. Cada método devolve o valor normalizado ou null se inválido.
 */
final class Validators
{
    /** MAC no formato aa:bb:cc:dd:ee:ff (aceita maiúsculas e separador '-'). */
    public static function mac(string $value): ?string
    {
        $v = strtolower(str_replace('-', ':', trim($value)));
        return preg_match('/^[0-9a-f]{2}(:[0-9a-f]{2}){5}$/', $v) === 1 ? $v : null;
    }

    /** CPF válido (dígitos verificadores), devolvido no formato 000.000.000-00. */
    public static function cpf(string $value): ?string
    {
        $d = preg_replace('/\D/', '', $value) ?? '';
        if (strlen($d) !== 11 || preg_match('/^(\d)\1{10}$/', $d) === 1) {
            return null;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $d[$i] * (($t + 1) - $i);
            }
            $check = ((10 * $sum) % 11) % 10;
            if ((int) $d[$t] !== $check) {
                return null;
            }
        }

        return sprintf('%s.%s.%s-%s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6, 3), substr($d, 9, 2));
    }

    /** Telefone brasileiro com DDD (10 ou 11 dígitos), devolvido como (00)00000-0000 ou (00)0000-0000. */
    public static function telefone(string $value): ?string
    {
        $d = preg_replace('/\D/', '', $value) ?? '';
        if (strlen($d) > 11 && str_starts_with($d, '55')) {
            $d = substr($d, 2);
        }
        if (!in_array(strlen($d), [10, 11], true) || $d[0] === '0' || preg_match('/^(\d)\1+$/', $d) === 1) {
            return null;
        }
        if (strlen($d) === 11 && $d[2] !== '9') {
            return null;
        }

        return strlen($d) === 11
            ? sprintf('(%s)%s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7))
            : sprintf('(%s)%s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6));
    }

    public static function email(string $value): ?string
    {
        $v = mb_strtolower(trim($value));
        if (mb_strlen($v) > 100 || filter_var($v, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }
        return $v;
    }

    /** Nome com ao menos duas letras, sem caracteres de controle, espaços normalizados. */
    public static function nome(string $value): ?string
    {
        $v = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        if ($v === '' || mb_strlen($v) > 100 || preg_match('/^[\p{L}][\p{L}\p{M}\' .-]*$/u', $v) !== 1) {
            return null;
        }
        return preg_match_all('/\p{L}/u', $v) >= 2 ? $v : null;
    }

    /** URL http(s) absoluta (para redirecionamento pós-login configurado pelo administrador). */
    public static function url(string $value): ?string
    {
        $v = trim($value);
        if ($v === '' || mb_strlen($v) > 500 || filter_var($v, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $scheme = strtolower((string) parse_url($v, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $v : null;
    }
}
