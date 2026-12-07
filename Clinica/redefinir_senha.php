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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Redefinir senha | Raiz&Nutriente</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="estiloa.css">
<script>document.documentElement.dataset.theme = localStorage.getItem('tema') || 'dark';</script>
</head>
<body data-page="redefinir-senha">

<div id="site-header"></div>

<section class="section">
  <div class="wrap" style="max-width:460px;">

    <div class="payment-method-box">
      <h2 style="font-family:var(--serif); font-weight:800; font-size:1.5rem; margin-bottom:6px;">Criar nova senha</h2>

      <?php if ($sucesso): ?>
        <p style="color:#ffd600; font-weight:600;">Senha alterada com sucesso!</p>
        <a href="entrar.php" class="submit-btn" style="display:inline-block; text-align:center; text-decoration:none; margin-top:16px;">Ir para o login</a>

      <?php elseif (!$valido): ?>
        <p class="form-error">Link inválido ou expirado.</p>
        <p class="form-note">Os links de recuperação valem por 1 hora e funcionam uma única vez.</p>
        <a href="esqueci_senha.php" class="submit-btn" style="display:inline-block; text-align:center; text-decoration:none; margin-top:16px;">Pedir novo link</a>

      <?php else: ?>
        <p class="form-note" style="margin-bottom:26px;">Use o olho em cada campo para conferir o que você digitou.</p>
        <?php if ($erro): ?>
          <p class="form-error" style="margin-bottom:16px;"><?= htmlspecialchars($erro) ?></p>
        <?php endif; ?>

        <form method="POST">
          <input type="hidden" name="token" value="<?= htmlspecialchars((string) $token) ?>">
          <div class="form-grid">
            <div class="field light">
              <label for="senha-nova">Nova senha</label>
              <div class="senha-wrap">
                <input type="password" id="senha-nova" name="senha" placeholder="********" autocomplete="new-password" required>
                <button type="button" class="senha-olho" data-alvo="senha-nova" aria-label="Mostrar senha">&#128065;</button>
              </div>
            </div>
            <div class="field light">
              <label for="senha-confirmar">Confirmar nova senha</label>
              <div class="senha-wrap">
                <input type="password" id="senha-confirmar" name="confirmar" placeholder="********" autocomplete="new-password" required>
                <button type="button" class="senha-olho" data-alvo="senha-confirmar" aria-label="Mostrar senha">&#128065;</button>
              </div>
            </div>
          </div>
          <p class="form-note">Mínimo 8 caracteres, 1 letra maiúscula e 1 número.</p>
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
