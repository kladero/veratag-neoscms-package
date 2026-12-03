<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Backend;

use Kladero\VeraTag\Domain\Error\BackendFailure;
use Kladero\VeraTag\Domain\Value\CompatibilityStatus;
use SensitiveParameter;

final readonly class BackendErrorDescriber
{
    public function describe(BackendFailure $error): string
    {
        return $error->getMessage();
    }

    /** @param list<string> $secrets */
    public function unsuccessfulResponse(
        int $status,
        string $statusText,
        #[SensitiveParameter] string $body,
        #[SensitiveParameter] array $secrets
    ): BackendFailure {
        $label = $status > 0 ? trim($status . ' ' . $statusText) : 'Unknown status';
        $message = $this->extractMessage($body);
        if ($message === null) {
            $message = trim(strip_tags($body));
        }
        $message = $this->redact($message, $secrets);
        $label = $this->redact($label, $secrets);
        if ($message === '') {
            $message = 'Request failed with no further details.';
        } else {
            // Limit untrusted response excerpts without splitting UTF-8 characters.
            if (preg_match('/\A.{0,200}/us', $message, $excerpt) !== 1) {
                $message = 'Backend returned error text with invalid UTF-8.';
            } else {
                $message = $excerpt[0];
            }
        }
        return new BackendFailure('(' . $label . ') - ' . $message, $status, null, $this->compatibility($body));
    }

    private function compatibility(string $body): ?CompatibilityStatus
    {
        $decoded = json_decode($body, false, 128);
        return match ($decoded instanceof \stdClass ? ($decoded->status ?? null) : null) {
            'CMS_PLUGIN_UPDATE_REQUIRED' => CompatibilityStatus::UPDATE_REQUIRED,
            'CMS_PLUGIN_DISABLED' => CompatibilityStatus::DISABLED,
            default => null,
        };
    }

    // An error response is not required to be JSON (e.g. gateway HTML); validate its optional message at this edge.
    private function extractMessage(string $body): ?string
    {
        $decoded = json_decode($body, false, 128);
        if (!$decoded instanceof \stdClass || !isset($decoded->message) || !is_string($decoded->message)) {
            return null;
        }
        $message = trim($decoded->message);
        return $message === '' ? null : $message;
    }

    /** @param list<string> $secrets */
    private function redact(string $text, #[SensitiveParameter] array $secrets): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        foreach ($secrets as $secret) {
            if ($secret !== '') {
                $text = str_replace($secret, '[redacted]', $text);
            }
        }
        // Remote error text is never interpreted as markup or a header.
        $clean = preg_replace('/[\x00-\x1F\x7F]/', ' ', strip_tags($text));
        if ($clean === null) {
            throw new BackendFailure('Unable to sanitize backend response.');
        }
        return trim($clean);
    }
}
