document.addEventListener('DOMContentLoaded', function () {
  renderHeader();
  renderFooter();
  initMobileMenu();
  initAuthPage();
  initScheduleForm();
  initTMBCalculator();
  initPixGenerator();
  initVideoCall();
  initContactForm();
  initWhatsappButton();
  initPaymentTabs();
  initCardForm();
  initValorPreset('pix');
  initValorPreset('cartao');
  initEvolucaoForm();
  initFotoPerfil();
  initSenhaOlho();
  initCarrinho();
  initCheckout();
});

/* ---------------------------------------------------------
   window.SITE_SESSION é definido em cada página .php, logo
   após a tag <body>, com os dados da sessão PHP atual:
   window.SITE_SESSION = { logged: true/false, nome: "..." };
--------------------------------------------------------- */
function getSession() {
  return window.SITE_SESSION || { logged: false, nome: '' };
}

/* ---------------------------------------------------------
   Envia JSON por POST e devolve o JSON da resposta.
   Se o PHP devolver algo que não é JSON (warning, erro fatal),
   mostra o conteúdo no console (F12) para facilitar o debug.
--------------------------------------------------------- */
function postJson(url, payload) {
  return fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
    .then(r => r.text())
    .then(texto => {
      try {
        return JSON.parse(texto);
      } catch (e) {
        console.error('Resposta inválida de ' + url + ':', texto);
        throw new Error('Resposta inválida do servidor');
      }
    });
}

/* ---------------------------------------------------------
   CABEÇALHO E RODAPÉ (injetados em todas as páginas)
--------------------------------------------------------- */
function renderHeader() {
  const headerEl = document.getElementById('site-header');
  if (!headerEl) return;

  const page = document.body.dataset.page || '';
  const session = getSession();

  const links = [
    { href: 'index.php', label: 'Início', key: 'index' },
    { href: 'Sobre_Nos.php', label: 'Sobre Nós', key: 'sobre' },
    { href: 'planosDeProjetiho.php', label: 'Planos', key: 'planos' },
    { href: 'loja.php', label: 'Loja', key: 'loja' },
    { href: 'blog.php', label: 'Blog', key: 'blog' },
    { href: 'formaDepagamento.php', label: 'Pagamento', key: 'pagamento' },
    ...(session.logged ? [{ href: 'perfil.php', label: 'Meu Perfil', key: 'perfil' }] : []),
    { href: 'contatos.php', label: 'Contato', key: 'contato' }
  ];

  const linksHtml = links
    .map(l => `<li><a href="${l.href}" class="${page === l.key ? 'active' : ''}">${l.label}</a></li>`)
    .join('');

  const authHtml = session.logged
    ? `<a href="perfil.php" class="nav-user" style="text-decoration:none; display:flex; align-items:center; gap:8px;"><span class="nav-avatar" id="nav-avatar"></span>${escapeHtml(session.nome)}</a><a href="logout.php" class="nav-cta">Sair</a>`
    : `<a href="entrar.php" class="nav-login" style="text-decoration:none; display:inline-block;">Entrar</a>`;

  headerEl.innerHTML = `
    <header>
      <nav>
        <a href="index.php" class="brand">Raiz<span>&</span>Nutriente</a>
        <button class="menu-btn" id="menu-btn" aria-label="Abrir menu">&#9776;</button>
        <ul class="nav-links" id="nav-links">${linksHtml}</ul>
        <div class="nav-actions">
          ${authHtml}
          <a href="index.php#agendar" class="nav-cta">Agendar consulta</a>
          <button id="tema-toggle" type="button" aria-label="Alternar tema"><svg class="ico-sol" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="ico-lua" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg></button>
        </div>
      </nav>
    </header>
  `;

  if (session.logged) loadNavAvatar();
}

function loadNavAvatar() {
  const avatarEl = document.getElementById('nav-avatar');
  if (!avatarEl) return;

  fetch('avatar_info.php')
    .then(r => r.json())
    .then(data => {
      if (data.foto) {
        avatarEl.innerHTML = `<img src="${data.foto}" alt="">`;
      }
    })
    .catch(() => {});
}

function renderFooter() {
  const footerEl = document.getElementById('site-footer');
  if (!footerEl) return;

  footerEl.innerHTML = `
    <footer>
      <div class="wrap">
        <div class="footer-grid">
          <div>
            <div class="footer-brand">Raiz&Nutriente</div>
            <p>Clínica de nutrição dedicada a planos alimentares realistas e acompanhamento contínuo.</p>
          </div>
          <div class="footer-col">
            <h4>Contato</h4>
            <a href="tel:+5517988161285">(17) 98816-1285</a>
            <a href="mailto:contato@raizenutriente.com.br">contato@raizenutriente.com.br</a>
            <p>Rua Alfio, 0688 — Centro</p>
          </div>
          <div class="footer-col">
            <h4>Horário</h4>
            <p>Seg a sex — 8h às 18h</p>
            <p>Sáb — 8h às 12h</p>
          </div>
        </div>
        <div class="footer-bottom">© 2026 Raiz&Nutriente. Todos os direitos reservados.</div>
      </div>
    </footer>
  `;
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str || '';
  return div.innerHTML;
}

