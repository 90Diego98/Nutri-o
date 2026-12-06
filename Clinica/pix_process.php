<?php
require_once 'config.php';
require_once 'precos.php';
require_once 'pix_lib.php';
header('Content-Type: application/json');

// O navegador manda só a escolha (plano, produtos ou valor de consulta
// combinado). O preço é calculado aqui, no servidor.
$pedido = calcularPedido($pdo, pedidoDoPost());
if (!$pedido['ok']) {
    echo json_encode(['ok' => false, 'msg' => $pedido['msg']]);
    exit;
}

$txid = gerarTxid();
$usuarioId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

try {
    registrarPagamento($pdo, $usuarioId, $pedido, 'pix', $txid);
} catch (PDOException $e) {
    error_log('pix_process: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Não foi possível gerar o Pix agora. Tente de novo em instantes.']);
    exit;
}

$payload = montarPayloadPix(
    (string) cfg('PIX_CHAVE', '+5517988153348'),
    (string) cfg('PIX_NOME', 'DIEGO GOMES'),
    (string) cfg('PIX_CIDADE', 'SAO JOSE DO RIO PRETO'),
    $pedido['total_centavos'],
    $txid
);

echo json_encode([
    'ok' => true,
    'payload' => $payload,
    'valor_formatado' => formatarReais($pedido['total_centavos']),
    'descricao' => $pedido['descricao'],
    'txid' => $txid,
]);
