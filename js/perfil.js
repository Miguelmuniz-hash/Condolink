// Perfil: pré-visualização da foto, campo de senha ao trocar e-mail e modal de exclusão de conta.
(function () {
  /* ---------- Foto: prévia e validação no navegador (o servidor valida de novo) ---------- */
  var inputFoto = document.getElementById('foto-arquivo');
  var previa = document.getElementById('foto-previa');
  var dica = document.getElementById('foto-dica');
  var botaoFoto = document.getElementById('foto-enviar');
  var urlPrevia = null;

  if (inputFoto && previa && botaoFoto) {
    inputFoto.addEventListener('change', function () {
      var arquivo = inputFoto.files && inputFoto.files[0];
      botaoFoto.disabled = true;
      if (!arquivo) return;

      var tiposOk = ['image/jpeg', 'image/png', 'image/webp'];
      if (tiposOk.indexOf(arquivo.type) === -1) {
        dica.textContent = 'Formato inválido. Envie uma imagem JPG, PNG ou WebP.';
        inputFoto.value = '';
        return;
      }
      if (arquivo.size > 2 * 1024 * 1024) {
        dica.textContent = 'A imagem deve ter no máximo 2 MB.';
        inputFoto.value = '';
        return;
      }

      if (urlPrevia) URL.revokeObjectURL(urlPrevia);
      urlPrevia = URL.createObjectURL(arquivo);
      var avatar = previa.querySelector('.avatar');
      if (avatar) {
        avatar.textContent = '';
        var img = document.createElement('img');
        img.src = urlPrevia;
        img.alt = 'Prévia da nova foto';
        avatar.appendChild(img);
      }
      dica.textContent = arquivo.name + ' selecionada. Clique em "Salvar foto" para confirmar.';
      botaoFoto.disabled = false;
    });
  }

  /* ---------- E-mail alterado: pede a senha atual ---------- */
  var email = document.getElementById('email');
  var blocoSenhaEmail = document.getElementById('bloco-senha-email');
  if (email && blocoSenhaEmail && email.dataset.original !== undefined) {
    email.addEventListener('input', function () {
      var mudou = email.value.trim().toLowerCase() !== email.dataset.original;
      blocoSenhaEmail.hidden = !mudou;
    });
  }

  /* ---------- Modal de exclusão de conta ---------- */
  var modal = document.getElementById('modal-excluir');
  if (!modal) return;

  function abrir() {
    if (typeof modal.showModal === 'function') {
      if (!modal.open) modal.showModal();
    } else {
      modal.setAttribute('open', '');   // navegadores sem <dialog>: abre sem o fundo escurecido
    }
    document.body.classList.add('modal-aberto');
    var campo = document.getElementById('senha_excluir');
    if (campo) campo.focus();
  }
  function fechar() {
    if (typeof modal.close === 'function' && modal.open) modal.close();
    else modal.removeAttribute('open');
    document.body.classList.remove('modal-aberto');
  }

  document.querySelectorAll('[data-abrir-modal="modal-excluir"]').forEach(function (b) {
    b.addEventListener('click', abrir);
  });
  modal.querySelectorAll('[data-fechar-modal]').forEach(function (b) {
    b.addEventListener('click', fechar);
  });
  // Clique no fundo escurecido fecha (o clique no próprio <dialog> acontece fora do formulário)
  modal.addEventListener('click', function (ev) { if (ev.target === modal) fechar(); });
  modal.addEventListener('close', function () { document.body.classList.remove('modal-aberto'); });

  // Só libera o botão com a senha preenchida e a palavra EXCLUIR digitada
  var senha = document.getElementById('senha_excluir');
  var confirmacao = document.getElementById('confirmacao');
  var botaoExcluir = document.getElementById('btn-confirmar-excluir');
  function conferir() {
    botaoExcluir.disabled = !(senha.value.length > 0 && confirmacao.value.trim().toUpperCase() === 'EXCLUIR');
  }
  if (senha && confirmacao && botaoExcluir) {
    senha.addEventListener('input', conferir);
    confirmacao.addEventListener('input', conferir);
    conferir();
    modal.querySelector('form').addEventListener('submit', function () {
      botaoExcluir.disabled = true;     // evita envio duplo
    });
  }

  if (modal.dataset.abrir === '1') abrir();   // reabre se o servidor devolveu erro (ex.: senha incorreta)
})();
