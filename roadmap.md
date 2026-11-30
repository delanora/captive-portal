# Roadmap: Portal Cativo Embracore v2

Acompanhamento da reescrita do portal cativo das redes Wi-Fi de visitantes (UniFi).
Marque `[x]` ao concluir. Itens com **[confirmar]** dependem de verificação antes de executar.

## Decisões tomadas

| Tema | Decisão |
|---|---|
| Linguagem | PHP puro, **sem framework** e sem dependências externas em produção (Composer só para o autoload). |
| Banco | **MariaDB local** no captive-new para os dados do sistema. O servidor `172.16.31.51` (helpdesk) só recebe INSERT na tabela `embracloudhd.captive`, sem alteração de estrutura. |
| Endereço do portal | Primeiro por **IP** (`http://<IP>/guest/s/<site>/`). HTTPS com domínio será testado depois na controladora. |
| IP público | Configurado só quando a aplicação estiver pronta. |
| Autenticação UniFi | Por enquanto o usuário `embracore` (administrador total). Conta dedicada e troca de senha pendentes. |
| Site de laboratório | `uatlihy6` (embracore-testes) na controladora. |
| Painel | Primeiro só para a Embracore (`super_admin`). Acesso do cliente (`client_admin`) em fase posterior. |
| Controladora | UniFi Network **10.6.109** em `45.4.112.19:11443`. |
| Servidor | Container `captive-new` (Debian 12 LXC, PHP 8.4 via sury, nginx), código em `/var/www/captive-portal`. |

## Fase 0: fundação

- [x] Remover o esqueleto antigo de `/var/www` (backup em `/root/backup/`)
- [x] Criar o repositório git do projeto
- [x] Definir a versão do PHP: **8.4** pelo repositório sury (o 8.2 do Debian 12 sai do suporte em 31/12/2026; 8.2 removido)
- [x] Atualizar o sistema e ajustar o fuso para `America/Sao_Paulo`
- [x] Ativar o Nesting no CT do Proxmox (necessário para o PHP-FPM subir no LXC)
- [x] Instalar nginx e PHP-FPM 8.4 (pdo_mysql, curl, mbstring, sodium, intl, opcache) e Composer (instalador com assinatura verificada)
- [x] Estrutura de pastas: só `public/` exposta e só `public/index.php` executa PHP
- [x] Configuração em `/etc/captive-portal/config.php` (root:captive, 640) com `app.key` gerada
- [x] Pool PHP-FPM dedicado (usuário `captive` sem shell, `open_basedir`, funções de shell desativadas, sessões em `/var/lib/captive-portal`); pool padrão `www` desativado
- [x] Endurecer o nginx: bloqueio de dotfiles e de qualquer `.php` além do front controller, cabeçalhos de segurança (CSP, nosniff, DENY), limite de requisições e de tamanho
- [x] Firewall nftables: 80 público, SSH só de `172.16.31.0/24`, persistente no boot (443 e Zabbix comentados para depois)
- [x] Criar o repositório remoto (Gitea `ssh://git@172.16.31.24:222/felipe/captive-portal.git`)
- [x] Processo de deploy: desenvolvimento em `/root/captive-portal-dev`, produção via `bin/deploy.sh` (fast-forward, lint, reload e checagem do `/health`)
- [x] Rotação do log de erros PHP (`/etc/logrotate.d/captive-portal`, 30 dias)
- [x] Endpoint `/health` respondendo (200 com config válida, 503 se a chave estiver inválida)
- [x] Backup do código: Gitea
- [ ] Backup do servidor e da configuração (inclui a `app.key`) pelo vzdump do Proxmox **[confirmar que o CT está no job de backup]**
- [ ] Teste de restauração do backup do CT

## Fase 1: núcleo seguro do portal (mesmas funções do atual)

### Dados
- [x] Banco local MariaDB no captive-new (só `127.0.0.1`, memória ajustada para 1 GB) com o schema `captive_portal` e usuário próprio
- [x] Migrations em `database/migrations`, aplicadas pelo `bin/console.php migrate` e pelo deploy
- [x] Integração com o helpdesk (`172.16.31.51`, tabela `embracloudhd.captive`) **sem alterar a estrutura**: o usuário `captive` só tem SELECT/INSERT
- [x] Regra de gravação no helpdesk: 1 linha por pessoa por cliente (CPF; sem CPF, telefone; sem telefone, e-mail)
- [x] Falha no helpdesk não bloqueia o visitante: fica pendente e o cron reenvia a cada 10 min (`helpdesk:retry`)

