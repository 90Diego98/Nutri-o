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
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Autenticação em duas etapas - Raiz&Nutriente</title>
  <link rel="stylesheet" href="estiloa.css">
</head>
<body>
  <a href="admin.php" class="btn">← Voltar ao painel</a>

  <div class="login-box" style="max-width:560px;">
    <h2>Autenticação em duas etapas (2FA)</h2>

    <?php if (!$migracaoOk): ?>
      <p style="color:#ff4d4d;">Falta rodar a migração do banco (migracao-fase0-fase1.sql) para ativar o 2FA.</p>

    <?php elseif ($codigosNovos): ?>
      <p style="color:#ffd600;">2FA ativo! Guarde estes códigos de recuperação em um lugar seguro. Cada um funciona uma única vez, caso você perca o celular:</p>
      <ul>
        <?php foreach ($codigosNovos as $c): ?>
          <li><code><?= htmlspecialchars($c) ?></code></li>
        <?php endforeach; ?>
      </ul>
      <a href="admin.php" class="btn">Voltar ao painel</a>

    <?php elseif ($ativo): ?>
      <p>O 2FA está <strong>ativo</strong> para a sua conta de administrador. No próximo login, o site vai pedir o código do aplicativo autenticador.</p>
      <?php if ($erro): ?><p style="color:#ff4d4d;"><?= htmlspecialchars($erro) ?></p><?php endif; ?>

      <form method="POST" style="margin-bottom:24px;">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="acao" value="novos_codigos">
        <label>Código do autenticador (para gerar novos códigos de recuperação)</label>
        <input type="text" name="codigo" inputmode="numeric" autocomplete="one-time-code" required>
        <button type="submit" class="btn">Gerar novos códigos</button>
      </form>

      <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="acao" value="desativar">
        <label>Código do autenticador ou de recuperação (para desativar)</label>
        <input type="text" name="codigo" autocomplete="one-time-code" required>
        <button type="submit" class="btn">Desativar 2FA</button>
      </form>

    <?php else: ?>
      <p>1. Abra um aplicativo autenticador (Google Authenticator, Authy etc.) e adicione uma conta com esta chave:</p>
      <p><code style="word-break:break-all;"><?= htmlspecialchars($segredoTemp) ?></code></p>
      <p>Ou use este link no celular: <a href="<?= htmlspecialchars(totpUrl($segredoTemp, (string) $eu['email'])) ?>">adicionar ao autenticador</a></p>
      <p>2. Digite o código de 6 números que o aplicativo mostrar:</p>
      <?php if ($erro): ?><p style="color:#ff4d4d;"><?= htmlspecialchars($erro) ?></p><?php endif; ?>
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="acao" value="ativar">
        <label>Código de 6 números</label>
        <input type="text" name="codigo" inputmode="numeric" autocomplete="one-time-code" required>
        <button type="submit" class="btn">Ativar 2FA</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
