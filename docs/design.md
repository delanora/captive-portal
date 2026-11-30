# Guia de design

Base visual do painel e do portal do visitante. Software operacional, sóbrio e denso: tela branca,
texto em tinta azul-marinho, estrutura desenhada por linhas finas de 1px, cor gasta apenas com ação e estado.
Os tokens estão em `public/assets/admin.css` e `public/assets/portal.css` (variáveis CSS em `:root`).

## Cores

| Token | Valor | Uso |
|---|---|---|
| `--primaria` | `#2C5A8C` | única cor de ação: botão principal, links, foco, menu selecionado. Hover `#1F3F66`, pressionado `#163059` |
| `--primaria-suave` | `#EEF3F9` / texto `#1F3F66` | botão secundário |
| `--marca` | `#2F5D4F` | estado confirmado. Suave `#DBE7E2` com texto `#21443A` (botão de confirmação) |
| `--tinta` | `#0E1A2B` | texto principal. Nunca preto puro |
| `--ardosia` | `#5C6678` | texto secundário, cabeçalho de tabela |
| `--sutil` | `#616B80` | texto mais claro permitido sobre branco (4,5:1). Tons abaixo disso só em preenchimentos |
| `--poco` | `#F4F5F8` | hover de linha, campos desabilitados |
| `--linha` | `rgba(14,26,43,.12)` | linha padrão; `.08` suave; `.20` sob cabeçalho de tabela |
| aviso | fundo `#F8F2DA`, borda `#E5D696`, texto `#7A5E10` | pendente, rascunho, revisar |
| perigo | fundo `#F7EAEA`, borda `#E4B9B9`, texto `#7A1F1F` | erro e ações destrutivas. Nunca decorativo |
| sucesso | fundo `#E2F3E9`, borda `#A5D6B9`, texto `#1D6B41` | ativo, liberado, enviado |
| info | fundo `#E3EDFA`, borda `#A9C5EA`, texto `#24558F` | informação neutra |

Tema escuro (automático pelo sistema): fundo `#0A111C`, cartões `#131F2E`, texto `#E6EBF2`, secundário `#9BA5B5`,
links `#6096D0`; botões preenchidos mantêm `#2C5A8C` com texto branco.

## Tipografia

- **Inter** (pilha: `Inter, system-ui, ...`), pesos 400/500/600. Corpo 14px / 1,5; pequeno 13px.
- Escala: título 24px/600, seção 19px/600, subseção 16px/600, rótulo 13px/600, rótulo pequeno 11,5px/600.
- **IBM Plex Mono** (pilha monoespaçada) só para identificadores reais: MAC, ID de site UniFi, códigos, data/hora em tabelas. Nunca para rótulos ou decoração.
- Só a primeira letra maiúscula em títulos, botões e cabeçalhos de tabela.

## Layout e forma

- Base de 8px: 4, 8, 12, 16, 24, 32, 48, 64.
- Controles com 32px de altura. No celular, campos de digitação com texto de 16px (evita zoom no iOS) e alvos de toque de 44px.
- Cantos: 2px em campos e chips, 4px em botões, cartões e painéis, 6px em superfícies grandes; arredondamento total só em pills.
- Profundidade plana: linhas finas no lugar de sombras. Foco é um anel: borda azul de 1px com halo `#DCE7F2` de 3px.
- Sem gradientes, vidro fosco ou sombras coloridas.

## Componentes

- **Botões**: 32px, padding `0 14px`, 13px/600, canto 4px. Principal (azul sólido), secundário (azul suave), confirmação (verde suave), perigo (vermelho suave), fantasma (sem fundo, cinza no hover). Desabilitado: 45% de opacidade.
- **Campos**: brancos, linha de 1px, canto 2px, `7px 10px`. Rótulo acima; "opcional" em cinza sutil.
- **Painéis**: brancos, linha de 1px, canto 4px, sem sombra. Cabeçalho 13px/600 separado por linha suave.
- **Tabelas**: cabeçalho branco 11,5px/600 ardósia sobre linha de 20%; linhas de uma altura, divididas por linha fina, cinza só no hover. Sem zebra.
- **Pills de estado**: arredondadas, `2px 8px`, texto pequeno em negrito sobre o fundo suave do estado. Só quando carregam informação.

## Regras

- Tela branca; estrutura por linhas de 1px.
- Cor só significa algo: ação (azul) ou estado (verde, âmbar, vermelho).
- Dado é dado: número em célula, não frase repetindo a tabela.
- Nada de parágrafos explicando como a tela funciona. Erros e estados vazios dizem o que aconteceu e o que fazer.
- Nada de rótulos em maiúsculas espaçadas acima de títulos, nem destaque colorido ou itálico dentro de título.
