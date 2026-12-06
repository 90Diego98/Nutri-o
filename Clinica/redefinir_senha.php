<?php
require_once 'config.php';
require_once 'validacao.php';

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$erro = '';
$sucesso = false;
$usuario = null;

if ($token !== '') {
    try {
        // O banco guarda o hash do token; comparamos hash com hash.
        $stmt = $pdo->prepare('SELECT id, email FROM usuarios WHERE reset_token = ? AND reset_expira > NOW()');
        $stmt->execute([hash('sha256', (string) $token)]);
        $usuario = $stmt->fetch() ?: null;
    } catch (PDOException $e) {
        error_log('redefinir_senha: ' . $e->getMessage());
        $usuario = null;
    }
}
$valido = (bool) $usuario;

if ($valido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $senha = $_POST['senha'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if ($senha !== $confirmar) {
        $erro = 'As senhas não conferem.';
    } elseif ($erroSenha = erroPoliticaSenha($senha)) {
        $erro = $erroSenha;
    } else {
        $hash = password_hash($senha, PASSWORD_DEFAULT);

        // A coluna certa é senha_hash (a mesma usada no login).
        $pdo->prepare('UPDATE usuarios SET senha_hash = ?, reset_token = NULL, reset_expira = NULL WHERE id = ?')
            ->execute([$hash, $usuario['id']]);

        // Libera o bloqueio de tentativas desse e-mail.
        try {
            $pdo->prepare('DELETE FROM login_tentativas WHERE email = ?')
                ->execute([mb_strtolower(mb_substr($usuario['email'], 0, 150))]);
        } catch (PDOException $e) {
            error_log('redefinir_senha login_tentativas: ' . $e->getMessage());
        }

        $sucesso = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Redefinir senha - Raiz&Nutriente</title>
  <link rel="stylesheet" href="estiloa.css">
</head>
<body>
  <div class="login-box">
    <h2>Criar nova senha</h2>

    <?php if ($sucesso): ?>
      <p style="color:#ffd600;">Senha alterada com sucesso!</p>
      <a href="entrar.php" class="btn">Ir para o login</a>

    <?php elseif (!$valido): ?>
      <p style="color:#ff4d4d;">Link inválido ou expirado.</p>
      <a href="esqueci_senha.php" class="btn">Pedir novo link</a>

    <?php else: ?>
      <?php if ($erro): ?>
        <p style="color:#ff4d4d;"><?= htmlspecialchars($erro) ?></p>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="token" value="<?= htmlspecialchars((string) $token) ?>">

        <label>Nova senha</label>
        <input type="password" name="senha" required autocomplete="new-password">

        <label>Confirmar nova senha</label>
        <input type="password" name="confirmar" required autocomplete="new-password">

        <p><small>Mínimo 8 caracteres, 1 letra maiúscula e 1 número.</small></p>
        <button type="submit" class="btn">Salvar nova senha</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
