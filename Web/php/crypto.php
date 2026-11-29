<?php
declare(strict_types=1);

/*
 * crypto.php - Protection 13: encryption at rest (AES-256-GCM).
 *
 * The Contact Number is ENCRYPTED, not hashed, because the system must be
 * able to show it again to its owner. Passwords, answers and OTPs are
 * HASHED because we only ever compare them and never need them back.
 *
 * Stored format: base64( 12-byte random IV | 16-byte auth tag | ciphertext )
 *   - IV (nonce): new random value for every encryption, so the same number
 *     encrypted twice gives different ciphertext.
 *   - Auth tag: GCM detects if anyone changed the stored ciphertext.
 *   - Key: 32 random bytes from config.php (never in the database or Git).
 */

function encryption_key(): string
{
    $key = base64_decode((string)config('encryption_key'), true);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('encryption_key in config.php must be base64 of exactly 32 bytes.');
    }
    return $key;
}

function encrypt_field(string $plaintext): string
{
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ciphertext === false) {
        throw new RuntimeException('Encryption failed.');
    }
    return base64_encode($iv . $tag . $ciphertext);
}

/** Returns null if the value was tampered with or the key is wrong. */
function decrypt_field(string $stored): ?string
{
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) < 29) {
        return null;
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $ciphertext = substr($raw, 28);
    $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? null : $plain;
}
