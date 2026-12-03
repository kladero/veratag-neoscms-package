<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class VisitorLanguageSettings
{
    public function __construct(
        public LanguageMode $preferredMode,
        public DisclosureLanguage $fallbackLanguageBcp47
    ) {
    }
}