### Integração com a UniFi
- [x] Controladora identificada como **UniFi OS** (rotas `/api/auth` e `/proxy/network`); cliente próprio em vez da biblioteca `art-of-wifi`
- [x] Certificado autoassinado aceito **somente pelo pin da chave pública** (`sha256//AX0F…`); pin errado ou ausente derruba a conexão
- [x] Senha da controladora cifrada (libsodium) no banco local, com a chave em `/etc/captive-portal`
- [x] Sessão da controladora reaproveitada em cache cifrado (sem login a cada visitante; evita o limite de logins da UniFi OS)
- [ ] Criar na controladora uma **conta dedicada** com o menor privilégio que ainda permita liberar visitantes (hoje usa `embracore`, que é administrador total de 121 sites)
- [ ] Trocar a senha da conta `embracore`, que ficou exposta no servidor antigo (no novo sistema: cadastrar a nova senha na controladora id 1)
- [ ] Antes de liberar, conferir na controladora se o MAC está de fato conectado ao site (impede liberar MACs arbitrários)
- [ ] Avaliar a Integration API oficial (chave de API) da 10.6.109 como alternativa ao login por usuário

### Fluxo do visitante
- [x] Rota `GET /guest/s/{site}/`, compatível com o redirecionamento atual da UniFi
- [x] Validar os parâmetros da UniFi (`id`, `ap`, `ssid`) e guardá-los só na sessão do servidor (o POST nunca define MAC)
- [x] Rejeitar sites inexistentes ou inativos com uma página amigável
- [x] Formulário com token CSRF (rejeita token ausente e de outra sessão)
- [x] Campos do formulário **configuráveis por site** (`sites.form_fields`), com catálogo controlado no código: nome, CPF, telefone, e-mail
- [x] Validação no servidor: nome, CPF (dígito verificador), telefone com DDD e e-mail
- [x] Bloquear CPFs inválidos conhecidos (ex.: `000.000.000-00`)
- [x] Limitar tentativas: 5 por MAC e 60 por IP a cada 10 min
- [x] Liberar o visitante **só depois** da validação, conferindo o retorno da controladora
- [x] Mostrar o erro ao visitante de forma clara quando a liberação falhar, e registrar no log
- [x] Gravar cada acesso (site, dados, MAC, AP, SSID, IP, data/hora, resultado da liberação e do helpdesk)
- [x] Registrar o aceite dos termos: versão dos termos e data/hora
- [x] Redirecionar para a página de destino configurada no site
- [x] Cookies de sessão `HttpOnly` e `SameSite=Lax`, ID regenerado após o login, contexto do portal expira em 30 min
- [x] Sem script/estilo inline (compatível com a CSP do nginx); máscaras de CPF/telefone em JS próprio
- [x] Cadastro provisório de controladora e site pela linha de comando (`bin/console.php`) até o painel

### Testes da Fase 1
- [x] Testes automatizados (`php tests/run.php`): CPF, telefone, e-mail, nome, MAC, URL, campos por site, criptografia, rotas; rodam em todo deploy
- [x] Teste ponta a ponta via nginx no site `uatlihy6` com MAC fictício: CSRF, XSS escapado, validação, replay, limite de tentativas, liberação real na controladora conferida e removida
- [x] Teste de gravação no helpdesk em transação desfeita (nenhuma linha mantida)
- [x] Teste com **aparelho real** (Android 16) no site `uatlihy6`: liberado com sucesso em 30/11/2026
- [ ] Revisar o texto dos termos (LGPD): hoje o aceite único inclui "marketing por terceiros"; o consentimento para marketing deveria ser separado e opcional

## Fase 2: painel administrativo

> Até haver HTTPS, o painel fica acessível **somente pela rede interna** (`172.16.31.0/24`), no nginx e na aplicação.

### Acesso e segurança
- [x] Login com senha em hash `argon2id` (rehash automático se o algoritmo mudar)
- [x] Mesma mensagem e mesmo custo para e-mail inexistente e senha errada (não revela quem tem conta)
- [x] Bloqueio da conta por 15 min após 5 senhas erradas e limite de 20 tentativas por IP a cada 15 min
- [x] Política de senha: mínimo 12 caracteres, sem conter o e-mail, não repetitiva
- [x] Sessão do painel separada da do portal (cookie `cp_adm` em `/admin`, `HttpOnly`, `SameSite=Strict`), ID regenerado no login
- [x] Expiração por inatividade (30 min) e duração máxima (8 h)
- [x] CSRF em todos os formulários; alterações e logout só via POST
- [x] Escape de toda saída HTML pela função única `e()`; sem script/estilo inline (CSP)
- [x] Redirecionamentos só para caminhos internos
- [x] `/admin` restrito à rede interna no nginx e na aplicação (CIDR configurável em `admin.allowed_networks`)
- [x] Primeiro administrador criado pela linha de comando com senha digitada sem eco (`admin:create`)
- [ ] 2FA (TOTP) para o `super_admin` (adiado por decisão; fazer antes de expor o painel fora da rede interna)

