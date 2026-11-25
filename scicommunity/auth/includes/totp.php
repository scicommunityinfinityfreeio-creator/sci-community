<?php
/**
 * Time-based one-time passwords (TOTP, RFC 6238) for two-step sign-in.
 * Works with Google Authenticator, Microsoft Authenticator, Authy and similar apps.
 * No external library: HMAC-SHA1 from PHP's hash extension, Base32 written here.
 */

const TOTP_DIGITS = 6;
const TOTP_PERIOD = 30;     // seconds per code
const TOTP_WINDOW = 1;      // accept one step before/after to allow for clock drift

function base32_encode(string $bin): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alphabet[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
    }
    return $out;
}

function base32_decode(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) {
        $bits .= str_pad(decbin(strpos($alphabet, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

/** New random secret (160 bits, the size RFC 4226 recommends), Base32 encoded. */
function totp_new_secret(): string
{
    return base32_encode(random_bytes(20));
}

function hotp(string $secretBin, int $counter, int $digits = TOTP_DIGITS): string
{
    $msg  = pack('N2', ($counter >> 32) & 0xFFFFFFFF, $counter & 0xFFFFFFFF);
    $hash = hash_hmac('sha1', $msg, $secretBin, true);
    $off  = ord($hash[19]) & 0x0F;
    $num  = ((ord($hash[$off]) & 0x7F) << 24) | (ord($hash[$off + 1]) << 16)
          | (ord($hash[$off + 2]) << 8) | ord($hash[$off + 3]);
    return str_pad((string) ($num % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
}

/**
 * Checks a 6-digit code. Returns the matching time step, or null.
 * The caller stores the step so the same code cannot be used twice (replay protection).
 */
function totp_verify(string $secretB32, string $code, ?int $lastUsedStep = null, ?int $now = null): ?int
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== TOTP_DIGITS) {
        return null;
    }
    $secret = base32_decode($secretB32);
    $step   = intdiv($now ?? time(), TOTP_PERIOD);
    for ($i = -TOTP_WINDOW; $i <= TOTP_WINDOW; $i++) {
        $s = $step + $i;
        if ($lastUsedStep !== null && $s <= $lastUsedStep) {
            continue;   // already used (or older)
        }
        if (hash_equals(hotp($secret, $s), $code)) {
            return $s;
        }
    }
    return null;
}

/** Link the authenticator app reads from the QR code. */
function totp_uri(string $account, string $secretB32, string $issuer = 'SCI Community'): string
{
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
        . '?secret=' . $secretB32 . '&issuer=' . rawurlencode($issuer)
        . '&digits=' . TOTP_DIGITS . '&period=' . TOTP_PERIOD;
}

/** Eight one-time recovery codes like 7F3K-Q9WD (shown once, stored only as hashes). */
function make_recovery_codes(int $count = 8): array
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no 0/O or 1/I to avoid confusion
    $codes = [];
    for ($n = 0; $n < $count; $n++) {
        $c = '';
        for ($i = 0; $i < 8; $i++) {
            $c .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $codes[] = substr($c, 0, 4) . '-' . substr($c, 4);
    }
    return $codes;
}
