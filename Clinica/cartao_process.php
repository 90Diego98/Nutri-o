<?php
require_once 'config.php';
require_once 'precos.php';
require_once 'pix_lib.php';
header('Content-Type: application/json');

// Cartão de crédito SOMENTE via gateway (Mercado Pago Checkout Pro).
// Nenhum dado de cartão passa por este site.
$token = cfg('MERCADO_PAGO_ACCESS_TOKEN');
if (!$token) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'msg' => 'O pagamento por cartão ainda não está ativo. Use o Pix ou fale com a clínica.',
    ]);
    exit;
}

$pedido = calcularPedido($pdo, pedidoDoPost());
if (!$pedido['ok']) {
    echo json_encode(['ok' => false, 'msg' => $pedido['msg']]);
    exit;
}

$txid = gerarTxid();
$usuarioId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

try {
    registrarPagamento($pdo, $usuarioId, $pedido, 'cartao', $txid);
} catch (PDOException $e) {
    error_log('cartao_process: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Não foi possível iniciar o pagamento agora.']);
    exit;
}

$preferencia = [
    'items' => [[
        'title' => substr($pedido['descricao'], 0, 120),
        'quantity' => 1,
        'currency_id' => 'BRL',
        'unit_price' => $pedido['total_centavos'] / 100,
    ]],
    'external_reference' => $txid,
    'back_urls' => [
        'success' => SITE_URL . '/perfil.php?pagamento=aprovado',
        'failure' => SITE_URL . '/perfil.php?pagamento=recusado',
        'pending' => SITE_URL . '/perfil.php?pagamento=pendente',
    ],
    'auto_return' => 'approved',
    'notification_url' => SITE_URL . '/webhook_mp.php',
];

$ch = curl_init('https://api.mercadopago.com/checkout/preferences');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode($preferencia),
    CURLOPT_TIMEOUT => 20,
]);
$resposta = curl_exec($ch);
$codigoHttp = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

$dados = json_decode((string) $resposta, true);
$redirect = $dados['init_point'] ?? ($dados['sandbox_init_point'] ?? null);

if ($codigoHttp >= 400 || !$redirect) {
    error_log('cartao_process Mercado Pago HTTP ' . $codigoHttp . ': ' . (string) $resposta);
    echo json_encode(['ok' => false, 'msg' => 'O gateway recusou o pagamento. Tente o Pix ou fale com a clínica.']);
    exit;
}

echo json_encode(['ok' => true, 'redirect' => $redirect, 'txid' => $txid]);
