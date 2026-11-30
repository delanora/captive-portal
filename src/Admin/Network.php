<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Verificação de IP contra lista de redes (CIDR), IPv4 e IPv6.
 */
final class Network
{
    /** @param list<string> $cidrs */
    public static function allowed(string $ip, array $cidrs): bool
    {
        foreach ($cidrs as $cidr) {
            if (self::inCidr($ip, $cidr)) {
                return true;
            }
        }
        return false;
    }

    public static function inCidr(string $ip, string $cidr): bool
    {
        [$net, $bits] = array_pad(explode('/', $cidr, 2), 2, null);
        $ipBin = @inet_pton($ip);
        $netBin = @inet_pton((string) $net);
        if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
            return false;
        }

        $max = strlen($ipBin) * 8;
        $bits = $bits === null ? $max : (int) $bits;
        if ($bits < 0 || $bits > $max) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        $rest = $bits % 8;
        if (strncmp($ipBin, $netBin, $bytes) !== 0) {
            return false;
        }
        if ($rest === 0) {
            return true;
        }

        $mask = chr((0xFF << (8 - $rest)) & 0xFF);
        return ($ipBin[$bytes] & $mask) === ($netBin[$bytes] & $mask);
    }
}
