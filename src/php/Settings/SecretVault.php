<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Settings;

use Kladero\VeraTag\Domain\Error\CredentialStorageFailure;
use SensitiveParameter;

final readonly class SecretVault
{
    public function configured(): bool
    {
        $encoded = getenv('VERATAG_STORAGE_KEY');
        if ($encoded === false) {
            return false;
        }
        $key = base64_decode($encoded, true);
        return $key !== false && strlen($key) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES;
    }

    private function key(): string
    {
        $encoded = getenv('VERATAG_STORAGE_KEY');
        if ($encoded === false) {
            throw new CredentialStorageFailure('Credential encryption key is not configured.');
        }
        $key = base64_decode($encoded, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new CredentialStorageFailure('Credential encryption key has invalid length or encoding.');
        }
        return $key;
    }

    public function encrypt(#[SensitiveParameter] string $plaintext): string
    {
        $key = $this->key();
        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plaintext, $nonce, $key));
        } catch (\SodiumException | \Random\RandomException $error) {
            throw new CredentialStorageFailure('Credential encryption failed.', 0, $error);
        } finally {
            sodium_memzero($key);
        }
    }

    public function decrypt(#[SensitiveParameter] string $ciphertext): string
    {
        if (!str_starts_with($ciphertext, 'v1:')) {
            throw new CredentialStorageFailure('Unknown credential ciphertext format.');
        }
        $raw = base64_decode(substr($ciphertext, 3), true);
        if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            throw new CredentialStorageFailure('Invalid credential ciphertext.');
        }
        $key = $this->key();
        try {
            $result = sodium_crypto_secretbox_open(
                substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                $key
            );
            if ($result === false) {
                throw new CredentialStorageFailure('Credential authentication failed.');
            }
            return $result;
        } catch (\SodiumException $error) {
            throw new CredentialStorageFailure('Credential decryption failed.', 0, $error);
        } finally {
            sodium_memzero($key);
        }
    }
}
