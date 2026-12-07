<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Finalizar Compra | Raiz&Nutriente</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="estiloa.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>document.documentElement.dataset.theme = localStorage.getItem('tema') || 'dark';</script>
</head>
<body data-page="checkout">

<div id="site-header"></div>

<section class="page-hero">
  <div class="wrap">
    <div class="hero-eyebrow">Finalizar compra</div>
    <h1>Resumo do pedido</h1>
  </div>
</section>

<section class="section alt-bg">
  <div class="wrap">

    <div class="payment-method-box" style="max-width:560px; margin-bottom:28px;">
      <h2 class="payment-method-title">Seu pedido</h2>
      <div id="checkout-itens"></div>
      <div id="checkout-vazio" class="form-note" style="display:none;">
        Nenhum item selecionado. <a href="loja.php" style="color:var(--accent);">Voltar pra loja</a>.
      </div>
      <p class="form-note">Os preços são conferidos no servidor no momento do pagamento.</p>
      <div class="carrinho-total" style="border-top:1px solid var(--line); margin-top:14px; padding-top:14px;">
        <span>Total</span>
        <strong id="checkout-total">R$ 0,00</strong>
      </div>
    </div>

    <div id="checkout-pagamento" class="payment-methods-grid">

      <div class="payment-method-box">
        <h2 class="payment-method-title">Pix</h2>
        <div class="pix-key-display">
          <span>Chave Pix (e-mail)</span>
          <strong>contato@raizenutriente.com.br</strong>
        </div>

        <form id="pix-form">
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
      </div>

      <div class="payment-method-box">
        <h2 class="payment-method-title">Cartão de crédito</h2>
        <form id="cartao-form">
          <p class="form-note" style="margin-top:0;">
            Você será redirecionado ao Mercado Pago para pagar com segurança.
            Nenhum dado do seu cartão passa por este site.
          </p>
          <button type="submit" class="submit-btn" style="max-width:260px;">Pagar com cartão no Mercado Pago</button>
          <p class="form-error" id="cartao-erro"></p>
          <div id="cartao-resultado" class="success-box"></div>
        </form>
      </div>

    </div>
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

