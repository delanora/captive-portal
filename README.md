# Portal Cativo Embracore v2

Portal cativo externo para as redes Wi-Fi de visitantes gerenciadas pela controladora UniFi,
com painel administrativo para cadastrar clientes e sites pela web.

- PHP puro (sem framework), MySQL, nginx + PHP-FPM
- Planejamento e acompanhamento: [roadmap.md](roadmap.md)

## Regras do repositório

- Nunca versionar credenciais. A configuração real fica em `/etc/captive-portal/`, fora do repositório.
- Apenas `public/` é exposta pelo servidor web.
- Todo acesso ao banco usa prepared statements; toda saída HTML passa pela função de escape.