### Cadastros e consultas
- [x] Clientes vinculados ao código do helpdesk; sites passam a pertencer a um cliente (migration 002)
- [x] Desativar um cliente tira do ar o portal de todos os sites dele
- [x] Controladoras: cadastro, edição (senha cifrada; em branco mantém a atual), busca do certificado para conferência do pin e teste de conexão
- [x] Listagem de sites (somente leitura até a Fase 3)
- [x] Visitantes com filtros (cliente, site, período, liberação, busca por nome/CPF/telefone/e-mail/MAC) e paginação
- [x] Exportação CSV com os mesmos filtros, em fluxo (sem carregar tudo em memória), UTF-8 com BOM e proteção contra fórmulas
- [x] Início com indicadores: acessos hoje e em 7 dias, falhas de liberação, pendências no helpdesk, acessos por site
- [x] Administradores: criar (senha temporária exibida uma vez, troca obrigatória no 1º acesso), desativar, redefinir senha, desbloquear
- [x] Troca da própria senha
- [x] Auditoria de logins, falhas, bloqueios, cadastros, alterações, testes de conexão e exportações, com filtro por ação

### Testes da Fase 2
- [x] Testes automatizados: CIDR, política de senha, argon2id, CSV contra fórmulas, redirecionamento interno (16 no total)
- [x] Teste ponta a ponta do painel via nginx: login, CSRF, XSS, CSV, criação de administrador, troca obrigatória, bloqueio, logout
- [x] Corrigido durante os testes: o pool do PHP-FPM travava atributos do cookie e anulava o `SameSite`
- [ ] Criar o primeiro administrador real (`php bin/console.php admin:create`, executado por você)

## Design

- [x] Primeiro guia visual (sóbrio, baseado no documento de referência enviado)
- [x] Novo guia visual amigável, com base em referências comerciais (dashboards SaaS e splash pages de Wi-Fi): `docs/design.md`
- [x] Painel: barra lateral com ícones, cartões com sombra suave, indicadores com ícone, conteúdo em largura total
- [x] Painel: temas claro e escuro com alternador (Claro / Escuro / Sistema), escolha salva e entregue pelo servidor sem piscar
- [x] Portal do visitante: visual acolhedor, somente tema claro (inclusive com o aparelho em modo escuro)
- [ ] Hospedar as fontes Inter e IBM Plex Mono no próprio servidor (hoje: Inter se instalada, senão a fonte do sistema)

## Fase 3: cadastro de sites pela web

- [x] Assistente: escolher a controladora → **listar os sites pela API** (com busca; os já cadastrados aparecem marcados) → configurar
- [x] Ao criar, o site é confirmado na controladora (também testa a conexão) e nasce **inativo**
- [x] Configurar o site:
  - [x] logo: PNG, JPG ou WebP até 1 MB; a imagem é decodificada e regravada como PNG (máx. 512 px), fora do webroot, com nome aleatório; SVG e arquivos disfarçados são recusados
  - [x] cor do botão por site, recusada se o texto branco ficar com contraste abaixo de 4,5:1; servida como CSS próprio (CSP sem estilo inline)
  - [x] título e texto de boas-vindas
  - [x] campos do formulário (quais aparecem e quais são obrigatórios)
  - [x] duração da liberação (1 min a 30 dias) e limites de download, upload e volume
  - [x] página de destino após o login (somente http/https)
  - [x] termos de uso com controle de versão: a versão sobe só quando o texto muda; modelo padrão em `config/termos-padrao.txt`
  - [x] cliente do site (define o código do helpdesk)
- [x] Prévia do portal com a configuração salva (envio desativado, cor real do botão)
- [x] Ativar/desativar o site sem apagar o histórico
- [x] Diagnóstico da controladora na tela do site (somente leitura): portal de visitantes ativado, autenticação por portal externo e endereço apontando para este servidor
- [x] A 10.6.109 expõe a configuração do portal pela API (`guest_access`: `portal_enabled`, `auth=custom`, `custom_ip`)
- [ ] **Aplicar** a configuração do portal externo pela API, com confirmação (altera a rede do cliente: decidir antes)
- [ ] Testar se a controladora 10.6.109 aceita **domínio** no portal externo (antes não aceitava; a API tem `portal_hostname`, a confirmar se vale para portal externo)
- [ ] Revisar juridicamente o modelo de termos (`config/termos-padrao.txt`)
- [ ] Ordem personalizada dos campos do formulário
- [x] Testes: cor (normalização, contraste, CSS gerado), logo (nomes e travessia de diretório); ponta a ponta do assistente, validações, logo, termos, prévia, ativação e diagnóstico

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