/* ---------------------------------------------------------
   MENU MOBILE
--------------------------------------------------------- */
function initMobileMenu() {
  const btn = document.getElementById('menu-btn');
  const links = document.getElementById('nav-links');
  if (!btn || !links) return;
  btn.addEventListener('click', () => links.classList.toggle('open'));
}

/* ---------------------------------------------------------
   Gera um nome de usuário a partir do e-mail (usado só se a
   página não tiver o campo "register-usuario").
   Resultado: 3 a 30 caracteres, só letras, números, . e _
--------------------------------------------------------- */
function gerarUsuarioDoEmail(email) {
  let base = (email || '').split('@')[0].replace(/[^A-Za-z0-9._]/g, '').slice(0, 22);
  if (base.length < 3) base = 'user' + base;
  return base + Math.floor(1000 + Math.random() * 9000);
}

/* ---------------------------------------------------------
   LOGIN / CADASTRO (entrar.php) — via fetch para login.php e register.php
--------------------------------------------------------- */
function initAuthPage() {
  const loginBox = document.getElementById('login-box');
  if (!loginBox) return;

  const registerBox = document.getElementById('register-box');
  const showRegister = document.getElementById('show-register');
  const showLogin = document.getElementById('show-login');

  if (showRegister) {
    showRegister.addEventListener('click', () => {
      loginBox.style.display = 'none';
      registerBox.style.display = 'block';
    });
  }
  if (showLogin) {
    showLogin.addEventListener('click', () => {
      registerBox.style.display = 'none';
      loginBox.style.display = 'block';
    });
  }

  const params = new URLSearchParams(window.location.search);
  const destino = params.get('voltar') || 'index.php';

  // ---------- LOGIN ----------
  const loginForm = document.getElementById('login-form');
  if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const erroEl = document.getElementById('login-erro');
      erroEl.textContent = '';

      postJson('login.php', {
        email: document.getElementById('login-email').value,
        senha: document.getElementById('login-senha').value
      })
        .then(data => {
          if (data.ok) {
            window.location.href = destino;
          } else {
            erroEl.textContent = data.msg || 'Não foi possível entrar.';
          }
        })
        .catch(() => { erroEl.textContent = 'Erro de conexão. Tente novamente.'; });
    });
  }

  // ---------- CADASTRO ----------
  const registerForm = document.getElementById('register-form');
  if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const erroEl = document.getElementById('register-erro');
      erroEl.textContent = '';

      const nome = document.getElementById('register-nome').value.trim();
      const email = document.getElementById('register-email').value.trim();
      const senha = document.getElementById('register-senha').value;
      const senhaConfirma = document.getElementById('register-senha-confirma').value;

      // Se o campo "Nome de usuário" não existir na página, gera um a partir do e-mail
      const usuarioEl = document.getElementById('register-usuario');
      const usuario = usuarioEl ? usuarioEl.value.trim() : gerarUsuarioDoEmail(email);

      if (!nome || !email || !senha || !usuario) {
        erroEl.textContent = 'Preencha todos os campos.';
        return;
      }
      if (senha.length < 6 || !/[A-Z]/.test(senha) || !/[0-9]/.test(senha)) {
        erroEl.textContent = 'A senha precisa ter pelo menos 6 caracteres, 1 letra maiúscula e 1 número.';
        return;
      }
      if (senha !== senhaConfirma) {
        erroEl.textContent = 'As senhas não coincidem.';
        return;
      }

      postJson('register.php', { nome, usuario, email, senha })
        .then(data => {
          if (data.ok) {
            window.location.href = destino;
          } else {
            erroEl.textContent = data.msg || 'Não foi possível criar a conta.';
          }
        })
        .catch(() => {
          erroEl.textContent = 'Erro ao falar com o servidor. Abra o console (F12) para ver o detalhe.';
        });
    });
  }
}

/* ---------------------------------------------------------
   AGENDAMENTO — via fetch para agendar_process.php
--------------------------------------------------------- */
function initScheduleForm() {
  const form = document.getElementById('schedule-form');
  if (!form) return;

  const dataInput = document.getElementById('data');
  if (dataInput) dataInput.min = new Date().toISOString().split('T')[0];

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const successBox = document.getElementById('form-success');
    const submitBtn = form.querySelector('.submit-btn');
    submitBtn.disabled = true;

    fetch('agendar_process.php', {
      method: 'POST',
      body: new FormData(form)
    })
      .then(r => r.json())
      .then(data => {
        successBox.textContent = data.msg;
        successBox.style.display = 'block';
        successBox.style.borderColor = data.ok ? 'var(--gold)' : 'var(--berry)';
        if (data.ok) form.reset();
      })
      .catch(() => {
        successBox.textContent = 'Erro de conexão. Tente novamente.';
        successBox.style.display = 'block';
      })
      .finally(() => { submitBtn.disabled = false; });
  });
}

