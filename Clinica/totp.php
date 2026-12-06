<?php
// TOTP (RFC 6238) em PHP puro — usado no 2FA do administrador.
// Compatível com Google Authenticator, Authy e similares.

function totpBase32Encode(string $bin): string
{
    $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $saida = '';
    foreach (str_split($bits, 5) as $grupo) {
        $saida .= $alfabeto[bindec(str_pad($grupo, 5, '0', STR_PAD_RIGHT))];
    }
    return $saida;
}

function totpBase32Decode(string $b32): string
{
    $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) {
        $bits .= str_pad(decbin(strpos($alfabeto, $c)), 5, '0', STR_PAD_LEFT);
    }
    $saida = '';
    foreach (str_split($bits, 8) as $grupo) {
        if (strlen($grupo) === 8) $saida .= chr(bindec($grupo));
    }
    return $saida;
}

function totpCodigo(string $segredoBase32, ?int $timestamp = null): string
{
    $timestamp = $timestamp ?? time();
    $contador = intdiv($timestamp, 30);
    $binContador = pack('J', $contador); // 64 bits big-endian
    $hash = hash_hmac('sha1', $binContador, totpBase32Decode($segredoBase32), true);
    $offset = ord($hash[19]) & 0x0F;
    $valor = ((ord($hash[$offset]) & 0x7F) << 24)
        | ((ord($hash[$offset + 1]) & 0xFF) << 16)
        | ((ord($hash[$offset + 2]) & 0xFF) << 8)
        | (ord($hash[$offset + 3]) & 0xFF);
    return str_pad((string) ($valor % 1000000), 6, '0', STR_PAD_LEFT);
}

function totpVerificar(string $segredoBase32, string $codigo, ?int $timestamp = null): bool
{
    $codigo = preg_replace('/\D/', '', $codigo);
    if (strlen($codigo) !== 6) return false;
    $timestamp = $timestamp ?? time();
    foreach ([-30, 0, 30] as $delta) {
        if (hash_equals(totpCodigo($segredoBase32, $timestamp + $delta), $codigo)) {
            return true;
        }
    }
    return false;
}

function totpGerarSegredo(): string
{
    return totpBase32Encode(random_bytes(20));
}

function totpUrl(string $segredoBase32, string $conta): string
{
    return 'otpauth://totp/Raiz%26Nutriente:' . urlencode($conta)
        . '?secret=' . $segredoBase32 . '&issuer=Raiz%26Nutriente&digits=6&period=30';
}

// Códigos de recuperação: retorna [códigos em texto, hashes para guardar].
function totpGerarBackupCodes(): array
{
    $codigos = [];
    $hashes = [];
    for ($i = 0; $i < 8; $i++) {
        $codigo = strtoupper(bin2hex(random_bytes(4)));
        $codigos[] = substr($codigo, 0, 4) . '-' . substr($codigo, 4, 4);
        $hashes[] = hash('sha256', str_replace('-', '', $codigo));
    }
    return [$codigos, $hashes];
}

// Confere um código de recuperação; se válido, remove o hash usado
// do array (por referência) para não ser reutilizado.
function totpUsarBackupCode(array &$hashes, string $codigo): bool
{
    $limpo = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo));
    if (strlen($limpo) !== 8) return false;
    $hash = hash('sha256', $limpo);
    foreach ($hashes as $i => $h) {
        if (hash_equals((string) $h, $hash)) {
            unset($hashes[$i]);
            $hashes = array_values($hashes);
            return true;
        }
    }
    return false;
}
