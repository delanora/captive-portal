-- Painel administrativo: clientes, administradores e auditoria

CREATE TABLE clients (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome                VARCHAR(150) NOT NULL,
    helpdesk_client_id  INT          NULL COMMENT 'id_cliente no helpdesk; NULL = não exporta visitantes',
    ativo               TINYINT(1)   NOT NULL DEFAULT 1,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_clients_helpdesk (helpdesk_client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sites passam a pertencer a um cliente; o código do helpdesk sai do site e vai para o cliente
ALTER TABLE sites ADD COLUMN client_id INT UNSIGNED NULL AFTER controller_id;

INSERT INTO clients (nome, helpdesk_client_id)
SELECT DISTINCT CONCAT('Cliente ', helpdesk_client_id), helpdesk_client_id FROM sites WHERE helpdesk_client_id IS NOT NULL;

UPDATE sites s JOIN clients c ON c.helpdesk_client_id = s.helpdesk_client_id SET s.client_id = c.id;

ALTER TABLE sites DROP COLUMN helpdesk_client_id;

ALTER TABLE sites ADD CONSTRAINT fk_sites_client FOREIGN KEY (client_id) REFERENCES clients (id);

CREATE TABLE admin_users (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome              VARCHAR(150) NOT NULL,
    email             VARCHAR(190) NOT NULL,
    senha_hash        VARCHAR(255) NOT NULL,
    role              ENUM('super_admin', 'client_admin') NOT NULL DEFAULT 'super_admin',
    client_id         INT UNSIGNED NULL COMMENT 'usado por client_admin (fase futura)',
    ativo             TINYINT(1)   NOT NULL DEFAULT 1,
    trocar_senha      TINYINT(1)   NOT NULL DEFAULT 0,
    falhas_login      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_ate     DATETIME     NULL,
    ultimo_login_em   DATETIME     NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_admin_users_email (email),
    CONSTRAINT fk_admin_users_client FOREIGN KEY (client_id) REFERENCES clients (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NULL,
    email       VARCHAR(190) NULL COMMENT 'e-mail informado (inclusive em tentativas de login sem usuário)',
    acao        VARCHAR(50)  NOT NULL,
    alvo        VARCHAR(100) NULL,
    detalhes    TEXT         NULL COMMENT 'JSON, sem senhas',
    ip          VARCHAR(45)  NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_created (created_at),
    KEY idx_audit_admin (admin_id),
    KEY idx_audit_acao (acao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
