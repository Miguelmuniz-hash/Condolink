// Planos: destaca o plano mais barato que comporta o número de unidades e de áreas informado.
// Os limites vêm dos atributos data-* de cada card (data-max-unidades vazio = ilimitado).
(function () {
  var campoUnidades = document.getElementById('ass-unidades');
  var campoAreas = document.getElementById('ass-areas');
  var resultado = document.getElementById('ass-resultado');
  var cards = Array.prototype.slice.call(document.querySelectorAll('[data-plano]'));
  if (!campoUnidades || !campoAreas || !resultado || !cards.length) return;

  function limite(valor) {            // '' = ilimitado
    return valor === '' || valor === undefined ? Infinity : parseInt(valor, 10);
  }
  function inteiro(campo) {
    var n = parseInt(campo.value, 10);
    return isNaN(n) || n < 1 ? 0 : n;
  }
  function descricao(card) {
    var u = limite(card.dataset.maxUnidades), a = limite(card.dataset.maxAreas);
    return (u === Infinity ? 'unidades ilimitadas' : 'até ' + u + ' unidades') + ' e ' +
           (a === Infinity ? 'áreas ilimitadas' : 'até ' + a + ' áreas');
  }

  function atualizar() {
    var unidades = inteiro(campoUnidades), areas = inteiro(campoAreas);
    cards.forEach(function (c) { c.classList.remove('plano-recomendado'); });

    if (!unidades && !areas) { resultado.hidden = true; return; }

    var escolhido = null;
    for (var i = 0; i < cards.length; i++) {      // os cards já vêm ordenados do mais barato ao mais caro
      if (unidades <= limite(cards[i].dataset.maxUnidades) && areas <= limite(cards[i].dataset.maxAreas)) {
        escolhido = cards[i];
        break;
      }
    }

    resultado.textContent = '';
    if (!escolhido) {
      resultado.textContent = 'Seu condomínio é maior do que os limites dos planos. Fale com a nossa equipe pelo WhatsApp para uma proposta sob medida.';
    } else {
      escolhido.classList.add('plano-recomendado');
      var forte = document.createElement('strong');
      forte.textContent = escolhido.dataset.nome;
      resultado.appendChild(document.createTextNode('O plano mais indicado é o '));
      resultado.appendChild(forte);
      resultado.appendChild(document.createTextNode(' (' + descricao(escolhido) + '). Ele está destacado abaixo.'));
    }
    resultado.hidden = false;
  }

  campoUnidades.addEventListener('input', atualizar);
  campoAreas.addEventListener('input', atualizar);
})();
