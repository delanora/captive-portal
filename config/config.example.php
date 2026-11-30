<?php

// Modelo da configuração. A configuração real fica em /etc/captive-portal/config.php
// (root:captive, permissão 640) e NUNCA é versionada.

return [
    'app' => [
        'env'      => 'production',           // production | development
        'timezone' => 'America/Sao_Paulo',
        // Chave de 32 bytes em base64 para criptografia (libsodium).
        // Gerar: php -r 'echo base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)), PHP_EOL;'
        // Perder esta chave = perder as senhas de controladora gravadas no banco.
        'key'      => '',
    ],

    'portal' => [
        // IP configurado como "portal externo" nas controladoras (usado no diagnóstico dos sites)
        'ip' => '172.16.31.172',
    ],

    'admin' => [
        // Redes que podem acessar /admin (o nginx também restringe)
        'allowed_networks' => ['172.16.31.0/24', '127.0.0.1/32'],
    ],

    'database' => [
        'host'     => '',
        'port'     => 3306,
        'name'     => '',
        'user'     => '',
        'password' => '',
    ],
];
