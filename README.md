# Portal Cativo Embracore v2

Portal cativo externo para as redes Wi-Fi de visitantes gerenciadas pela controladora UniFi,
com painel administrativo para cadastrar clientes e sites pela web.

- PHP 8.4 puro (sem framework), nginx + PHP-FPM, MySQL
- Planejamento e acompanhamento: [roadmap.md](roadmap.md)

## Estrutura

```
public/            único diretório exposto pelo nginx (index.php = front controller)
bootstrap/app.php  autoload, tratamento de erros, configuração e rotas
config/            rotas e modelo de configuração (sem segredos)
src/               código da aplicação (namespace App\)
bin/deploy.sh      deploy em produção
deploy/            configurações versionadas de nginx, PHP-FPM e nftables
```

## Servidor (captive-new)

| Item | Local |
|---|---|
| Código em produção | `/var/www/captive-portal` (clone do Gitea; não editar à mão) |
| Cópia de desenvolvimento | `/root/captive-portal-dev` |
| Configuração com segredos | `/etc/captive-portal/config.php` (root:captive, 640) |
| Sessões | `/var/lib/captive-portal/sessions` |
| Log de erros PHP | `/var/log/captive-portal/php-error.log` |
| Logs do nginx | `/var/log/nginx/captive-portal.*.log` |
| Pool PHP-FPM | `/etc/php/8.4/fpm/pool.d/captive-portal.conf` (usuário `captive`) |
| Site nginx | `/etc/nginx/sites-available/captive-portal` |
| Firewall | `/etc/nftables.conf` |

Os arquivos em `deploy/` são a fonte das configurações do servidor. Ao alterá-los, copie para o
local indicado no cabeçalho de cada arquivo e valide (`nginx -t`, `php-fpm8.4 -t`, `nft -c -f`).

## Fluxo de trabalho

1. Desenvolver em `/root/captive-portal-dev` e testar localmente:
   `php -S 127.0.0.1:8080 -t public` (com `CAPTIVE_CONFIG` apontando para uma config de teste)
2. Commit e push para o Gitea (`main`)
3. Em produção: `/var/www/captive-portal/bin/deploy.sh`
   (só avança por fast-forward, valida sintaxe e configs, recarrega e confere o `/health`)

## Backup

- Código: repositório no Gitea (`ssh://git@172.16.31.24:222/felipe/captive-portal.git`).
- Servidor e configuração (incluindo a chave em `/etc/captive-portal`): backup do Proxmox (vzdump) do CT.
  **Sem a chave `app.key`, as senhas de controladora gravadas no banco não podem ser recuperadas.**
- Banco de dados: responsabilidade do servidor de banco (fora deste projeto).

## Regras do repositório

- Nunca versionar credenciais. A configuração real fica em `/etc/captive-portal/`.
- Apenas `public/` é exposta pelo servidor web, e só `public/index.php` executa PHP.
- Todo acesso ao banco usa prepared statements; toda saída HTML passa pela função de escape.
