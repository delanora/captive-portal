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

    'database' => [
        'host'     => '',
        'port'     => 3306,
        'name'     => '',
        'user'     => '',
        'password' => '',
    ],
];
