<?php
// Configuração do site. NENHUMA credencial fica neste arquivo.
// Crie um arquivo config.local.php (veja config.example.php) com as
// credenciais da hospedagem, ou defina as variáveis de ambiente
// DB_HOST, DB_NAME, DB_USER, DB_PASS, SITE_URL, PIX_CHAVE,
// PIX_NOME, PIX_CIDADE, MAIL_FROM e MERCADO_PAGO_ACCESS_TOKEN.

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_start();
}

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

function cfg(string $nome, ?string $padrao = null): ?string
{
    $env = getenv($nome);
    if ($env !== false && $env !== '') return $env;
    if (defined($nome)) return (string) constant($nome);
    return $padrao;
}

define('SITE_URL', rtrim((string) cfg('SITE_URL', 'https://raiz-nutriente.ct.ws'), '/'));

$host = cfg('DB_HOST');
$db   = cfg('DB_NAME');
$user = cfg('DB_USER');
$pass = cfg('DB_PASS');

if (!$host || !$db || !$user || $pass === null) {
    error_log('config.php: credenciais do banco ausentes (config.local.php ou variaveis DB_*).');
    http_response_code(500);
    die('Configuração do servidor incompleta.');
}

$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    error_log('Erro de conexao com o banco: ' . $e->getMessage());
    http_response_code(500);
    die('Erro de conexão com o banco de dados.');
}

// Verifica se uma coluna existe (permite rodar antes/depois da migração).
function colunaExiste(PDO $pdo, string $tabela, string $coluna): bool
{
    static $cache = [];
    $chave = $tabela . '.' . $coluna;
    if (!isset($cache[$chave])) {
        try {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $stmt->execute([$tabela, $coluna]);
            $cache[$chave] = (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            $cache[$chave] = false;
        }
    }
    return $cache[$chave];
}

// ===== Bloqueio de contas banidas (vale para o site inteiro) =====
if (!empty($_SESSION['user_id'])) {
    $q = $pdo->prepare('SELECT banido, motivo_ban, is_admin FROM usuarios WHERE id = ?');
    $q->execute([$_SESSION['user_id']]);
    $conta = $q->fetch();

    // Admin nunca é bloqueado
    if ($conta && (int)$conta['banido'] === 1 && (int)$conta['is_admin'] !== 1) {

        // Único movimento permitido: sair da conta
        if (isset($_GET['sair_banido'])) {
            $_SESSION = [];
            session_destroy();
            header('Location: entrar.php');
            exit;
        }

        $motivo = trim((string)$conta['motivo_ban']);
        if ($motivo === '') $motivo = 'Não informado.';
        $motivo = htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8');

        http_response_code(403);
        ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Conta banida | Raiz&amp;Nutriente</title>
<style>
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;
       background:#16141f;font-family:Arial,sans-serif;color:#fff;padding:20px}
  .ban{max-width:520px;width:100%;background:#1f1d2b;border:3px solid #d9232d;
       border-radius:16px;padding:32px;text-align:center;box-shadow:0 0 30px rgba(217,35,45,.35)}
  .ban h1{margin:0 0 12px;color:#ff4d57;font-size:1.6rem}
  .ban p{margin:8px 0;line-height:1.5}
  .motivo{background:#2a1618;border:1px solid #d9232d;border-radius:10px;padding:14px;margin:16px 0;word-break:break-word}
  .ban a{color:#9a98b0;font-size:.85rem}
</style>
</head>
<body>
  <div class="ban">
    <h1>Você foi banido</h1>
    <p>Sua conta foi bloqueada devido a:</p>
    <div class="motivo"><?= $motivo ?></div>
    <p><a href="?sair_banido=1">Sair da conta</a></p>
  </div>
</body>
</html>
        <?php
        exit;
    }
}
