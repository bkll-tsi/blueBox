/**
 * Marca que o JavaScript está ativo antes da primeira pintura.
 *
 * A classe habilita os estados iniciais das animações de entrada. Sem ela,
 * todo o conteúdo permanece visível (progressive enhancement).
 *
 * O temporizador abaixo é uma rede de segurança: se o módulo principal não
 * carregar ou falhar, a classe é removida e o conteúdo aparece normalmente.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    root.classList.add('lp-motion');

    window.__lpReady = false;

    window.setTimeout(function () {
        if (!window.__lpReady) {
            root.classList.remove('lp-motion');
        }
    }, 2500);
})();
