(function () {
  'use strict';

  var gate = document.getElementById('bb-lead-gate');
  if (!gate) {
    return;
  }

  var form = document.getElementById('bb-lead-form');
  var erro = document.getElementById('bb-lead-erro');
  var sucesso = document.getElementById('bb-lead-sucesso');
  var sucessoNome = document.getElementById('bb-lead-sucesso-nome');
  var enviar = document.getElementById('bb-lead-enviar');
  var continuar = document.getElementById('bb-lead-continuar');
  var nome = document.getElementById('bb-lead-nome');
  var telefone = document.getElementById('bb-lead-telefone');
  var email = document.getElementById('bb-lead-email');

  document.body.classList.add('bb-lead-aberto');

  function mostrarErro(mensagem) {
    erro.textContent = mensagem;
    erro.hidden = false;
  }

  function limparErro() {
    erro.textContent = '';
    erro.hidden = true;
  }

  form.addEventListener('submit', function (evento) {
    evento.preventDefault();
    limparErro();

    if (!nome.value.trim()) {
      mostrarErro('Informe seu nome.');
      nome.focus();
      return;
    }
    if (!telefone.value.trim() && !email.value.trim()) {
      mostrarErro('Informe um WhatsApp ou um e-mail para retorno.');
      telefone.focus();
      return;
    }
    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }

    var rotulo = enviar.textContent;
    enviar.disabled = true;
    enviar.textContent = 'Enviando...';

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      credentials: 'same-origin'
    }).then(function (resposta) {
      return resposta.json().catch(function () {
        throw new Error('O servidor não devolveu uma resposta válida.');
      }).then(function (dados) {
        if (!resposta.ok || !dados.ok) {
          throw new Error(dados.erro || 'Não foi possível enviar seu contato. Tente novamente.');
        }
        return dados;
      });
    }).then(function (dados) {
      form.hidden = true;
      sucesso.hidden = false;
      sucessoNome.textContent = dados.lead && dados.lead.nome ? dados.lead.nome : nome.value.trim();
      enviar.disabled = false;
      enviar.textContent = rotulo;
      continuar.focus();
    }).catch(function (falha) {
      enviar.disabled = false;
      enviar.textContent = rotulo;
      mostrarErro(falha.message || 'Não foi possível enviar seu contato. Tente novamente.');
    });
  });

  continuar.addEventListener('click', function () {
    gate.parentNode.removeChild(gate);
    document.body.classList.remove('bb-lead-aberto');
  });
})();
