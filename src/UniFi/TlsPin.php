<?php

declare(strict_types=1);

namespace App\UniFi;

/**
 * Obtém o pin (sha256 da chave pública) do certificado apresentado por uma controladora.
 * O administrador confere o certificado exibido antes de salvar o pin.
 */
final class TlsPin
{
    /** @return array{pin: string, cn: string, emissor: string, valido_ate: string} */
    public static function fetch(string $url): array
    {
        if (!preg_match('#^https://([A-Za-z0-9.\-]+)(?::(\d{1,5}))?/?$#', $url, $m)) {
            throw new \InvalidArgumentException('URL deve ser https://host[:porta]');
        }
        $host = $m[1];
        $port = (int) ($m[2] ?? 443);

        $ctx = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer'       => false, // só leitura do certificado; a confiança vem da conferência pelo administrador
            'verify_peer_name'  => false,
            'SNI_enabled'       => true,
        ]]);

        $s = @stream_socket_client("ssl://{$host}:{$port}", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
        if ($s === false) {
            throw new UniFiException("Não foi possível conectar em {$host}:{$port}: {$errstr}");
        }

        $cert = stream_context_get_params($s)['options']['ssl']['peer_certificate'] ?? null;
        fclose($s);
        if ($cert === null) {
            throw new UniFiException('A controladora não apresentou certificado');
        }

        $pem = openssl_pkey_get_details(openssl_pkey_get_public($cert))['key'];
        $der = base64_decode(preg_replace('/-----[^-]+-----|\s/', '', $pem));
        $info = openssl_x509_parse($cert);

        return [
            'pin'        => 'sha256//' . base64_encode(hash('sha256', $der, true)),
            'cn'         => (string) ($info['subject']['CN'] ?? '?'),
            'emissor'    => (string) ($info['issuer']['CN'] ?? '?'),
            'valido_ate' => date('d/m/Y', (int) $info['validTo_time_t']),
        ];
    }
}