/* ---------------------------------------------------------
   CALCULADORA DE TMB (Mifflin-St Jeor) — só front-end
   (agora fica dentro do perfil.php)
--------------------------------------------------------- */
function initTMBCalculator() {
  const form = document.getElementById('tmb-form');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    const sexo = document.getElementById('tmb-sexo').value;
    const idade = parseFloat(document.getElementById('tmb-idade').value);
    const peso = parseFloat(document.getElementById('tmb-peso').value);
    const altura = parseFloat(document.getElementById('tmb-altura').value);
    const atividade = parseFloat(document.getElementById('tmb-atividade').value);

    if (!idade || !peso || !altura || !atividade) return;

    const tmb = sexo === 'masculino'
      ? (10 * peso + 6.25 * altura - 5 * idade + 5)
      : (10 * peso + 6.25 * altura - 5 * idade - 161);

    const get = tmb * atividade;
    const proteina = (get * 0.25) / 4;
    const carbo = (get * 0.45) / 4;
    const gordura = (get * 0.30) / 9;

    document.getElementById('tmb-valor').textContent = Math.round(tmb) + ' kcal/dia';
    document.getElementById('get-valor').textContent = Math.round(get) + ' kcal/dia';
    document.getElementById('macro-proteina').textContent = Math.round(proteina) + ' g';
    document.getElementById('macro-carbo').textContent = Math.round(carbo) + ' g';
    document.getElementById('macro-gordura').textContent = Math.round(gordura) + ' g';

    document.getElementById('tmb-resultado').style.display = 'grid';
    document.getElementById('tmb-resultado').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });
}

/* ---------------------------------------------------------
   Lê o valor escolhido no formulário (lista de planos ou campo
   "outro valor") — usado pelo Pix e pelo cartão
--------------------------------------------------------- */
function obterValorForm(form) {
  const select = form.querySelector('select[id$="-valor-select"]');
  if (select && select.value !== 'outro') return select.value;
  const custom = form.querySelector('input[name="valor"], input[id$="-valor"], input[type="number"]');
  return custom ? custom.value : '';
}

/* ---------------------------------------------------------
   PAGAMENTO VIA PIX — o payload agora é gerado no servidor
   (pix_process.php), que também registra o pagamento no banco.
   Aqui só desenhamos o QR Code a partir do payload recebido.
--------------------------------------------------------- */
function initPixGenerator() {
  const form = document.getElementById('pix-form');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const erroEl = document.getElementById('pix-erro');
    erroEl.textContent = '';

    const valorPix = parseFloat(obterValorForm(form));
    if (!valorPix || valorPix <= 0) {
      erroEl.textContent = 'Informe um valor válido.';
      return;
    }
    const dadosPix = new FormData(form);
    dadosPix.set('valor', valorPix.toFixed(2));

    fetch('pix_process.php', {
      method: 'POST',
      body: dadosPix
    })
      .then(r => r.json())
      .then(data => {
        if (!data.ok) {
          erroEl.textContent = data.msg || 'Não foi possível gerar o Pix.';
          return;
        }

        document.getElementById('pix-copia-cola').value = data.payload;
        document.getElementById('pix-resultado').style.display = 'block';

        const qrContainer = document.getElementById('qrcode');
        qrContainer.innerHTML = '';
        // eslint-disable-next-line no-undef
        new QRCode(qrContainer, {
          text: data.payload,
          width: 200,
          height: 200,
          colorDark: '#1F3A2E',
          colorLight: '#FFFFFF'
        });
      })
      .catch(() => { erroEl.textContent = 'Erro de conexão. Tente novamente.'; });
  });

  const copyBtn = document.getElementById('pix-copy-btn');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      const field = document.getElementById('pix-copia-cola');
      field.select();
      navigator.clipboard.writeText(field.value).then(() => {
        copyBtn.textContent = 'Copiado!';
        setTimeout(() => { copyBtn.textContent = 'Copiar código'; }, 1800);
      });
    });
  }
}

