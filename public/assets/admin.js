// Comportamentos do painel (sem dependências). A validação real é sempre feita no servidor.
(function () {
    'use strict';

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
