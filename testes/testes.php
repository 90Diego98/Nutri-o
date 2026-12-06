<?php
// Testes rápidos das correções. Rode: php testes/testes.php
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }

$falhas = 0;
function ok(bool $cond, string $nome): void {
    global $falhas;
    echo ($cond ? "PASSOU" : "FALHOU") . "  $nome\n";
    if (!$cond) $falhas++;
}

require __DIR__ . '/../Clinica/precos.php';
require __DIR__ . '/../Clinica/pix_lib.php';
require __DIR__ . '/../Clinica/totp.php';
require __DIR__ . '/../Clinica/validacao.php';

// colunaExiste vive no config.php; aqui, versão de teste (SQLite).
if (!function_exists('colunaExiste')) {
    function colunaExiste(PDO $pdo, string $tabela, string $coluna): bool {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pragma_table_info(?) WHERE name = ?");
        $stmt->execute([$tabela, $coluna]);
        return (int) $stmt->fetchColumn() > 0;
    }
}

// ---- TOTP (vetor RFC 6238: segredo "12345678901234567890", t=59 -> 287082) ----
$segredo = totpBase32Encode('12345678901234567890');
ok(totpCodigo($segredo, 59) === '287082', 'TOTP vetor RFC 6238');
ok(totpVerificar($segredo, '287082', 59), 'TOTP verifica código certo');
ok(!totpVerificar($segredo, '000000', 59), 'TOTP recusa código errado');
[$codigos, $hashes] = totpGerarBackupCodes();
ok(totpUsarBackupCode($hashes, $codigos[0]), 'código de recuperação funciona');
ok(!totpUsarBackupCode($hashes, $codigos[0]), 'código de recuperação não reutiliza');

// ---- Pix: payload termina com o CRC16 do próprio corpo ----
$payload = montarPayloadPix('+5517988153348', 'DIEGO GOMES', 'SAO JOSE DO RIO PRETO', 22000, 'RNTESTE123');
$corpo = substr($payload, 0, -4);
ok(substr($payload, -4) === pixCrc16($corpo), 'Pix CRC16 confere');
ok(str_contains($payload, '220.00'), 'Pix leva o valor certo');
ok(strlen(gerarTxid()) <= 25, 'txid dentro do limite');

// ---- Senha ----
ok(erroPoliticaSenha('curta1A') !== null, 'senha curta recusada');
ok(erroPoliticaSenha('BoaSenha123') === null, 'senha boa aceita');

// ---- Agendamento (2026-12-07 é segunda; 2026-12-13 é domingo) ----
$agora = new DateTimeImmutable('2026-12-06 10:00:00'); // sábado
ok(validarAgendamento('2026-12-07', '09:00', $agora) === null, 'segunda 9h aceito');
ok(validarAgendamento('2026-12-13', '09:00', $agora) !== null, 'domingo recusado');
ok(validarAgendamento('2026-12-12', '13:00', $agora) !== null, 'sábado 13h recusado');
ok(validarAgendamento('2026-12-12', '10:00', $agora) === null, 'sábado 10h aceito');
ok(validarAgendamento('2026-12-05', '09:00', $agora) !== null, 'passado recusado');
ok(validarAgendamento('2027-06-01', '09:00', $agora) !== null, 'mais de 90 dias recusado');
ok(validarAgendamento('2026-12-07', '19:00', $agora) !== null, 'segunda 19h recusado');
ok(validarAgendamento('lixo', '09:00', $agora) !== null, 'data inválida recusada');

// ---- Pedidos com banco de teste ----
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE produtos (id INTEGER PRIMARY KEY, nome TEXT, preco REAL, estoque INTEGER, ativo INTEGER DEFAULT 1)");
$pdo->exec("INSERT INTO produtos (id, nome, preco, estoque) VALUES (1, 'Whey', 129.90, 5), (2, 'Creatina', 59.90, 0)");
$pdo->exec("CREATE TABLE pagamentos (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario_id INTEGER, valor REAL, txid TEXT, status TEXT, forma TEXT, descricao TEXT, item_tipo TEXT, item_id TEXT)");
$pdo->exec("CREATE TABLE pagamento_itens (id INTEGER PRIMARY KEY AUTOINCREMENT, pagamento_id INTEGER, produto_id INTEGER, produto_nome TEXT, preco REAL, quantidade INTEGER)");

$p = calcularPedido($pdo, ['tipo' => 'plano', 'plano_id' => 'trimestral']);
ok($p['ok'] && $p['total_centavos'] === 48000, 'plano trimestral = R$ 480 no servidor');
$p = calcularPedido($pdo, ['tipo' => 'plano', 'plano_id' => 'hackeado']);
ok(!$p['ok'], 'plano inventado recusado');

// Adulteração: navegador manda preco 0.01 — servidor ignora e usa 129.90
$p = calcularPedido($pdo, ['tipo' => 'produtos', 'itens' => [['id' => 1, 'qtd' => 2, 'preco' => 0.01, 'nome' => 'Grátis']]]);
ok($p['ok'] && $p['total_centavos'] === 25980, 'preço adulterado ignorado (2x 129,90)');
ok($p['itens'][0]['nome'] === 'Whey', 'nome do item vem do banco');
$p = calcularPedido($pdo, ['tipo' => 'produtos', 'itens' => [['id' => 2, 'qtd' => 1]]]);
ok(!$p['ok'], 'produto sem estoque recusado');
$p = calcularPedido($pdo, ['tipo' => 'produtos', 'itens' => [['id' => 1, 'qtd' => 99]]]);
ok(!$p['ok'], 'quantidade acima do estoque recusada');
$p = calcularPedido($pdo, ['tipo' => 'produtos', 'itens' => [['id' => 999, 'qtd' => 1]]]);
ok(!$p['ok'], 'produto inexistente recusado');

$p = calcularPedido($pdo, ['tipo' => 'consulta', 'valor' => '150.00']);
ok($p['ok'] && $p['total_centavos'] === 15000 && $p['item_tipo'] === 'consulta', 'consulta com valor combinado');
$p = calcularPedido($pdo, ['tipo' => 'consulta', 'valor' => '0.50']);
ok(!$p['ok'], 'consulta abaixo do mínimo recusada');

// Registro grava descrição e itens com preço do servidor
$p = calcularPedido($pdo, ['tipo' => 'produtos', 'itens' => [['id' => 1, 'qtd' => 1]]]);
$id = registrarPagamento($pdo, 7, $p, 'pix', 'RNTESTE999');
$linha = $pdo->query("SELECT valor, descricao, item_tipo FROM pagamentos WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
ok($linha && (float) $linha['valor'] === 129.90 && $linha['item_tipo'] === 'produto', 'pagamento gravado com valor do servidor');
$item = $pdo->query("SELECT produto_id, preco FROM pagamento_itens WHERE pagamento_id = $id")->fetch(PDO::FETCH_ASSOC);
ok($item && (int) $item['produto_id'] === 1 && (float) $item['preco'] === 129.90, 'item gravado com produto_id e preço do servidor');

echo $falhas === 0 ? "\nTODOS OS TESTES PASSARAM\n" : "\n$falhas TESTE(S) FALHARAM\n";
exit($falhas === 0 ? 0 : 1);