/* ---------------------------------------------------------
   VIDEOCHAMADA — usa o Jitsi Meet (gratuito, sem backend)
--------------------------------------------------------- */
function initVideoCall() {
  const form = document.getElementById('video-form');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    const nomeRaw = document.getElementById('video-nome').value.trim();
    const nome = nomeRaw.replace(/[^a-zA-Z0-9]/g, '');
    const sala = 'RaizNutriente' + nome + Math.floor(Math.random() * 10000);

    const iframe = document.getElementById('video-iframe');
    iframe.src = 'https://meet.jit.si/' + encodeURIComponent(sala) +
      '#userInfo.displayName="' + encodeURIComponent(nomeRaw) + '"';

    document.getElementById('video-start-box').style.display = 'none';
    document.getElementById('video-call-box').style.display = 'block';
  });

  const endBtn = document.getElementById('video-end-btn');
  if (endBtn) {
    endBtn.addEventListener('click', function () {
      document.getElementById('video-iframe').src = '';
      document.getElementById('video-call-box').style.display = 'none';
      document.getElementById('video-start-box').style.display = 'block';
    });
  }
}

/* ---------------------------------------------------------
   CONTATO — via fetch para contato_process.php
--------------------------------------------------------- */
function initContactForm() {
  const form = document.getElementById('contact-form');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const successBox = document.getElementById('contact-success');
    const submitBtn = form.querySelector('.submit-btn');
    submitBtn.disabled = true;

    fetch('contato_process.php', {
      method: 'POST',
      body: new FormData(form)
    })
      .then(r => r.json())
      .then(data => {
        successBox.textContent = data.msg;
        successBox.style.display = 'block';
        successBox.style.borderColor = data.ok ? 'var(--gold)' : 'var(--berry)';
        if (data.ok) form.reset();
      })
      .catch(() => {
        successBox.textContent = 'Erro de conexão. Tente novamente.';
        successBox.style.display = 'block';
      })
      .finally(() => { submitBtn.disabled = false; });
  });
}

/* ---------------------------------------------------------
   Botão flutuante do WhatsApp — aparece em todas as páginas
--------------------------------------------------------- */
function initWhatsappButton() {
  const numero = '5517988153348'; // formato: código do país + DDD + número, sem espaços/símbolos
  const mensagem = encodeURIComponent('Olá! Vim pelo site da Raiz&Nutriente e gostaria de saber mais.');

  const btn = document.createElement('a');
  btn.href = `https://wa.me/${numero}?text=${mensagem}`;
  btn.target = '_blank';
  btn.rel = 'noopener';
  btn.className = 'whatsapp-float';
  btn.setAttribute('aria-label', 'Falar no WhatsApp');
  btn.innerHTML = `
    <svg viewBox="0 0 32 32" width="28" height="28" fill="#fff">
      <path d="M16.004 3C9.376 3 4 8.373 4 15c0 2.42.71 4.673 1.936 6.567L4 29l7.62-1.902A11.93 11.93 0 0 0 16.004 27C22.63 27 28 21.627 28 15S22.63 3 16.004 3zm0 21.6c-1.99 0-3.85-.57-5.42-1.55l-.39-.23-4.52 1.13 1.2-4.4-.25-.4a9.58 9.58 0 0 1-1.5-5.15c0-5.3 4.32-9.6 9.63-9.6 5.3 0 9.62 4.3 9.62 9.6 0 5.3-4.32 9.6-9.63 9.6zm5.28-7.19c-.29-.15-1.7-.84-1.96-.93-.26-.1-.46-.15-.65.14-.19.29-.75.93-.92 1.12-.17.19-.34.22-.63.07-.29-.14-1.22-.45-2.32-1.43-.86-.76-1.44-1.71-1.6-2-.17-.29-.02-.44.13-.59.13-.13.29-.34.44-.51.15-.17.19-.29.29-.48.1-.19.05-.36-.02-.51-.07-.14-.65-1.57-.89-2.15-.23-.56-.47-.48-.65-.49-.17-.01-.36-.01-.55-.01-.19 0-.51.07-.78.36-.26.29-1.03 1.01-1.03 2.46 0 1.45 1.06 2.85 1.2 3.04.15.19 2.09 3.19 5.07 4.47.71.31 1.26.49 1.69.62.71.23 1.35.2 1.86.12.57-.08 1.7-.7 1.94-1.37.24-.67.24-1.24.17-1.37-.07-.12-.26-.19-.55-.34z"/>
    </svg>`;
  document.body.appendChild(btn);
}

/* ---------------------------------------------------------
   ABAS DE PAGAMENTO (Pix / Cartão)
--------------------------------------------------------- */
function initPaymentTabs() {
  const tabs = document.querySelectorAll('.payment-tab');
  if (!tabs.length) return;

  tabs.forEach(tab => {
    tab.addEventListener('click', function () {
      tabs.forEach(t => t.classList.remove('active'));
      this.classList.add('active');

      document.querySelectorAll('.payment-panel').forEach(p => p.style.display = 'none');
      const alvo = document.getElementById('panel-' + this.dataset.tab);
      if (alvo) alvo.style.display = 'block';
    });
  });
}

