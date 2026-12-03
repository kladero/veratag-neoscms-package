<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

enum VeratagAdminPage: string
{
    case GENERAL = 'general';
    case CONTENT = 'disclosures';
    case SYNCHRONIZATION = 'synchronization';
    case SETTINGS = 'settings';

    public function label(): string
    {
        return match ($this) {
            self::GENERAL => 'General',
            self::CONTENT => 'Content',
            self::SYNCHRONIZATION => 'Synchronization',
            self::SETTINGS => 'Settings',
        };
    }
}
