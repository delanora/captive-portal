<?php

declare(strict_types=1);

namespace App\UniFi;

use App\Security\Crypto;

/**
 * Cliente mínimo da UniFi Network em UniFi OS (rotas /api/auth e /proxy/network).
 *
 * - TLS: com tls_pin, o certificado é aceito somente se a chave pública bater com o pin
 *   (a controladora usa certificado autoassinado). Sem pin, exige certificado válido de CA.
 * - Sessão: o cookie e o token CSRF ficam em cache cifrado em disco e são reaproveitados
 *   entre requisições; novo login só quando a sessão expira (401). Evita o limite de logins da UniFi OS.
 */
final class Client
{
    private const CONNECT_TIMEOUT = 5;
    private const TIMEOUT = 10;

    private ?string $cookie = null;
    private ?string $csrf = null;

    public function __construct(
        private readonly int $controllerId,
        private readonly string $baseUrl,
        private readonly string $username,
        private readonly string $password,
        private readonly ?string $tlsPin,
        private readonly Crypto $crypto,
        private readonly string $cacheDir,
    ) {
    }

    /**
     * Libera um visitante no site.
     *
     * @param array{up_kbps?: ?int, down_kbps?: ?int, mbytes?: ?int} $limits
     */
    public function authorizeGuest(string $site, string $mac, int $minutes, ?string $apMac = null, array $limits = []): void
    {
        $payload = ['cmd' => 'authorize-guest', 'mac' => $mac, 'minutes' => $minutes];
        if ($apMac !== null) {
            $payload['ap_mac'] = $apMac;
        }
        foreach (['up' => 'up_kbps', 'down' => 'down_kbps', 'bytes' => 'mbytes'] as $apiKey => $limitKey) {
            if (!empty($limits[$limitKey])) {
                $payload[$apiKey] = (int) $limits[$limitKey];
            }
        }

        $this->network('POST', '/api/s/' . rawurlencode($site) . '/cmd/stamgr', $payload);
    }

    /** @return list<array{name: string, desc: string}> sites visíveis para o usuário */
    public function listSites(): array
    {
        $data = $this->network('GET', '/api/self/sites');

        return array_map(
            fn (array $s) => ['name' => (string) ($s['name'] ?? ''), 'desc' => (string) ($s['desc'] ?? '')],
            $data,
        );
    }

    /**
     * Configuração do portal de visitantes do site (somente leitura).
     *
     * @return array{portal_ativo: bool, portal_externo: bool, ip_portal: string, redirect_https: bool}|null
     */
    public function guestAccess(string $site): ?array
    {
        foreach ($this->network('GET', '/api/s/' . rawurlencode($site) . '/get/setting') as $s) {
            if (($s['key'] ?? null) === 'guest_access') {
                return [
                    'portal_ativo'   => (bool) ($s['portal_enabled'] ?? false),
                    'portal_externo' => ($s['auth'] ?? '') === 'custom',
                    'ip_portal'      => (string) ($s['custom_ip'] ?? ''),
                    'redirect_https' => (bool) ($s['redirect_https'] ?? false),
                ];
            }
        }
        return null;
    }

    /**
     * Requisição à aplicação Network com nova tentativa única após relogin.
     *
     * @param array<string, mixed>|null $body
     * @return list<array<string, mixed>>
     */
    private function network(string $method, string $path, ?array $body = null): array
    {
        $this->loadSession();

        for ($attempt = 0; $attempt < 2; $attempt++) {
            if ($this->cookie === null) {
                $this->login();
            }

            $csrfBefore = $this->csrf;
            [$status, , $json] = $this->request($method, '/proxy/network' . $path, $body);

            if (($status === 401 || $status === 403) && $attempt === 0) {
                // Sessão expirada ou inválida: descarta e faz novo login uma única vez
                $this->cookie = null;
                $this->csrf = null;
                continue;
            }

            $rc = $json['meta']['rc'] ?? null;
            if ($status !== 200 || $rc !== 'ok') {
                $msg = (string) ($json['meta']['msg'] ?? "HTTP {$status}");
                throw new UniFiException("Controladora recusou {$method} {$path}: {$msg}");
            }

            if ($this->csrf !== $csrfBefore) {
                $this->saveSession();
            }

            return is_array($json['data'] ?? null) ? array_values($json['data']) : [];
        }

        throw new UniFiException('Sessão na controladora não pôde ser restabelecida');
    }

