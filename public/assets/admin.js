// Comportamentos do painel (sem dependências). A validação real é sempre feita no servidor.
(function () {
    'use strict';

    // Tema: Claro, Escuro ou Sistema. A escolha vai para o cookie cp_tema, que o servidor lê para já
    // entregar a página no tema certo (sem piscar). "Sistema" remove o cookie e segue o aparelho.
    var raiz = document.documentElement;
    document.querySelectorAll('[data-tema-opcao]').forEach(function (botao) {
        botao.addEventListener('click', function () {
            var tema = botao.getAttribute('data-tema-opcao');
            if (tema === 'sistema') {
                document.cookie = 'cp_tema=; Path=/admin; Max-Age=0; SameSite=Strict';
                raiz.removeAttribute('data-tema');
            } else {
                document.cookie = 'cp_tema=' + tema + '; Path=/admin; Max-Age=31536000; SameSite=Strict';
                raiz.setAttribute('data-tema', tema);
            }
            document.querySelectorAll('[data-tema-opcao]').forEach(function (b) {
                b.setAttribute('aria-pressed', b === botao ? 'true' : 'false');
            });
        });
    });

    // Cor do site: campo de texto (#RRGGBB) e seletor de cor sincronizados
    var texto = document.querySelector('[data-cor-texto]');
    var seletor = document.querySelector('[data-cor-seletor]');
    if (texto && seletor) {
        seletor.addEventListener('input', function () { texto.value = seletor.value.toUpperCase(); });
        texto.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(texto.value)) { seletor.value = texto.value; }
        });
    }

    // Campo obrigatório só faz sentido se o campo estiver em uso
    document.querySelectorAll('.tabela-campos tbody tr').forEach(function (tr) {
        var caixas = tr.querySelectorAll('input[type="checkbox"]');
        if (caixas.length !== 2) return;
        var usar = caixas[0], obrig = caixas[1];
        var sync = function () { obrig.disabled = !usar.checked; if (!usar.checked) obrig.checked = false; };
        usar.addEventListener('change', sync);
        sync();
    });
})();
