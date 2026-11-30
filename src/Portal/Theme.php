<?php

declare(strict_types=1);

namespace App\Portal;

/**
 * Cor de ação do portal de cada site. Só é aceita se o texto branco sobre ela tiver contraste
 * de pelo menos 4,5:1 (WCAG AA), para o botão continuar legível.
 */
final class Theme
{
    public const PADRAO = '#2C5A8C';
    public const CONTRASTE_MIN = 4.5;

    /** Normaliza para #RRGGBB maiúsculo ou devolve null se inválida. */
    public static function cor(string $v): ?string
    {
        $v = strtoupper(trim($v));
        if (preg_match('/^#?([0-9A-F]{3})$/', $v, $m)) {
            $v = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
        }
        if (preg_match('/^#?([0-9A-F]{6})$/', $v, $m)) {
            return '#' . $m[1];
        }
        return null;
    }

    public static function contrasteComBranco(string $hex): float
    {
        return (1.0 + 0.05) / (self::luminancia($hex) + 0.05);
    }

    /** Escurece a cor (0..1) para os estados hover e pressionado. */
    public static function escurecer(string $hex, float $fator): string
    {
        [$r, $g, $b] = self::rgb($hex);
        $f = max(0.0, 1.0 - $fator);
        return sprintf('#%02X%02X%02X', (int) round($r * $f), (int) round($g * $f), (int) round($b * $f));
    }

    /** CSS do tema do site (servido como arquivo, por causa da CSP sem estilo inline). */
    public static function css(string $hex): string
    {
        $hex = self::cor($hex) ?? self::PADRAO;
        return sprintf(
            ":root{--primaria:%s;--primaria-hover:%s;--primaria-pressionada:%s}\n",
            $hex,
            self::escurecer($hex, .18),
            self::escurecer($hex, .32),
        );
    }

    private static function luminancia(string $hex): float
    {
        $canal = static function (int $c): float {
            $c /= 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        [$r, $g, $b] = self::rgb($hex);
        return 0.2126 * $canal($r) + 0.7152 * $canal($g) + 0.0722 * $canal($b);
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim(self::cor($hex) ?? self::PADRAO, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
