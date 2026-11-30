// Formulário de reserva: bloqueia turnos já ocupados/passados e atualiza o resumo.
// A validação definitiva é sempre feita no servidor (reservar.php / includes/reservas.php).
(function () {
  var form = document.getElementById('form-reserva');
  var dadosEl = document.getElementById('reserva-dados');
  if (!form || !dadosEl) return;

  var dados;
  try { dados = JSON.parse(dadosEl.textContent); } catch (e) { return; }

  var selArea = document.getElementById('area');
  var campoData = document.getElementById('data');
  var radios = form.querySelectorAll('input[name="turno"]');
  var regras = document.getElementById('area-regras');
  var resArea = document.getElementById('res-area');
  var resData = document.getElementById('res-data');
  var resTurno = document.getElementById('res-turno');
  var resTotal = document.getElementById('res-total');
  var resNota = document.getElementById('res-nota');
  var botao = document.getElementById('reserva-enviar');

  function brl(valor) {
    return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  }

  function dataBr(iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return m ? m[3] + '/' + m[2] + '/' + m[1] : '—';
  }

  function estadoTurno(idArea, data, chave, inicio) {
    var porArea = dados.ocupacao[idArea] || {};
    var ocupados = porArea[data] || [];
    if (ocupados.indexOf(chave) !== -1) return 'Já reservado';
    if (data && data < dados.hoje) return 'Data passada';
    if (data === dados.hoje && inicio <= dados.agora) return 'Já começou';
    return '';
  }

  function atualizar() {
    var idArea = selArea.value;
    var area = idArea ? dados.areas[idArea] : null;
    var data = campoData.value;
    var escolhido = null;

    radios.forEach(function (r) {
      var span = r.nextElementSibling;
      var aviso = span ? span.querySelector('.turno-estado') : null;
      var motivo = area && data ? estadoTurno(idArea, data, r.value, r.getAttribute('data-inicio')) : '';
      r.disabled = motivo !== '';
      if (aviso) aviso.textContent = motivo;
      if (r.disabled && r.checked) r.checked = false;
      if (r.checked) escolhido = r.value;
    });

    // Regras da área
    if (regras) {
      if (area) {
        regras.hidden = false;
        regras.textContent = 'Até ' + area.capacidade + ' pessoas. ' + area.regras;
      } else {
        regras.hidden = true;
        regras.textContent = '';
      }
    }

    // Resumo
    resArea.textContent = area ? area.nome : 'Escolha uma área';
    resData.textContent = dataBr(data);
    if (escolhido && dados.turnos[escolhido]) {
      var t = dados.turnos[escolhido];
      resTurno.textContent = t.nome + ' · ' + t.inicio + ' às ' + t.fim;
    } else {
      resTurno.textContent = '—';
    }
    if (!area) {
      resTotal.textContent = '—';
      if (botao) botao.textContent = 'Continuar para o pagamento';
    } else if (area.taxa > 0) {
      resTotal.textContent = brl(area.taxa);
      if (botao) botao.textContent = 'Continuar para o pagamento';
      if (resNota) resNota.hidden = false;
    } else {
      resTotal.textContent = 'Gratuita';
      if (botao) botao.textContent = 'Confirmar reserva';
      if (resNota) resNota.hidden = true;
    }
  }

  selArea.addEventListener('change', atualizar);
  campoData.addEventListener('change', atualizar);
  campoData.addEventListener('input', atualizar);
  radios.forEach(function (r) { r.addEventListener('change', atualizar); });

  form.addEventListener('submit', function () {
    if (botao) { botao.disabled = true; botao.textContent = 'Enviando...'; }
  });

  atualizar();
})();
