<?php
require_once 'config.php';
require_once 'validacao.php';

if (empty($_SESSION['user_id'])) {
    header('Location: entrar.php?voltar=alterar_senha.php');
    exit;
}

if (empty($_SESSION['csrf_senha'])) {
    $_SESSION['csrf_senha'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_senha'];

$erro = '';
$sucesso = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $erro = 'Sessão expirada. Tente de novo.';
    } else {
        $atual = $_POST['senha_atual'] ?? '';
        $nova = $_POST['senha_nova'] ?? '';
        $confirmar = $_POST['senha_confirmar'] ?? '';

        $stmt = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $usuario = $stmt->fetch();

        if (!$usuario || !password_verify($atual, $usuario['senha_hash'])) {
            $erro = 'A senha atual está incorreta.';
        } elseif ($nova !== $confirmar) {
            $erro = 'As senhas novas não conferem.';
        } elseif ($erroSenha = erroPoliticaSenha($nova)) {
            $erro = $erroSenha;
        } elseif (password_verify($nova, $usuario['senha_hash'])) {
            $erro = 'A nova senha precisa ser diferente da atual.';
        } else {
            $hash = password_hash($nova, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE usuarios SET senha_hash = ?, reset_token = NULL, reset_expira = NULL WHERE id = ?')
                ->execute([$hash, $_SESSION['user_id']]);
            session_regenerate_id(true);
            $_SESSION['csrf_senha'] = bin2hex(random_bytes(16));
            $csrf = $_SESSION['csrf_senha'];
            $sucesso = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Alterar senha - Raiz&Nutriente</title>
  <link rel="stylesheet" href="estiloa.css">
</head>
<body>
  <a href="perfil.php" class="btn">← Voltar ao perfil</a>

  <div class="login-box">
    <h2>Alterar senha</h2>

    <?php if ($sucesso): ?>
      <p style="color:#ffd600;">Senha alterada com sucesso!</p>
      <a href="perfil.php" class="btn">Voltar ao perfil</a>
    <?php else: ?>
      <?php if ($erro): ?>
        <p style="color:#ff4d4d;"><?= htmlspecialchars($erro) ?></p>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

        <label>Senha atual</label>
        <input type="password" name="senha_atual" required autocomplete="current-password">

        <label>Nova senha</label>
        <input type="password" name="senha_nova" required autocomplete="new-password">

        <label>Confirmar nova senha</label>
        <input type="password" name="senha_confirmar" required autocomplete="new-password">

        <p><small>Mínimo 8 caracteres, 1 letra maiúscula e 1 número.</small></p>
        <button type="submit" class="btn">Salvar nova senha</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