/* ---------------------------------------------------------
   CARTÃO DE CRÉDITO — via fetch para cartao_process.php
   (simulação: não há integração real com operadora de cartão)
--------------------------------------------------------- */
function initCardForm() {
  const form = document.getElementById('cartao-form');
  if (!form) return;

  const numeroInput = document.getElementById('cartao-numero');
  numeroInput.addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 19).replace(/(\d{4})(?=\d)/g, '$1 ');
  });

  const validadeInput = document.getElementById('cartao-validade');
  validadeInput.addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').slice(0, 4);
    if (v.length >= 3) v = v.slice(0, 2) + '/' + v.slice(2);
    this.value = v;
  });

  const cvvInput = document.getElementById('cartao-cvv');
  cvvInput.addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 4);
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const erroEl = document.getElementById('cartao-erro');
    const resultBox = document.getElementById('cartao-resultado');
    const submitBtn = form.querySelector('.submit-btn');
    erroEl.textContent = '';
    resultBox.style.display = 'none';
    const valorCartao = parseFloat(obterValorForm(form));
    if (!valorCartao || valorCartao <= 0) {
      erroEl.textContent = 'Informe um valor válido.';
      return;
    }
    const dadosCartao = new FormData(form);
    dadosCartao.set('valor', valorCartao.toFixed(2));

    submitBtn.disabled = true;
    submitBtn.textContent = 'Processando...';

    fetch('cartao_process.php', {
      method: 'POST',
      body: dadosCartao
    })
      .then(r => r.json())
      .then(data => {
        if (!data.ok) {
          erroEl.textContent = data.msg || 'Não foi possível processar o pagamento.';
          return;
        }
        resultBox.textContent = data.msg;
        resultBox.style.display = 'block';
        resultBox.style.borderColor = 'var(--accent)';
        form.reset();
      })
      .catch(() => { erroEl.textContent = 'Erro de conexão. Tente novamente.'; })
      .finally(() => {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Pagar com cartão';
      });
  });
}

/* ---------------------------------------------------------
   VALORES PRÉ-SELECIONADOS (Pix e Cartão) — planos fixos
   com opção de digitar um valor personalizado
--------------------------------------------------------- */
function initValorPreset(prefixo) {
  const select = document.getElementById(prefixo + '-valor-select');
  const input = document.getElementById(prefixo + '-valor');
  if (!select || !input) return;
  const wrap = document.getElementById(prefixo + '-valor-custom-wrap') || input.closest('.field') || input;

  function atualizar() {
    if (select.value === 'outro') {
      wrap.style.display = 'block';
      input.value = '';
      input.focus();
    } else {
      wrap.style.display = 'none';
      input.value = select.value;
    }
  }

  select.addEventListener('change', atualizar);

  // Se veio da loja/carrinho com um valor na URL (?valor=129.90&produto=Whey),
  // trava o valor: esconde a seleção e mostra só o preço fixo pra pagar.
  const params = new URLSearchParams(window.location.search);
  const valorUrl = params.get('valor');
  const produtoUrl = params.get('produto');

  if (valorUrl) {
    const campoSelect = select.closest('.field');
    if (campoSelect) campoSelect.style.display = 'none';
    wrap.style.display = 'none';
    input.value = valorUrl;

    const valorFixo = document.createElement('div');
    valorFixo.className = 'valor-fixo-box';
    valorFixo.innerHTML = `
      <div class="valor-fixo-label">${produtoUrl ? escapeHtml(produtoUrl) : 'Valor a pagar'}</div>
      <div class="valor-fixo-preco">R$ ${parseFloat(valorUrl).toFixed(2).replace('.', ',')}</div>
    `;
    wrap.parentNode.insertBefore(valorFixo, wrap);
  } else {
    atualizar(); // já preenche com o primeiro valor da lista
  }
}

/* ---------------------------------------------------------
   EVOLUÇÃO DE PESO (perfil.php) — via fetch para evolucao_process.php
--------------------------------------------------------- */
function initEvolucaoForm() {
  const form = document.getElementById('evolucao-form');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const erroEl = document.getElementById('evolucao-erro');
    const sucessoEl = document.getElementById('evolucao-sucesso');
    const submitBtn = form.querySelector('.submit-btn');
    erroEl.textContent = '';
    sucessoEl.style.display = 'none';
    submitBtn.disabled = true;

    fetch('evolucao_process.php', {
      method: 'POST',
      body: new FormData(form)
    })
      .then(r => r.json())
      .then(data => {
        if (!data.ok) {
          erroEl.textContent = data.msg || 'Não foi possível salvar.';
          return;
        }
        sucessoEl.textContent = data.msg;
        sucessoEl.style.display = 'block';
        setTimeout(() => { window.location.reload(); }, 900);
      })
      .catch(() => { erroEl.textContent = 'Erro de conexão. Tente novamente.'; })
      .finally(() => { submitBtn.disabled = false; });
  });
}

