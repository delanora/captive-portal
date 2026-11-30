# Roadmap: Portal Cativo Embracore v2

Acompanhamento da reescrita do portal cativo das redes Wi-Fi de visitantes (UniFi).
Marque `[x]` ao concluir. Itens com **[confirmar]** dependem de verificação antes de executar.

## Decisões tomadas

| Tema | Decisão |
|---|---|
| Linguagem | PHP puro, **sem framework**. Composer só para bibliotecas pontuais (ex.: cliente UniFi). |
| Banco | Servidor MySQL atual (`172.16.31.51`), em **schema novo e dedicado**, com usuário próprio e permissões mínimas. |
| Endereço do portal | Primeiro por **IP** (`http://<IP>/guest/s/<site>/`). HTTPS com domínio será testado depois na controladora. |
| IP público | Configurado só quando a aplicação estiver pronta. |
| Painel | Primeiro só para a Embracore (`super_admin`). Acesso do cliente (`client_admin`) em fase posterior. |
| Controladora | UniFi Network **10.6.109** em `45.4.112.19:11443`. |
| Servidor | Container `captive-new` (Debian 12, PHP 8.2), código em `/var/www/captive-portal`. |

## Fase 0: fundação

- [x] Remover o esqueleto antigo de `/var/www` (backup em `/root/backup/`)
- [x] Criar o repositório git do projeto
- [ ] Definir a versão do PHP: o PHP 8.2 sai do suporte de segurança em 31/12/2026. Avaliar o PHP 8.4 (repositório sury) ou um container Debian 13
- [ ] Instalar nginx e PHP-FPM (extensões: pdo_mysql, curl, mbstring, sodium, intl)
- [ ] Definir a estrutura de pastas: apenas `public/` exposta na web; código, config e `vendor/` fora do webroot
- [ ] Guardar a configuração em `/etc/captive-portal/config.php` (fora do repositório e do webroot, permissão 640)
- [ ] Criar o schema novo no `172.16.31.51` e um usuário com acesso só a ele, liberado só a partir do IP do container
- [ ] Escrever um mecanismo simples de migrations (arquivos SQL numerados + tabela de controle)
- [ ] Endurecer o nginx: sem listagem de diretórios, bloqueio de dotfiles, cabeçalhos de segurança, limite de tamanho de requisição
- [ ] Firewall: liberar 80 (e 443 no futuro) publicamente e restringir o SSH à rede interna
- [x] Criar o repositório remoto (Gitea `ssh://git@172.16.31.24:222/felipe/captive-portal.git`)
- [ ] Definir o processo de deploy
- [ ] Rotina de backup do schema e do código, com teste de restauração
- [ ] Endpoint `/health` respondendo

## Fase 1: núcleo seguro do portal (mesmas funções do atual)

### Integração com a UniFi
- [ ] Testar se a biblioteca `art-of-wifi/unifi-api-client` funciona com a controladora 10.6.109 (login, `authorize_guest`, `list_sites`)
- [ ] Criar na controladora uma **conta dedicada** com o menor privilégio que ainda permita liberar visitantes (papel Hotspot/Operador **[confirmar]**)
- [ ] Trocar a senha da conta `embracore`, que ficou exposta no servidor antigo
- [ ] Verificar o certificado TLS da controladora (sem `verify=false`) ou fixar o certificado dela
- [ ] Guardar as credenciais da controladora cifradas (libsodium), com a chave fora do banco

### Fluxo do visitante
- [ ] Rota `GET /guest/s/{site}/`, compatível com o redirecionamento atual da UniFi
- [ ] Validar os parâmetros da UniFi (`id` = MAC do cliente, `ap` = MAC do AP, `ssid`, `url`) e guardá-los na sessão do servidor
- [ ] Rejeitar sites inexistentes ou inativos com uma página amigável
- [ ] Formulário com token CSRF
- [ ] Validação no servidor: nome, CPF (dígito verificador), telefone e e-mail, conforme os campos ativos no site
- [ ] Bloquear CPFs inválidos conhecidos (ex.: `000.000.000-00`)
- [ ] Limitar tentativas por MAC e por IP
- [ ] Liberar o visitante **só depois** da validação, conferindo o retorno da controladora
- [ ] Mostrar o erro ao visitante de forma clara quando a liberação falhar, e registrar no log
- [ ] Gravar cada acesso (site, dados, MAC, AP, data/hora, resultado da liberação)
- [ ] Registrar o aceite dos termos: versão dos termos e data/hora
- [ ] Redirecionar para a página de destino configurada no site
- [ ] Cookies de sessão com `HttpOnly`, `SameSite`, regeneração de ID e expiração curta

