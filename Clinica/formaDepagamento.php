<?php
require_once 'config.php';
// Pré-seleção do plano vinda da página de planos (?plano=trimestral).
// Feita no servidor para funcionar mesmo antes/sem o JavaScript.
$planoSel = $_GET['plano'] ?? 'mensal';
if (!in_array($planoSel, ['mensal', 'trimestral', 'anual', 'outro'], true)) {
    $planoSel = 'mensal';
}
$sel = fn($v) => $planoSel === $v ? ' selected' : '';
$customDisplay = $planoSel === 'outro' ? 'block' : 'none';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forma de Pagamento | Raiz&Nutriente</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="estiloa.css">
<script>document.documentElement.dataset.theme = localStorage.getItem('tema') || 'dark';</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body data-page="pagamento">

<div id="site-header"></div>

<section class="page-hero">
  <div class="wrap">
    <div class="hero-eyebrow">Pagamento</div>
    <h1>Pague sua consulta</h1>
    <p>Escolha entre Pix ou cartão de crédito. Informe o valor combinado com a nutricionista e conclua o pagamento na hora.</p>
  </div>
</section>

<section class="section alt-bg">
  <div class="wrap">

    <div class="payment-methods-grid">

      <div class="payment-method-box">
        <h2 class="payment-method-title">Pix</h2>
        <div class="pix-key-display">
          <span>Chave Pix (e-mail)</span>
          <strong>contato@raizenutriente.com.br</strong>
        </div>

        <form id="pix-form">
          <div class="field light" style="margin-bottom:12px;">
            <label for="pix-valor-select">Valor da consulta</label>
            <select id="pix-valor-select">
              <option value="mensal"<?php echo $sel('mensal'); ?>>Plano Mensal — R$ 220</option>
              <option value="trimestral"<?php echo $sel('trimestral'); ?>>Plano Trimestral — R$ 480</option>
              <option value="anual"<?php echo $sel('anual'); ?>>Plano Anual — R$ 1.290</option>
              <option value="outro"<?php echo $sel('outro'); ?>>Outro valor</option>
            </select>
          </div>
          <div class="field light" id="pix-valor-custom-wrap" style="display:<?php echo $customDisplay; ?>; margin-bottom:12px;">
            <label for="pix-valor">Valor combinado com a nutricionista (R$)</label>
            <input type="number" id="pix-valor" min="1" max="10000" step="0.01" placeholder="Ex.: 150,00">
          </div>
         
          <button type="submit" class="submit-btn" style="max-width:260px;">Gerar QR Code Pix</button>
          <p class="form-error" id="pix-erro"></p>
        </form>

        <div id="pix-resultado">
          <p class="form-note" id="pix-resumo" style="margin-top:0;"></p>
          <p class="form-note" style="margin-top:0;">Escaneie o QR Code no app do seu banco ou copie o código abaixo:</p>
          <div class="qr-frame" style="margin-bottom:16px;">
            <div id="qrcode"></div>
          </div>
          <div class="pix-copy-row">
            <textarea id="pix-copia-cola" readonly></textarea>
            <button type="button" id="pix-copy-btn">Copiar código</button>
          </div>
        </div>

        <p class="form-note" style="margin-top:24px;">
          Gerado no servidor, no padrão oficial do Banco Central (Pix Copia e Cola).
        </p>
      </div>

      <div class="payment-method-box">
        <h2 class="payment-method-title">Cartão de crédito</h2>
        <form id="cartao-form">
          <div class="field light" style="margin-bottom:12px;">
            <label for="cartao-valor-select">Valor da consulta</label>
            <select id="cartao-valor-select">
              <option value="mensal"<?php echo $sel('mensal'); ?>>Plano Mensal — R$ 220</option>
              <option value="trimestral"<?php echo $sel('trimestral'); ?>>Plano Trimestral — R$ 480</option>
              <option value="anual"<?php echo $sel('anual'); ?>>Plano Anual — R$ 1.290</option>
              <option value="outro"<?php echo $sel('outro'); ?>>Outro valor</option>
            </select>
          </div>
          <div class="field light" id="cartao-valor-custom-wrap" style="display:<?php echo $customDisplay; ?>; margin-bottom:12px;">
            <label for="cartao-valor">Valor combinado com a nutricionista (R$)</label>
            <input type="number" id="cartao-valor" min="1" max="10000" step="0.01" placeholder="Ex.: 150,00">
          </div>
        
          <p class="form-note" style="margin-top:0;">
            Você será redirecionado ao Mercado Pago para pagar com segurança.
            Nenhum dado do seu cartão passa por este site.
          </p>
          <button type="submit" class="submit-btn" style="max-width:260px;">Pagar com cartão no Mercado Pago</button>
          <p class="form-error" id="cartao-erro"></p>
          <div id="cartao-resultado" class="success-box"></div>
        </form>

        <p class="form-note" style="margin-top:24px;">
      O pagamento é processado pelo Mercado Pago. Guardamos apenas a confirmação e os 4 últimos dígitos do cartão.
        </p>
      </div>

    </div>

    <h3 style="font-family:var(--serif); font-weight:500; font-size:1.1rem; margin-top:44px; margin-bottom:6px;">Outras formas de pagamento</h3>
    <ul class="other-payments">
      <li>Transferência bancária</li>
      <li>Reembolso pelo plano de saúde, mediante recibo</li>
    </ul>

  </div>
</section>

<div id="site-footer"></div>

<script>
  window.SITE_SESSION = {
    logged: <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>,
    nome: "<?php echo htmlspecialchars($_SESSION['user_nome'] ?? '', ENT_QUOTES); ?>"
  };
</script>
<script src="script.js?v=20261206-pagamento"></script>
</body>
</html>

