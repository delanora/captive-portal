-- Estrutura inicial do banco local (captive_portal, MariaDB no captive-new)

CREATE TABLE controllers (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(100) NOT NULL,
    url             VARCHAR(255) NOT NULL COMMENT 'ex.: https://45.4.112.19:11443',
    username        VARCHAR(100) NOT NULL,
    password_enc    TEXT         NOT NULL COMMENT 'cifrada com app.key (libsodium)',
    tls_pin         VARCHAR(100) NULL     COMMENT 'sha256//<base64> da chave pública; vazio = exige certificado válido',
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sites (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    controller_id       INT UNSIGNED NOT NULL,
    unifi_site          VARCHAR(64)  NOT NULL COMMENT 'ID do site na controladora (usado na URL /guest/s/<id>/)',
    nome                VARCHAR(150) NOT NULL,
    ativo               TINYINT(1)   NOT NULL DEFAULT 1,
    helpdesk_client_id  INT          NULL     COMMENT 'id_cliente no helpdesk; NULL = não exporta',
    duracao_minutos     INT UNSIGNED NOT NULL DEFAULT 360,
    limite_down_kbps    INT UNSIGNED NULL,
    limite_up_kbps      INT UNSIGNED NULL,
    limite_mb           INT UNSIGNED NULL,
    redirect_url        VARCHAR(500) NULL,
    titulo              VARCHAR(150) NOT NULL DEFAULT 'Wi-Fi',
    texto_boas_vindas   VARCHAR(500) NULL,
    form_fields         TEXT         NOT NULL COMMENT 'JSON: [{"campo":"cpf","obrigatorio":true}, ...]',
    termos_versao       INT UNSIGNED NOT NULL DEFAULT 1,
    termos_texto        MEDIUMTEXT   NOT NULL,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_sites_unifi_site (unifi_site),
    CONSTRAINT fk_sites_controller FOREIGN KEY (controller_id) REFERENCES controllers (id),
    CONSTRAINT ck_sites_form_fields CHECK (JSON_VALID(form_fields))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE guest_logins (
    id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    site_id               INT UNSIGNED NOT NULL,
    mac                   CHAR(17)     NOT NULL,
    ap_mac                CHAR(17)     NULL,
    ssid                  VARCHAR(64)  NULL,
    ip                    VARCHAR(45)  NULL,
    user_agent            VARCHAR(255) NULL,
    dados                 TEXT         NOT NULL COMMENT 'JSON com os campos informados (normalizados)',
    termos_versao         INT UNSIGNED NOT NULL,
    aceite_em             DATETIME     NOT NULL,
    unifi_ok              TINYINT(1)   NOT NULL DEFAULT 0,
    unifi_erro            VARCHAR(255) NULL,
    helpdesk_status       ENUM('pendente','enviado','duplicado','nao_aplicavel','erro') NOT NULL DEFAULT 'pendente',
    helpdesk_tentativas   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    helpdesk_erro         VARCHAR(255) NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_guest_logins_site_data (site_id, created_at),
    KEY idx_guest_logins_mac (mac),
    KEY idx_guest_logins_helpdesk (helpdesk_status),
    CONSTRAINT fk_guest_logins_site FOREIGN KEY (site_id) REFERENCES sites (id),
    CONSTRAINT ck_guest_logins_dados CHECK (JSON_VALID(dados))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
    chave      CHAR(64)     NOT NULL PRIMARY KEY COMMENT 'sha256 do identificador',
    hits       INT UNSIGNED NOT NULL,
    reset_at   DATETIME     NOT NULL,
    KEY idx_rate_limits_reset (reset_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
