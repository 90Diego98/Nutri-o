<?php
require_once 'config.php';

// Webhook do Mercado Pago: confirma o pagamento no servidor e só
// então marca como pago (e baixa o estoque uma única vez).
http_response_code(200);

$token = cfg('MERCADO_PAGO_ACCESS_TOKEN');
if (!$token) exit;

$corpo = json_decode((string) file_get_contents('php://input'), true);
$pagamentoId = $corpo['data']['id'] ?? ($_GET['data_id'] ?? null);
if (!$pagamentoId) exit;

$ch = curl_init('https://api.mercadopago.com/v1/payments/' . urlencode((string) $pagamentoId));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
    CURLOPT_TIMEOUT => 20,
]);
$resposta = curl_exec($ch);
curl_close($ch);

$pagamento = json_decode((string) $resposta, true);
if (!$pagamento || ($pagamento['status'] ?? '') !== 'approved') exit;

$txid = (string) ($pagamento['external_reference'] ?? '');
if ($txid === '') exit;

$cartaoFinal = $pagamento['card']['last_four_digits'] ?? null;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "UPDATE pagamentos SET status = 'pago', cartao_final = ? WHERE txid = ? AND status = 'pendente'"
    );
    $stmt->execute([$cartaoFinal, $txid]);

    if ($stmt->rowCount() > 0 && colunaExiste($pdo, 'pagamento_itens', 'produto_id')) {
        $stmt = $pdo->prepare('SELECT id FROM pagamentos WHERE txid = ?');
        $stmt->execute([$txid]);
        $id = (int) $stmt->fetchColumn();

        $itens = $pdo->prepare('SELECT produto_id, quantidade FROM pagamento_itens WHERE pagamento_id = ? AND produto_id IS NOT NULL');
        $itens->execute([$id]);
        foreach ($itens->fetchAll() as $item) {
            $pdo->prepare('UPDATE produtos SET estoque = GREATEST(estoque - ?, 0) WHERE id = ?')
                ->execute([(int) $item['quantidade'], (int) $item['produto_id']]);
        }
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('webhook_mp: ' . $e->getMessage());
}