/* ---------------------------------------------------------
   FOTO DE PERFIL (perfil.php) — via fetch para foto_process.php
--------------------------------------------------------- */
function initFotoPerfil() {
  const input = document.getElementById('foto-input');
  if (!input) return;

  const erroEl = document.getElementById('foto-erro');
  const sucessoEl = document.getElementById('foto-sucesso');

  input.addEventListener('change', function () {
    if (!this.files || !this.files[0]) return;
    erroEl.textContent = '';
    sucessoEl.style.display = 'none';

    const formData = new FormData();
    formData.append('foto', this.files[0]);

    fetch('foto_process.php', {
      method: 'POST',
      body: formData
    })
      .then(r => r.json())
      .then(data => {
        if (!data.ok) {
          erroEl.textContent = data.msg || 'Não foi possível enviar a foto.';
          return;
        }
        sucessoEl.textContent = data.msg;
        sucessoEl.style.display = 'block';
        setTimeout(() => { window.location.reload(); }, 1400);
      })
      .catch(() => { erroEl.textContent = 'Erro de conexão. Tente novamente.'; });
  });
}

/* ---------------------------------------------------------
   MOSTRAR/ESCONDER SENHA (entrar.php) — ícone de olho
--------------------------------------------------------- */
function initSenhaOlho() {
  document.querySelectorAll('.senha-olho').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const input = document.getElementById(this.dataset.alvo);
      if (!input) return;
      const mostrando = input.type === 'text';
      input.type = mostrando ? 'password' : 'text';
      this.style.opacity = mostrando ? '0.5' : '1';
    });
  });
}

/* ---------------------------------------------------------
   CARRINHO DE COMPRAS (loja.php) — guardado no localStorage
--------------------------------------------------------- */
function getCarrinho() {
  try {
    return JSON.parse(localStorage.getItem('rn_carrinho') || '[]');
  } catch (e) {
    return [];
  }
}

function salvarCarrinho(itens) {
  localStorage.setItem('rn_carrinho', JSON.stringify(itens));
}

function initCarrinho() {
  const btnAbrir = document.getElementById('carrinho-btn');
  if (!btnAbrir) return; // só roda na página da loja

  const overlay = document.getElementById('carrinho-overlay');
  const btnFechar = document.getElementById('carrinho-fechar');
  const listaEl = document.getElementById('carrinho-lista');
  const vazioEl = document.getElementById('carrinho-vazio');
  const totalEl = document.getElementById('carrinho-total-valor');
  const contadorEl = document.getElementById('carrinho-contador');
  const btnFinalizar = document.getElementById('carrinho-finalizar');

  function renderizar() {
    const itens = getCarrinho();
    const totalQtd = itens.reduce((soma, i) => soma + i.qtd, 0);

    contadorEl.textContent = totalQtd;
    contadorEl.style.display = totalQtd > 0 ? 'flex' : 'none';

    if (itens.length === 0) {
      listaEl.innerHTML = '';
      vazioEl.style.display = 'block';
      totalEl.textContent = 'R$ 0,00';
      return;
    }
    vazioEl.style.display = 'none';

    let total = 0;
    listaEl.innerHTML = itens.map((item, idx) => {
      total += item.preco * item.qtd;
      return `
        <div class="carrinho-item">
          <div class="carrinho-item-img">${item.imagem ? `<img src="${item.imagem}" alt="" onerror="this.style.display='none'">` : ''}</div>
          <div class="carrinho-item-info">
            <div class="carrinho-item-nome">${escapeHtml(item.nome)}</div>
            <div class="carrinho-item-preco">R$ ${item.preco.toFixed(2).replace('.', ',')}</div>
            <div class="carrinho-item-qtd">
              <button type="button" class="qtd-btn" data-idx="${idx}" data-acao="menos">−</button>
              <span>${item.qtd}</span>
              <button type="button" class="qtd-btn" data-idx="${idx}" data-acao="mais">+</button>
              <button type="button" class="qtd-remover" data-idx="${idx}">Remover</button>
            </div>
          </div>
        </div>`;
    }).join('');

    totalEl.textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
  }

  // Adicionar produto ao carrinho
  document.querySelectorAll('.add-carrinho-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const nome = this.dataset.nome;
      const preco = parseFloat(this.dataset.preco);
      const imagem = this.dataset.imagem || '';

      const itens = getCarrinho();
      const existente = itens.find(i => i.nome === nome);
      if (existente) {
        existente.qtd += 1;
      } else {
        itens.push({ nome, preco, imagem, qtd: 1 });
      }
      salvarCarrinho(itens);
      renderizar();

      const textoOriginal = this.textContent;
      this.textContent = 'Adicionado!';
      setTimeout(() => { this.textContent = textoOriginal; }, 1200);
    });
  });

  // Abrir/fechar o painel
  btnAbrir.addEventListener('click', function () {
    renderizar();
    overlay.classList.add('open');
  });
  btnFechar.addEventListener('click', () => overlay.classList.remove('open'));
  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) overlay.classList.remove('open');
  });

  // Alterar quantidade / remover (delegação de evento, já que a lista é recriada)
  listaEl.addEventListener('click', function (e) {
    const idx = e.target.dataset.idx;
    if (idx === undefined) return;
    const itens = getCarrinho();

    if (e.target.classList.contains('qtd-btn')) {
      if (e.target.dataset.acao === 'mais') itens[idx].qtd += 1;
      else itens[idx].qtd = Math.max(1, itens[idx].qtd - 1);
    } else if (e.target.classList.contains('qtd-remover')) {
      itens.splice(idx, 1);
    } else {
      return;
    }
    salvarCarrinho(itens);
    renderizar();
  });

  // Finalizar compra — soma tudo e manda pra página de pagamento
  btnFinalizar.addEventListener('click', function () {
    const itens = getCarrinho();
    if (itens.length === 0) return;

    const total = itens.reduce((soma, i) => soma + (i.preco * i.qtd), 0);
    const nomes = itens.map(i => `${i.qtd}x ${i.nome}`).join(', ');

    localStorage.removeItem('rn_carrinho');
    window.location.href = 'checkout.php?valor=' + total.toFixed(2) + '&produto=' + encodeURIComponent(nomes);
  });

  renderizar();
}

