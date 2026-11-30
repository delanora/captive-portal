-- Personalização de sites pelo painel: cor de ação, logo e data da versão dos termos

ALTER TABLE sites
    ADD COLUMN cor_primaria CHAR(7) NULL COMMENT '#RRGGBB; NULL = cor padrão do guia' AFTER texto_boas_vindas,
    ADD COLUMN logo_arquivo VARCHAR(100) NULL COMMENT 'arquivo em /var/lib/captive-portal/logos; NULL = logo padrão' AFTER cor_primaria,
    ADD COLUMN termos_atualizados_em DATETIME NULL AFTER termos_texto;

UPDATE sites SET termos_atualizados_em = created_at WHERE termos_atualizados_em IS NULL;
