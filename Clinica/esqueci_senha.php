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
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Esqueci minha senha - Raiz&Nutriente</title>
  <link rel="stylesheet" href="estiloa.css">
</head>
<body>
  <a href="entrar.php" class="btn">← Voltar para o login</a>

  <div class="login-box">
    <h2>Esqueci minha senha</h2>
    <p>Digite seu e-mail para receber o link de redefinição.</p>

    <?php if ($mensagem): ?>
      <p style="color:#ffd600;"><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <form method="POST">
      <label>E-mail</label>
      <input type="email" name="email" placeholder="voce@email.com" required>
      <button type="submit" class="btn">Enviar link</button>
    </form>
  </div>
</body>
</html>
