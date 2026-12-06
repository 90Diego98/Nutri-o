<?php
// Geração do payload Pix (Copia e Cola) no padrão do Banco Central.

function pixCrc16(string $str): string
{
    $crc = 0xFFFF;
    for ($i = 0; $i < strlen($str); $i++) {
        $crc ^= (ord($str[$i]) << 8);
        for ($j = 0; $j < 8; $j++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

function pixTlv(string $id, string $value): string
{
    return $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
}

function montarPayloadPix(string $pixKey, string $merchantName, string $merchantCity, int $amountCentavos, string $txid): string
{
    $merchantAccount = pixTlv('00', 'br.gov.bcb.pix') . pixTlv('01', $pixKey);

    $payload = pixTlv('00', '01')
        . pixTlv('26', $merchantAccount)
        . pixTlv('52', '0000')
        . pixTlv('53', '986');

    if ($amountCentavos > 0) {
        $payload .= pixTlv('54', number_format($amountCentavos / 100, 2, '.', ''));
    }

    $payload .= pixTlv('58', 'BR')
        . pixTlv('59', substr($merchantName, 0, 25))
        . pixTlv('60', substr($merchantCity, 0, 15))
        . pixTlv('62', pixTlv('05', substr($txid, 0, 25)));

    $payload .= '6304';
    return $payload . pixCrc16($payload);
}

function gerarTxid(): string
{
    return 'RN' . strtoupper(bin2hex(random_bytes(8)));
}
