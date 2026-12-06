<?php
require_once 'config.php';

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    // Limite simples: uma solicitação por minuto por sessão.
    $agora = time();
    $ultima = (int) ($_SESSION['reset_ultima'] ?? 0);

    if ($agora - $ultima >= 60 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['reset_ultima'] = $agora;

        try {
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            if ($usuario) {
                $token = bin2hex(random_bytes(32));
                // No banco fica só o hash do token: se o banco vazar,
                // ninguém consegue usar os tokens guardados.
                $tokenHash = hash('sha256', $token);
                $expira = date('Y-m-d H:i:s', $agora + 3600);

                $pdo->prepare('UPDATE usuarios SET reset_token = ?, reset_expira = ? WHERE id = ?')
                    ->execute([$tokenHash, $expira, $usuario['id']]);

                $link = SITE_URL . '/redefinir_senha.php?token=' . $token;
                $remetente = (string) cfg('MAIL_FROM', 'contato@raizenutriente.com.br');

                $assunto = 'Redefinir senha - Raiz&Nutriente';
                $corpo = "Olá!\n\n"
                    . "Recebemos um pedido para redefinir a senha da sua conta.\n"
                    . "Acesse o link abaixo para criar uma nova senha. O link vale por 1 hora e só pode ser usado uma vez:\n\n"
                    . $link . "\n\n"
                    . "Se você não pediu isso, ignore este e-mail.\n\nRaiz&Nutriente";
                $cabecalhos = 'From: Raiz&Nutriente <' . $remetente . ">\r\n"
                    . "Content-Type: text/plain; charset=UTF-8\r\n";

                if (!mail($email, $assunto, $corpo, $cabecalhos)) {
                    error_log('esqueci_senha: mail() falhou para o usuario ' . $usuario['id']);
                }
            }
        } catch (PDOException $e) {
            // Não mostra erro interno (e não revela se o e-mail existe).
            error_log('esqueci_senha: ' . $e->getMessage());
        }
    }

    // Mesma mensagem sempre, para não revelar quais e-mails existem.
    $mensagem = 'Se esse e-mail estiver cadastrado, enviamos um link para redefinir a senha.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Esqueci minha senha | Raiz&Nutriente</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="estiloa.css">
<script>document.documentElement.dataset.theme = localStorage.getItem('tema') || 'dark';</script>
</head>
<body data-page="esqueci-senha">

<div id="site-header"></div>

<section class="section">
  <div class="wrap" style="max-width:460px;">

    <a href="entrar.php" class="btn-secondary" style="margin-bottom:28px; display:inline-block;">&larr; Voltar para o login</a>

    <div class="payment-method-box">
      <h2 style="font-family:var(--serif); font-weight:800; font-size:1.5rem; margin-bottom:6px;">Esqueci minha senha</h2>
      <p class="form-note" style="margin-bottom:26px;">Digite seu e-mail para receber o link de redefinição de senha.</p>

      <?php if ($mensagem): ?>
        <p style="color:#ffd600; font-weight:600; margin-bottom:16px;"><?= htmlspecialchars($mensagem) ?></p>
      <?php endif; ?>

      <form method="POST">
        <div class="form-grid">
          <div class="field light">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" placeholder="voce@email.com" autocomplete="email" required>
          </div>
        </div>
        <button type="submit" class="submit-btn">Enviar link de recuperação</button>
      </form>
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
