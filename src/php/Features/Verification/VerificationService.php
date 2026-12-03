<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Verification;

use Doctrine\ORM\EntityManagerInterface;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Persistence\SettingsRepository;

final readonly class VerificationService
{
    public function __construct(private SettingsRepository $settings, private EntityManagerInterface $entityManager)
    {
    }

    public function state(): VerificationFileState
    {
        $token = $this->settings->load()->verificationToken;
        return $token === null
            ? new VerificationFileState(false, '', '')
            : new VerificationFileState(true, $token, '/.well-known/veratag-verify-' . $token . '.txt');
    }

    public function configure(string $token): VerificationFileState
    {
        $token = trim($token);
        if ($token === '') {
            throw new ProtocolViolation('veratag_settings_invalid_verification_file_token');
        }
        if (strlen($token) > 191 || preg_match('/\A[A-Za-z0-9_-]+\z/', $token) !== 1) {
            throw new ProtocolViolation('veratag_settings_invalid_verification_file_token_format');
        }
        $lock = $this->settings->acquireLifecycleLock(5);
        try {
            $current = $this->settings->load()->verificationToken;
            if ($current !== null) {
                if (!hash_equals($current, $token)) {
                    throw new VerificationConflict('veratag_settings_verification_file_already_exists');
                }
                return $this->state();
            }
            $this->entityManager->getConnection()->update('veratag_settings', ['verification_token' => $token], ['id' => 1]);
            return $this->state();
        } finally {
            $lock->release();
        }
    }

    public function remove(): VerificationFileState
    {
        $lock = $this->settings->acquireLifecycleLock(5);
        try {
            $this->entityManager->getConnection()->update('veratag_settings', ['verification_token' => null], ['id' => 1]);
            return $this->state();
        } finally {
            $lock->release();
        }
    }

    public function matches(string $token): bool
    {
        $stored = $this->settings->load()->verificationToken;
        return $stored !== null && hash_equals($stored, $token);
    }
}
