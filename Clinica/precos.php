<?php
// Preços e cálculo de pedidos — SOMENTE no servidor.
// O navegador envia apenas o que a pessoa escolheu (plano, produtos
// com quantidade, ou valor de consulta combinado). Preço de plano e
// de produto nunca vem do navegador.

const PLANOS = [
    'mensal'     => ['nome' => 'Plano Mensal',     'preco_centavos' => 22000],
    'trimestral' => ['nome' => 'Plano Trimestral', 'preco_centavos' => 48000],
    'anual'      => ['nome' => 'Plano Anual',      'preco_centavos' => 129000],
];

const CONSULTA_MIN_CENTAVOS = 100;      // R$ 1,00
const CONSULTA_MAX_CENTAVOS = 1000000;  // R$ 10.000,00

function formatarReais(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}

// $pedido: ['tipo' => 'plano'|'produtos'|'consulta', ...]
// Retorna: ['ok'=>bool, 'msg'=>string, 'total_centavos'=>int,
//           'descricao'=>string, 'item_tipo'=>string, 'item_id'=>string,
//           'itens'=>[['produto_id'=>int,'nome'=>string,'preco_centavos'=>int,'qtd'=>int]]]
function calcularPedido(PDO $pdo, array $pedido): array
{
    $tipo = (string) ($pedido['tipo'] ?? '');

    if ($tipo === 'plano') {
        $id = (string) ($pedido['plano_id'] ?? '');
        if (!isset(PLANOS[$id])) {
            return ['ok' => false, 'msg' => 'Plano inválido.'];
        }
        $plano = PLANOS[$id];
        return [
            'ok' => true,
            'total_centavos' => $plano['preco_centavos'],
            'descricao' => $plano['nome'],
            'item_tipo' => 'plano',
            'item_id' => $id,
            'itens' => [],
        ];
    }

    if ($tipo === 'consulta') {
        // Valor combinado com a nutricionista: a pessoa informa, o
        // servidor valida a faixa e registra como consulta (não libera
        // plano automaticamente).
        $centavos = (int) round(((float) ($pedido['valor'] ?? 0)) * 100);
        if ($centavos < CONSULTA_MIN_CENTAVOS || $centavos > CONSULTA_MAX_CENTAVOS) {
            return ['ok' => false, 'msg' => 'Informe um valor de consulta válido.'];
        }
        return [
            'ok' => true,
            'total_centavos' => $centavos,
            'descricao' => 'Consulta (valor combinado)',
            'item_tipo' => 'consulta',
            'item_id' => '',
            'itens' => [],
        ];
    }

    if ($tipo === 'produtos') {
        $brutos = $pedido['itens'] ?? [];
        if (!is_array($brutos) || count($brutos) === 0) {
            return ['ok' => false, 'msg' => 'Nenhum produto selecionado.'];
        }
        if (count($brutos) > 50) {
            return ['ok' => false, 'msg' => 'Pedido com itens demais.'];
        }

        // Junta quantidades por produto (o navegador manda só id + qtd).
        $quantidades = [];
        foreach ($brutos as $item) {
            $pid = (int) ($item['id'] ?? $item['produto_id'] ?? 0);
            $qtd = (int) ($item['qtd'] ?? $item['quantidade'] ?? 0);
            if ($pid <= 0 || $qtd <= 0 || $qtd > 99) {
                return ['ok' => false, 'msg' => 'Item do pedido inválido.'];
            }
            $quantidades[$pid] = ($quantidades[$pid] ?? 0) + $qtd;
        }

        $ids = array_keys($quantidades);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, nome, preco, estoque FROM produtos WHERE id IN ($marcas) AND ativo = 1"
        );
        $stmt->execute($ids);
        $produtos = [];
        foreach ($stmt->fetchAll() as $p) {
            $produtos[(int) $p['id']] = $p;
        }

        $itens = [];
        $total = 0;
        $nomes = [];
        foreach ($quantidades as $pid => $qtd) {
            if (!isset($produtos[$pid])) {
                return ['ok' => false, 'msg' => 'Um dos produtos não está mais disponível.'];
            }
            $p = $produtos[$pid];
            if ($qtd > (int) $p['estoque']) {
                return ['ok' => false, 'msg' => 'Estoque insuficiente para "' . $p['nome'] . '".'];
            }
            $precoCentavos = (int) round(((float) $p['preco']) * 100);
            if ($precoCentavos <= 0) {
                return ['ok' => false, 'msg' => 'Produto com preço inválido: "' . $p['nome'] . '".'];
            }
            $itens[] = [
                'produto_id' => $pid,
                'nome' => (string) $p['nome'],
                'preco_centavos' => $precoCentavos,
                'qtd' => $qtd,
            ];
            $total += $precoCentavos * $qtd;
            $nomes[] = $qtd . 'x ' . $p['nome'];
        }

        return [
            'ok' => true,
            'total_centavos' => $total,
            'descricao' => 'Loja: ' . implode(', ', $nomes),
            'item_tipo' => 'produto',
            'item_id' => count($itens) === 1 ? (string) $itens[0]['produto_id'] : '',
            'itens' => $itens,
        ];
    }

    return ['ok' => false, 'msg' => 'Tipo de pedido inválido.'];
}