/* ---------------------------------------------------------
   CHECKOUT (checkout.php) — resumo do pedido (carrinho ou
   compra direta via ?valor=&produto=) + valor fixo pro pagamento
--------------------------------------------------------- */
function initCheckout() {
  const itensEl = document.getElementById('checkout-itens');
  if (!itensEl) return; // só roda no checkout.php

  const vazioEl = document.getElementById('checkout-vazio');
  const totalEl = document.getElementById('checkout-total');
  const pagamentoEl = document.getElementById('checkout-pagamento');
  const pixValorInput = document.getElementById('pix-valor');
  const cartaoValorInput = document.getElementById('cartao-valor');

  const params = new URLSearchParams(window.location.search);
  const valorUrl = params.get('valor');
  const produtoUrl = params.get('produto');

  let itens = [];
  if (valorUrl) {
    itens = [{ nome: produtoUrl || 'Produto', preco: parseFloat(valorUrl), qtd: 1 }];
  } else {
    itens = getCarrinho();
  }

  if (itens.length === 0) {
    vazioEl.style.display = 'block';
    pagamentoEl.style.display = 'none';
    return;
  }

  let total = 0;
  itensEl.innerHTML = itens.map(function (item) {
    total += item.preco * item.qtd;
    return `
      <div style="display:flex; justify-content:space-between; font-size:0.92rem; padding:8px 0; border-bottom:1px solid var(--line);">
        <span>${item.qtd}x ${escapeHtml(item.nome)}</span>
        <span>R$ ${(item.preco * item.qtd).toFixed(2).replace('.', ',')}</span>
      </div>`;
  }).join('');

  totalEl.textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
  pixValorInput.value = total.toFixed(2);
  cartaoValorInput.value = total.toFixed(2);

  // Depois de pagar, esvazia o carrinho (se a compra não foi feita via link direto da loja)
  if (!valorUrl) {
    const limparCarrinho = () => localStorage.removeItem('rn_carrinho');
    document.getElementById('pix-form').addEventListener('submit', limparCarrinho);
    document.getElementById('cartao-form').addEventListener('submit', limparCarrinho);
  }
}

// ===================== CALCULADORAS: IMC E ÁGUA =====================
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('imc-form');
  if (!form) return;

  function fmt(n, casas) {
    return n.toLocaleString('pt-BR', {
      minimumFractionDigits: casas,
      maximumFractionDigits: casas
    });
  }

  function classificar(imc) {
    if (imc < 18.5) return 'Abaixo do peso';
    if (imc < 25)  return 'Peso normal';
    if (imc < 30)  return 'Sobrepeso';
    if (imc < 35)  return 'Obesidade grau I';
    if (imc < 40)  return 'Obesidade grau II';
    return 'Obesidade grau III';
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    const peso     = parseFloat(document.getElementById('imc-peso').value);
    const alturaCm = parseFloat(document.getElementById('imc-altura').value);
    const mlPorKg  = parseFloat(document.getElementById('imc-atividade').value);

    if (!peso || !alturaCm) return;

    const alturaM = alturaCm / 100;
    const imc     = peso / (alturaM * alturaM);

    const pesoMin = 18.5 * alturaM * alturaM;
    const pesoMax = 24.9 * alturaM * alturaM;

    const mlTotal = peso * mlPorKg;
    const litros  = mlTotal / 1000;
    const copos   = Math.round(mlTotal / 250);

    document.getElementById('imc-valor').textContent   = fmt(imc, 1);
    document.getElementById('imc-classe').textContent  = classificar(imc);
    document.getElementById('imc-faixa').textContent   = fmt(pesoMin, 1) + ' – ' + fmt(pesoMax, 1) + ' kg';
    document.getElementById('agua-litros').textContent = fmt(litros, 1) + ' L';
    document.getElementById('agua-copos').textContent  = copos + ' copos';

    document.getElementById('imc-resultado').style.display = 'grid';
  });
});

