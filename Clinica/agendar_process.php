<?php
require_once 'config.php';
require_once 'validacao.php';
header('Content-Type: application/json');

$nome     = trim($_POST['nome'] ?? '');
$telefone = trim($_POST['telefone'] ?? '');
$email    = trim($_POST['email'] ?? '');
$tipo     = trim($_POST['tipo'] ?? '');
$formato  = trim($_POST['formato'] ?? '');
$data     = trim($_POST['data'] ?? '');
$horario  = trim($_POST['horario'] ?? '');
$obs      = trim($_POST['obs'] ?? '');

if (!$nome || !$telefone || !$email || !$tipo || !$formato || !$data || !$horario) {
    echo json_encode(['ok' => false, 'msg' => 'Preencha todos os campos obrigatórios.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'msg' => 'E-mail inválido.']);
    exit;
}
if (!in_array($tipo, ['Primeira consulta', 'Retorno', 'Pacote mensal'], true)
    || !in_array($formato, ['Presencial', 'Online'], true)) {
    echo json_encode(['ok' => false, 'msg' => 'Tipo ou formato de atendimento inválido.']);
    exit;
}
if (mb_strlen($nome) > 150 || mb_strlen($telefone) > 30 || mb_strlen($obs) > 1000) {
    echo json_encode(['ok' => false, 'msg' => 'Algum campo está longo demais. Confira e tente de novo.']);
    exit;
}

// Validação de data/horário no servidor (expediente, passado, 90 dias).
if ($erro = validarAgendamento($data, $horario)) {
    echo json_encode(['ok' => false, 'msg' => $erro]);
    exit;
}

$usuarioId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

try {
    if (colunaExiste($pdo, 'agendamentos', 'sala_token')) {
        // Consulta online já nasce com uma sala de token aleatório.
        $salaToken = $formato === 'Online' ? 'rn-' . bin2hex(random_bytes(16)) : null;
        $stmt = $pdo->prepare(
            'INSERT INTO agendamentos (usuario_id, nome, telefone, email, tipo, formato, data_consulta, horario, observacoes, sala_token)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $nome, $telefone, $email, $tipo, $formato, $data, $horario, $obs, $salaToken]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO agendamentos (usuario_id, nome, telefone, email, tipo, formato, data_consulta, horario, observacoes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $nome, $telefone, $email, $tipo, $formato, $data, $horario, $obs]);
    }
} catch (PDOException $e) {
    error_log('agendar_process: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Não foi possível registrar o agendamento agora. Tente de novo em instantes.']);
    exit;
}

echo json_encode(['ok' => true, 'msg' => 'Solicitação recebida! Entraremos em contato em breve para confirmar o horário.']);
