<?php
require_once 'config.php';
require_once 'precos.php';
header('Content-Type: application/json');

// Resumo do checkout com preços buscados no servidor (sem gravar nada).
$pedido = calcularPedido($pdo, pedidoDoPost());
if (!$pedido['ok']) {
    echo json_encode(['ok' => false, 'msg' => $pedido['msg']]);
    exit;
}

$itens = [];
foreach ($pedido['itens'] as $item) {
    $itens[] = [
        'id' => $item['produto_id'],
        'nome' => $item['nome'],
        'preco_formatado' => formatarReais($item['preco_centavos']),
        'subtotal_formatado' => formatarReais($item['preco_centavos'] * $item['qtd']),
        'qtd' => $item['qtd'],
    ];
}

echo json_encode([
    'ok' => true,
    'itens' => $itens,
    'descricao' => $pedido['descricao'],
    'total_formatado' => formatarReais($pedido['total_centavos']),
]);