### Testes da Fase 1
- [ ] Testes automatizados de validação (CPF, MAC, telefone)
- [ ] Teste completo em um site de laboratório na controladora

## Fase 2: painel administrativo

> Até haver HTTPS, o painel fica acessível **somente pela rede interna/VPN**.

- [ ] Login com senha em hash `argon2id`
- [ ] 2FA (TOTP) para o `super_admin`
- [ ] Bloqueio após várias tentativas erradas e log de logins
- [ ] Sessão de administrador separada da sessão do portal, com expiração por inatividade
- [ ] CSRF em todos os formulários e ações que alteram dados só via POST
- [ ] Escape de toda saída HTML (função única de escape)
- [ ] CRUD de clientes (tenants) vinculados ao código do helpdesk
- [ ] CRUD de controladoras (URL, usuário, senha cifrada, teste de conexão)
- [ ] Listagem de visitantes com filtros (cliente, site, período) e paginação
- [ ] Exportação CSV
- [ ] Log de auditoria (quem fez o quê e quando)
- [ ] Gestão de administradores (criar, desativar, redefinir senha)

## Fase 3: cadastro de sites pela web

- [ ] Assistente: escolher a controladora → **listar os sites pela API** → escolher o site
- [ ] Configurar o site:
  - [ ] logotipo (upload validado: tipo, tamanho, nome aleatório)
  - [ ] cores e textos
  - [ ] campos do formulário (quais aparecem e quais são obrigatórios)
  - [ ] duração da liberação e limites de banda/volume
  - [ ] página de destino após o login
  - [ ] termos de uso com controle de versão
- [ ] Prévia do portal antes de ativar
- [ ] Testar a conexão com a controladora antes de salvar
- [ ] Ativar/desativar o site sem apagar o histórico
- [ ] Verificar se a configuração do portal externo da controladora (IP e site) pode ser aplicada pela API **[confirmar na 10.6.109]**
- [ ] Testar se a controladora 10.6.109 aceita **domínio** no portal externo (antes não aceitava)

## Fase 4: migração e piloto

- [ ] Mapear os 23 sites antigos para clientes, site UniFi e código do helpdesk
- [ ] Importar os registros antigos da tabela `captive` (60.204 em 30/11/2026), tratando os 10.319 com CPF `000.000.000-00`
- [ ] Decidir o que fazer com os sites sem uso (10 sem acesso nos últimos 14 dias)
- [ ] Configurar o IP público / NAT do container
- [ ] Piloto num site de baixo tráfego (sugestão: `o2r1xwxm`), com uma semana de observação
- [ ] Testar o portal em aparelhos reais: iOS, Android, Windows, macOS
- [ ] Migrar em ondas, deixando o `zxx4v8vg` (maior tráfego) por último
- [ ] Documentar o procedimento de retorno (apontar o site de volta para o servidor antigo)
- [ ] Substituir o `fdr.php` (cliente 9206) por uma API com token por cliente
- [ ] Desligar o servidor antigo e arquivar os dados conforme a política de retenção

## Fase 5: operação contínua

- [ ] Monitoramento no Zabbix: `/health`, login na controladora e taxa de falhas de liberação
- [ ] Rotação de logs, sem dados pessoais nos logs
- [ ] Política de atualização (sistema, PHP, dependências)
- [ ] Rotina de retenção/exclusão de dados (LGPD) e atendimento a pedidos de titulares
- [ ] Revisar a real necessidade do CPF em cada site
- [ ] HTTPS com domínio (quando a controladora aceitar)
- [ ] Acesso do cliente ao painel (`client_admin`), restrito aos próprios sites

## Pendências herdadas do servidor antigo (`captive-old`)

- [ ] Trocar as senhas expostas: conta `embracore` na controladora e usuários `captive` e `camara` do banco
- [ ] Remover o banco local legado `captive` (dados pessoais de 2024 sem uso)
- [ ] Remover o usuário MySQL `embracore@'%'`, que tem todos os privilégios
