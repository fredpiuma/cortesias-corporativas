(function () {
	'use strict';

	function digitos(v) { return String(v || '').replace(/\D+/g, ''); }

	function cpfValido(cpf) {
		cpf = digitos(cpf);
		if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) { return false; }
		for (var t = 9; t < 11; t++) {
			var soma = 0;
			for (var i = 0; i < t; i++) { soma += parseInt(cpf.charAt(i), 10) * ((t + 1) - i); }
			var dv = ((10 * soma) % 11) % 10;
			if (parseInt(cpf.charAt(t), 10) !== dv) { return false; }
		}
		return true;
	}

	function mascaraCpf(v) {
		v = digitos(v).slice(0, 11);
		if (v.length > 9) { return v.slice(0, 3) + '.' + v.slice(3, 6) + '.' + v.slice(6, 9) + '-' + v.slice(9); }
		if (v.length > 6) { return v.slice(0, 3) + '.' + v.slice(3, 6) + '.' + v.slice(6); }
		if (v.length > 3) { return v.slice(0, 3) + '.' + v.slice(3); }
		return v;
	}

	function mascaraTelefone(v) {
		v = digitos(v).slice(0, 11);
		if (v.length > 10) { return '(' + v.slice(0, 2) + ') ' + v.slice(2, 7) + '-' + v.slice(7); }
		if (v.length > 6) { return '(' + v.slice(0, 2) + ') ' + v.slice(2, 6) + '-' + v.slice(6); }
		if (v.length > 2) { return '(' + v.slice(0, 2) + ') ' + v.slice(2); }
		if (v.length > 0) { return '(' + v; }
		return v;
	}

	function iniciar(wrap) {
		var form = wrap.querySelector('.cortesias-form');
		var sucesso = wrap.querySelector('.cortesias-sucesso');
		var geral = form.querySelector('.cortesias-geral');
		var botao = form.querySelector('button[type=submit]');
		var textoBotao = botao.textContent;

		function campo(nome) { return form.querySelector('[data-campo="' + nome + '"]'); }

		function erro(nome, msg) {
			var c = campo(nome);
			if (!c) { geral.textContent = msg; return; }
			c.classList.add('tem-erro');
			c.querySelector('.cortesias-erro').textContent = msg;
		}

		function limpar() {
			geral.textContent = '';
			Array.prototype.forEach.call(form.querySelectorAll('.cortesias-campo'), function (c) {
				c.classList.remove('tem-erro');
				c.querySelector('.cortesias-erro').textContent = '';
			});
		}

		form.elements.cpf.addEventListener('input', function (e) { e.target.value = mascaraCpf(e.target.value); });
		form.elements.telefone.addEventListener('input', function (e) { e.target.value = mascaraTelefone(e.target.value); });
		form.elements.cupom.addEventListener('input', function (e) {
			e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
			// Cupom mudou: a empresa mostrada deixa de valer até a nova consulta.
			ultimoConsultado = '';
			form.elements.empresa.value = '';
			limparCupom();
		});

		// Consulta o cupom (empresa) ao sair do campo, colar ou abrir a página com ?cupom=.
		// Não é a cada tecla, para não gastar o limite de tentativas inválidas.
		var ultimoConsultado = '';
		var consultaId = 0;

		function limparCupom() {
			var c = campo('cupom');
			c.classList.remove('tem-erro');
			c.querySelector('.cortesias-erro').textContent = '';
		}

		function consultarCupom() {
			var f = form.elements, codigo = f.cupom.value.trim();
			if (!codigo || codigo === ultimoConsultado || !form.dataset.urlCupom) { return; }
			ultimoConsultado = codigo;
			var minha = ++consultaId;
			limparCupom();
			f.empresa.value = '';
			f.empresa.placeholder = 'Consultando o cupom...';

			fetch(form.dataset.urlCupom, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
				body: JSON.stringify({ cupom: codigo, evento: form.dataset.evento, lgpd_exigida: form.dataset.lgpd === '1', sig: form.dataset.sig }),
				credentials: 'omit'
			}).then(function (r) {
				return r.json().catch(function () { return {}; }).then(function (j) { return { status: r.status, json: j }; });
			}).then(function (res) {
				if (minha !== consultaId) { return; } // resposta de um cupom anterior
				var j = res.json || {};
				f.empresa.placeholder = 'Preenchida ao informar o cupom';
				if (res.status >= 200 && res.status < 300 && j.ok) {
					f.empresa.value = j.empresa || '';
					if (j.aviso) { erro('cupom', j.aviso); }
					return;
				}
				ultimoConsultado = '';
				erro('cupom', j.message || 'Não foi possível consultar o cupom.');
			}).catch(function () {
				if (minha !== consultaId) { return; }
				ultimoConsultado = '';
				f.empresa.placeholder = 'Preenchida ao informar o cupom';
				// Sem rede: segue sem a consulta; o envio valida o cupom de novo.
			});
		}

		form.elements.cupom.addEventListener('change', consultarCupom);
		form.elements.cupom.addEventListener('blur', consultarCupom);
		form.elements.cupom.addEventListener('paste', function () { setTimeout(consultarCupom, 0); });
		consultarCupom();

		function validar() {
			var f = form.elements, ok = true, nome = f.nome.value.trim();
			function falha(n, m) { erro(n, m); ok = false; }
			if (!f.cupom.value.trim()) { falha('cupom', 'Informe o cupom de gratuidade.'); }
			if (nome.length < 3 || nome.indexOf(' ') < 0) { falha('nome', 'Informe o nome completo.'); }
			if (!cpfValido(f.cpf.value)) { falha('cpf', 'CPF inválido.'); }
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email.value.trim())) { falha('email', 'Informe um e-mail válido.'); }
			if (!f.cargo.value.trim()) { falha('cargo', 'Informe o cargo.'); }
			var tel = digitos(f.telefone.value);
			if (tel.length < 10 || tel.length > 11) { falha('telefone', 'Informe um telefone com DDD.'); }
			if (form.dataset.lgpd === '1' && !(f.lgpd && f.lgpd.checked)) { falha('lgpd', 'É necessário aceitar a política de privacidade.'); }
			return ok;
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			limpar();
			if (!validar()) {
				var primeiro = form.querySelector('.tem-erro input');
				if (primeiro) { primeiro.focus(); }
				return;
			}

			var f = form.elements;
			var corpo = {
				cupom: f.cupom.value, nome: f.nome.value, cpf: f.cpf.value, email: f.email.value,
				cargo: f.cargo.value, telefone: f.telefone.value,
				lgpd: f.lgpd && f.lgpd.checked ? '1' : '',
				website: f.website.value,
				evento: form.dataset.evento, lgpd_exigida: form.dataset.lgpd === '1', sig: form.dataset.sig
			};

			botao.disabled = true;
			botao.textContent = 'Validando...';

			fetch(form.dataset.url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
				body: JSON.stringify(corpo),
				credentials: 'omit'
			}).then(function (r) {
				return r.json().catch(function () { return {}; }).then(function (j) { return { status: r.status, json: j }; });
			}).then(function (res) {
				var j = res.json || {};
				if (res.status >= 200 && res.status < 300 && j.ok) {
					var txt = j.nome ? j.nome + ', sua inscrição em ' + j.evento + ' foi confirmada. ' : 'Inscrição confirmada. ';
					txt += j.email_enviado
						? 'Enviamos o voucher com o QR Code para ' + j.email + '.'
						: 'Não conseguimos enviar o e-mail agora; use o botão abaixo para abrir e imprimir o seu voucher.';
					sucesso.querySelector('.cortesias-sucesso-texto').textContent = txt;
					var link = sucesso.querySelector('.cortesias-voucher-link');
					if (j.voucher_url) { link.href = j.voucher_url; } else { link.hidden = true; }
					form.hidden = true;
					sucesso.hidden = false;
					sucesso.scrollIntoView({ behavior: 'smooth', block: 'center' });
					return;
				}
				var campos = j.data && j.data.campos;
				if (campos) {
					Object.keys(campos).forEach(function (k) { erro(k, campos[k]); });
					var p = form.querySelector('.tem-erro input');
					if (p) { p.focus(); }
				} else {
					geral.textContent = j.message || 'Não foi possível concluir a inscrição. Tente novamente.';
				}
			}).catch(function () {
				geral.textContent = 'Falha de conexão. Verifique sua internet e tente novamente.';
			}).then(function () {
				botao.disabled = false;
				botao.textContent = textoBotao;
			});
		});
	}

	function pronto() {
		Array.prototype.forEach.call(document.querySelectorAll('.cortesias-wrap'), iniciar);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', pronto); } else { pronto(); }
})();