// Grava o pagamento (pendente) e os itens com os preços do servidor.
// Funciona mesmo se a migração ainda não criou as colunas novas.
function registrarPagamento(PDO $pdo, ?int $usuarioId, array $pedido, string $forma, string $txid): int
{
    $valor = $pedido['total_centavos'] / 100;

    if (colunaExiste($pdo, 'pagamentos', 'descricao')) {
        $stmt = $pdo->prepare(
            'INSERT INTO pagamentos (usuario_id, valor, txid, status, forma, descricao, item_tipo, item_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $usuarioId, $valor, $txid, 'pendente', $forma,
            substr((string) $pedido['descricao'], 0, 255),
            (string) $pedido['item_tipo'],
            (string) $pedido['item_id'],
        ]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO pagamentos (usuario_id, valor, txid, status, forma) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $valor, $txid, 'pendente', $forma]);
    }

    $pagamentoId = (int) $pdo->lastInsertId();

    if (!empty($pedido['itens'])) {
        $comProdutoId = colunaExiste($pdo, 'pagamento_itens', 'produto_id');
        foreach ($pedido['itens'] as $item) {
            $preco = $item['preco_centavos'] / 100;
            if ($comProdutoId) {
                $pdo->prepare(
                    'INSERT INTO pagamento_itens (pagamento_id, produto_id, produto_nome, preco, quantidade)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$pagamentoId, $item['produto_id'], $item['nome'], $preco, $item['qtd']]);
            } else {
                $pdo->prepare(
                    'INSERT INTO pagamento_itens (pagamento_id, produto_nome, preco, quantidade)
                     VALUES (?, ?, ?, ?)'
                )->execute([$pagamentoId, $item['nome'], $preco, $item['qtd']]);
            }
        }
    }

    return $pagamentoId;
}

// Lê o pedido enviado pelo navegador (nunca lê preço de plano/produto).
function pedidoDoPost(): array
{
    $tipo = (string) ($_POST['tipo'] ?? '');
    if ($tipo === 'plano') {
        return ['tipo' => 'plano', 'plano_id' => (string) ($_POST['plano_id'] ?? '')];
    }
    if ($tipo === 'consulta') {
        return ['tipo' => 'consulta', 'valor' => $_POST['valor'] ?? 0];
    }
    if ($tipo === 'produtos') {
        $itens = json_decode((string) ($_POST['itens'] ?? '[]'), true);
        return ['tipo' => 'produtos', 'itens' => is_array($itens) ? $itens : []];
    }
    return ['tipo' => $tipo];
}
