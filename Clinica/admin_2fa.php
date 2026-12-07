<?php
require_once 'config.php';
require_once 'totp.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: entrar.php?voltar=admin_2fa.php');
    exit;
}
$stmt = $pdo->prepare('SELECT nome, email, is_admin FROM usuarios WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$eu = $stmt->fetch();
if (!$eu || empty($eu['is_admin'])) {
    http_response_code(403);
    exit('Acesso negado.');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];

$migracaoOk = colunaExiste($pdo, 'usuarios', 'totp_ativo');
$erro = '';
$codigosNovos = null;
$ativo = false;
$segredoAtual = '';

if ($migracaoOk) {
    $stmt = $pdo->prepare('SELECT totp_secret, totp_ativo, totp_backup FROM usuarios WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $dados = $stmt->fetch();
    $ativo = !empty($dados['totp_ativo']);
    $segredoAtual = (string) ($dados['totp_secret'] ?? '');
}

if ($migracaoOk && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $erro = 'Sessão expirada. Tente de novo.';
    } elseif (($_POST['acao'] ?? '') === 'ativar') {
        $segredo = (string) ($_SESSION['totp_temp_secret'] ?? '');
        $codigo = (string) ($_POST['codigo'] ?? '');
        if ($segredo === '' || !totpVerificar($segredo, $codigo)) {
            $erro = 'Código inválido. Confira o aplicativo autenticador e tente de novo.';
        } else {
            [$codigosNovos, $hashes] = totpGerarBackupCodes();
            $pdo->prepare('UPDATE usuarios SET totp_secret = ?, totp_ativo = 1, totp_backup = ? WHERE id = ?')
                ->execute([$segredo, json_encode($hashes), $_SESSION['user_id']]);
            unset($_SESSION['totp_temp_secret']);
            $ativo = true;
        }
    } elseif (($_POST['acao'] ?? '') === 'desativar') {
        $codigo = (string) ($_POST['codigo'] ?? '');
        $hashes = json_decode((string) ($dados['totp_backup'] ?? '[]'), true) ?: [];
        $ok = totpVerificar($segredoAtual, $codigo) || totpUsarBackupCode($hashes, $codigo);
        if (!$ok) {
            $erro = 'Código inválido para desativar o 2FA.';
        } else {
            $pdo->prepare('UPDATE usuarios SET totp_secret = NULL, totp_ativo = 0, totp_backup = NULL WHERE id = ?')
                ->execute([$_SESSION['user_id']]);
            $ativo = false;
        }
    } elseif (($_POST['acao'] ?? '') === 'novos_codigos') {
        $codigo = (string) ($_POST['codigo'] ?? '');
        if (!totpVerificar($segredoAtual, $codigo)) {
            $erro = 'Código inválido para gerar novos códigos de recuperação.';
        } else {
            [$codigosNovos, $hashes] = totpGerarBackupCodes();
            $pdo->prepare('UPDATE usuarios SET totp_backup = ? WHERE id = ?')
                ->execute([json_encode($hashes), $_SESSION['user_id']]);
        }
    }
}

$segredoTemp = '';
if ($migracaoOk && !$ativo) {
    if (empty($_SESSION['totp_temp_secret'])) {
        $_SESSION['totp_temp_secret'] = totpGerarSegredo();
    }
    $segredoTemp = (string) $_SESSION['totp_temp_secret'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Autenticação em duas etapas | Raiz&Nutriente</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="estiloa.css">
<script>document.documentElement.dataset.theme = localStorage.getItem('tema') || 'dark';</script>
</head>
<body data-page="admin-2fa">

<div id="site-header"></div>

<section class="section">
  <div class="wrap" style="max-width:560px;">

    <a href="admin.php" class="btn-secondary" style="margin-bottom:28px; display:inline-block;">&larr; Voltar ao painel</a>

    <div class="payment-method-box">
      <h2 style="font-family:var(--serif); font-weight:800; font-size:1.5rem; margin-bottom:6px;">Autenticação em duas etapas (2FA)</h2>

      <?php if (!$migracaoOk): ?>
        <p class="form-error">Falta rodar a migração do banco (migracao-fase0-fase1.sql) para ativar o 2FA.</p>

      <?php elseif ($codigosNovos): ?>
        <p style="color:#ffd600; font-weight:600;">2FA ativo! Guarde estes códigos de recuperação em um lugar seguro. Cada um funciona uma única vez, caso você perca o celular:</p>
        <ul style="margin:16px 0; padding-left:20px;">
          <?php foreach ($codigosNovos as $c): ?>
            <li><code><?= htmlspecialchars($c) ?></code></li>
          <?php endforeach; ?>
        </ul>
        <a href="admin.php" class="submit-btn" style="display:inline-block; text-align:center; text-decoration:none;">Voltar ao painel</a>

      <?php elseif ($ativo): ?>
        <p class="form-note" style="margin-bottom:16px;">O 2FA está <strong>ativo</strong> para a sua conta de administrador. No próximo login, o site vai pedir o código do aplicativo autenticador.</p>
        <?php if ($erro): ?><p class="form-error" style="margin-bottom:16px;"><?= htmlspecialchars($erro) ?></p><?php endif; ?>

        <form method="POST" style="margin-bottom:28px;">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
          <input type="hidden" name="acao" value="novos_codigos">
          <div class="form-grid">
            <div class="field light">
              <label for="codigo-novos">Código do autenticador (para gerar novos códigos de recuperação)</label>
              <input type="text" id="codigo-novos" name="codigo" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" required>
            </div>
          </div>
          <button type="submit" class="submit-btn">Gerar novos códigos</button>
        </form>

        <form method="POST">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
          <input type="hidden" name="acao" value="desativar">
          <div class="form-grid">
            <div class="field light">
              <label for="codigo-desativar">Código do autenticador ou de recuperação (para desativar)</label>
              <input type="text" id="codigo-desativar" name="codigo" autocomplete="one-time-code" placeholder="000000" required>
            </div>
          </div>
          <button type="submit" class="submit-btn">Desativar 2FA</button>
        </form>

      <?php else: ?>
        <p class="form-note" style="margin-bottom:16px;">1. Abra um aplicativo autenticador (Google Authenticator, Authy etc.) e adicione uma conta com esta chave:</p>
        <p><code style="word-break:break-all;"><?= htmlspecialchars($segredoTemp) ?></code></p>
        <p class="form-note">Ou use este link no celular: <a href="<?= htmlspecialchars(totpUrl($segredoTemp, (string) $eu['email'])) ?>">adicionar ao autenticador</a></p>
        <p class="form-note" style="margin:16px 0;">2. Digite o código de 6 números que o aplicativo mostrar:</p>
        <?php if ($erro): ?><p class="form-error" style="margin-bottom:16px;"><?= htmlspecialchars($erro) ?></p><?php endif; ?>
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
          <input type="hidden" name="acao" value="ativar">
          <div class="form-grid">
            <div class="field light">
              <label for="codigo-ativar">Código de 6 números</label>
              <input type="text" id="codigo-ativar" name="codigo" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" required>
            </div>
          </div>
          <button type="submit" class="submit-btn">Ativar 2FA</button>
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