    private function login(): void
    {
        [$status, $headers] = $this->request('POST', '/api/auth/login', [
            'username' => $this->username,
            'password' => $this->password,
            'remember' => true,
        ], authenticated: false);

        if ($status === 429) {
            throw new UniFiException('Controladora limitou as tentativas de login (HTTP 429)');
        }
        if ($status !== 200) {
            throw new UniFiException("Login na controladora falhou (HTTP {$status})");
        }

        $cookie = null;
        foreach ($headers['set-cookie'] ?? [] as $line) {
            if (preg_match('/^(TOKEN=[^;]+)/', $line, $m)) {
                $cookie = $m[1];
            }
        }
        if ($cookie === null) {
            throw new UniFiException('Login na controladora não retornou o cookie de sessão');
        }

        $this->cookie = $cookie;
        $this->csrf = $headers['x-csrf-token'][0] ?? $headers['x-updated-csrf-token'][0] ?? null;
        $this->saveSession();
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array{int, array<string, list<string>>, array<string, mixed>|null}
     */
    private function request(string $method, string $path, ?array $body, bool $authenticated = true): array
    {
        $ch = curl_init(rtrim($this->baseUrl, '/') . $path);
        $headers = ['Accept: application/json'];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        if ($authenticated && $this->csrf !== null) {
            $headers[] = 'X-CSRF-Token: ' . $this->csrf;
        }

        $responseHeaders = [];
        $opts = [
            CURLOPT_CUSTOMREQUEST   => $method,
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_HTTPHEADER      => $headers,
            CURLOPT_CONNECTTIMEOUT  => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT         => self::TIMEOUT,
            CURLOPT_FOLLOWLOCATION  => false,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION  => static function ($ch, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))][] = trim($parts[1]);
                }
                return strlen($line);
            },
        ];

        if ($this->tlsPin) {
            // Certificado autoassinado: a confiança vem do pin da chave pública (verificado pelo curl
            // independentemente de VERIFYPEER). Sem o pin correto a conexão é abortada.
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = 0;
            $opts[CURLOPT_PINNEDPUBLICKEY] = $this->tlsPin;
        } else {
            $opts[CURLOPT_SSL_VERIFYPEER] = true;
            $opts[CURLOPT_SSL_VERIFYHOST] = 2;
        }

        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
        }
        if ($authenticated && $this->cookie !== null) {
            $opts[CURLOPT_COOKIE] = $this->cookie;
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);

        if ($raw === false) {
            $err = curl_error($ch);
            throw new UniFiException("Falha de conexão com a controladora: {$err}");
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        // A controladora pode renovar o token CSRF a cada resposta
        if (isset($responseHeaders['x-updated-csrf-token'][0])) {
            $this->csrf = $responseHeaders['x-updated-csrf-token'][0];
        }

        $json = json_decode((string) $raw, true);

        return [$status, $responseHeaders, is_array($json) ? $json : null];
    }

    private function cacheFile(): string
    {
        return rtrim($this->cacheDir, '/') . "/unifi-session-{$this->controllerId}.bin";
    }

    private function loadSession(): void
    {
        if ($this->cookie !== null || !is_file($this->cacheFile())) {
            return;
        }
        try {
            $data = json_decode($this->crypto->decrypt((string) file_get_contents($this->cacheFile())), true);
            if (is_array($data) && ($data['base'] ?? null) === $this->baseUrl && ($data['user'] ?? null) === $this->username) {
                $this->cookie = $data['cookie'] ?? null;
                $this->csrf = $data['csrf'] ?? null;
            }
        } catch (\Throwable) {
            // Cache corrompido ou de outra chave: ignora e faz novo login
        }
    }

    private function saveSession(): void
    {
        $tmp = $this->cacheFile() . '.' . bin2hex(random_bytes(4));
        $payload = $this->crypto->encrypt(json_encode([
            'base' => $this->baseUrl, 'user' => $this->username, 'cookie' => $this->cookie, 'csrf' => $this->csrf,
        ], JSON_THROW_ON_ERROR));

        if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
            @chmod($tmp, 0600);
            @rename($tmp, $this->cacheFile());
        }
    }
}