function iniciarSino() {
  if (document.getElementById('sino-wrap')) return;
  const alvo = [...document.querySelectorAll('a, button')]
    .find(el => el.textContent.trim().toLowerCase().includes('agendar consulta'));
  if (!alvo) return;

  if (!document.getElementById('sino-css')) {
    const st = document.createElement('style');
    st.id = 'sino-css';
    st.textContent = `
      body > #sino-wrap { position: fixed; top: 14px; right: 16px; z-index: 9999; }
      #sino-wrap { position: relative; display: inline-block; margin-left: 12px; }
      #sino-btn { position: relative; background: transparent; border: 0; color: #f5c518; cursor: pointer; padding: 6px; }
      #sino-badge { position: absolute; top: 0; right: 0; background: #e53935; color: #fff; font-size: 11px; font-weight: 700; min-width: 17px; height: 17px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
      #sino-badge[hidden], #sino-painel[hidden] { display: none; }
      #sino-painel { position: absolute; right: 0; top: 42px; width: 290px; max-height: 340px; overflow-y: auto; background: #1a1a1a; border: 1px solid #333; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,.5); z-index: 9999; }
      .sino-item { display: flex; gap: 10px; padding: 12px 14px; border-bottom: 1px solid #2a2a2a; color: #fff; }
      .sino-item.nova { background: rgba(245,197,24,.10); }
      .sino-item strong { display: block; font-size: 14px; }
      .sino-item small { color: #aaa; font-size: 12px; }
      .sino-icone { font-size: 18px; }
      .sino-vazio { padding: 16px; color: #aaa; text-align: center; margin: 0; }
    `;
    document.head.appendChild(st);
  }

  const wrap = document.createElement('div');
  wrap.id = 'sino-wrap';
  wrap.innerHTML = `
    <button id="sino-btn" aria-label="Notificações">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
        <path d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2zm6-6V11c0-3.1-1.6-5.6-4.5-6.3V4a1.5 1.5 0 0 0-3 0v.7C7.6 5.4 6 7.9 6 11v5l-2 2v1h16v-1l-2-2z"/>
      </svg>
      <span id="sino-badge" hidden>0</span>
    </button>
    <div id="sino-painel" hidden></div>`;
  alvo.insertAdjacentElement('afterend', wrap);

  const btn = wrap.querySelector('#sino-btn');
  const painel = wrap.querySelector('#sino-painel');
  const badge = wrap.querySelector('#sino-badge');

  const rotulos = {
    pendente:   ['⏳', 'Em análise', 'Recebemos seu pedido e estamos analisando.'],
    confirmado: ['✅', 'Aprovada', 'Sua consulta foi confirmada!'],
    cancelado:  ['❌', 'Não aprovada', 'Entre em contato para reagendar.']
  };

  async function carregar() {
    try {
      const r = await fetch('notificacoes.php');
      const d = await r.json();
      if (!d.logado) { wrap.style.display = 'none'; return; }
      wrap.style.display = '';
      badge.hidden = d.novas === 0;
      badge.textContent = d.novas;

      if (!d.itens.length) {
        painel.innerHTML = '<p class="sino-vazio">Nenhuma consulta agendada.</p>';
        return;
      }
      painel.innerHTML = d.itens.map(i => {
        const [icone, titulo, texto] = rotulos[i.status] || rotulos.pendente;
        return `<div class="sino-item ${i.visto == 0 ? 'nova' : ''}">
          <span class="sino-icone">${icone}</span>
          <div><strong>${titulo}</strong><small>${texto}</small></div>
        </div>`;
      }).join('');
    } catch (e) { console.error(e); }
  }

  btn.addEventListener('click', async () => {
    painel.hidden = !painel.hidden;
    if (!painel.hidden && !badge.hidden) {
      await fetch('notificacoes.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'acao=marcar_vistas'
      });
      badge.hidden = true;
    }
  });

  document.addEventListener('click', e => {
    if (!wrap.contains(e.target)) painel.hidden = true;
  });

  carregar();
  setInterval(carregar, 30000);
}

document.addEventListener('DOMContentLoaded', () => setTimeout(iniciarSino, 300));

/* ---------------------------------------------------------
   TEMA CLARO / ESCURO — botão sol/lua no cabeçalho
   (o tema salvo é aplicado no <head> de cada página)
--------------------------------------------------------- */
document.addEventListener('click', function (e) {
  if (!e.target.closest('#tema-toggle')) return;
  const novo = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
  document.documentElement.dataset.theme = novo;
  localStorage.setItem('tema', novo);
});
