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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alterar senha | Raiz&Nutriente</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="estiloa.css">
<script>document.documentElement.dataset.theme = localStorage.getItem('tema') || 'dark';</script>
</head>
<body data-page="alterar-senha">

<div id="site-header"></div>

<section class="section">
  <div class="wrap" style="max-width:460px;">

    <a href="perfil.php" class="btn-secondary" style="margin-bottom:28px; display:inline-block;">&larr; Voltar ao perfil</a>

    <div class="payment-method-box">
      <h2 style="font-family:var(--serif); font-weight:800; font-size:1.5rem; margin-bottom:6px;">Alterar senha</h2>
      <p class="form-note" style="margin-bottom:26px;">Use o olho em cada campo para conferir o que você digitou.</p>

      <?php if ($sucesso): ?>
        <p style="color:#ffd600; font-weight:600;">Senha alterada com sucesso!</p>
        <p class="form-note">Da próxima vez que entrar, use a senha nova.</p>
        <a href="perfil.php" class="submit-btn" style="display:inline-block; text-align:center; text-decoration:none; margin-top:16px;">Voltar ao perfil</a>
      <?php else: ?>
        <?php if ($erro): ?>
          <p class="form-error" style="margin-bottom:16px;"><?= htmlspecialchars($erro) ?></p>
        <?php endif; ?>

        <form method="POST">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
          <div class="form-grid">
            <div class="field light">
              <label for="senha-atual">Senha atual</label>
              <div class="senha-wrap">
                <input type="password" id="senha-atual" name="senha_atual" placeholder="********" autocomplete="current-password" required>
                <button type="button" class="senha-olho" data-alvo="senha-atual" aria-label="Mostrar senha">&#128065;</button>
              </div>
            </div>
            <div class="field light">
              <label for="senha-nova">Nova senha</label>
              <div class="senha-wrap">
                <input type="password" id="senha-nova" name="senha_nova" placeholder="********" autocomplete="new-password" required>
                <button type="button" class="senha-olho" data-alvo="senha-nova" aria-label="Mostrar senha">&#128065;</button>
              </div>
            </div>
            <div class="field light">
              <label for="senha-confirmar">Confirmar nova senha</label>
              <div class="senha-wrap">
                <input type="password" id="senha-confirmar" name="senha_confirmar" placeholder="********" autocomplete="new-password" required>
                <button type="button" class="senha-olho" data-alvo="senha-confirmar" aria-label="Mostrar senha">&#128065;</button>
              </div>
            </div>
          </div>
          <p class="form-note">Mínimo 8 caracteres, 1 letra maiúscula e 1 número. A nova senha precisa ser diferente da atual.</p>
          <button type="submit" class="submit-btn">Salvar nova senha</button>
        </form>
      <?php endif; ?>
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
