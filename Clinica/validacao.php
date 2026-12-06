<?php
// Validações compartilhadas (senha e agendamento).

function erroPoliticaSenha(string $senha): ?string
{
    if (strlen($senha) < 8 || !preg_match('/[A-Z]/', $senha) || !preg_match('/[0-9]/', $senha)) {
        return 'A senha precisa ter pelo menos 8 caracteres, 1 letra maiúscula e 1 número.';
    }
    return null;
}

// Expediente publicado: seg–sex 8h–18h, sábado 8h–12h, domingo fechado.
function validarAgendamento(string $data, string $horario, ?DateTimeImmutable $agora = null): ?string
{
    $agora = $agora ?? new DateTimeImmutable('now');

    $dataObj = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
    if (!$dataObj || $dataObj->format('Y-m-d') !== $data) {
        return 'Data inválida.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $horario)) {
        return 'Horário inválido.';
    }

    $quando = new DateTimeImmutable($data . ' ' . $horario . ':00');
    if ($quando <= $agora) {
        return 'Escolha uma data e um horário futuros.';
    }
    if ($quando > $agora->modify('+90 days')) {
        return 'Só é possível agendar com até 90 dias de antecedência.';
    }

    $diaSemana = (int) $dataObj->format('N'); // 1=seg ... 7=dom
    $minutos = ((int) substr($horario, 0, 2)) * 60 + (int) substr($horario, 3, 2);

    if ($diaSemana === 7) {
        return 'Não atendemos aos domingos. Escolha de segunda a sábado.';
    }
    if ($diaSemana === 6) {
        if ($minutos < 8 * 60 || $minutos >= 12 * 60) {
            return 'Aos sábados atendemos das 8h às 12h.';
        }
    } else {
        if ($minutos < 8 * 60 || $minutos >= 18 * 60) {
            return 'De segunda a sexta atendemos das 8h às 18h.';
        }
    }

    return null;
}
