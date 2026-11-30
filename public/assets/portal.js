// Máscaras de digitação (apenas conforto: a validação real é feita no servidor).
(function () {
    'use strict';

    var masks = {
        cpf: function (d) {
            d = d.slice(0, 11);
            return d.replace(/^(\d{3})(\d)/, '$1.$2')
                    .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
                    .replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
        },
        telefone: function (d) {
            d = d.slice(0, 11);
            if (d.length <= 2) return d.length ? '(' + d : d;
            if (d.length <= 6) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
            if (d.length <= 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
            return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
        }
    };

    document.querySelectorAll('input[data-mask]').forEach(function (input) {
        var fn = masks[input.getAttribute('data-mask')];
        if (!fn) return;
        input.addEventListener('input', function () {
            input.value = fn(input.value.replace(/\D/g, ''));
        });
    });
})();
