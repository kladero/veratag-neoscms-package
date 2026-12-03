<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Value;

final readonly class Snapshot
{
    /**
     * @param array<string,ConfigurationEntry> $configurations
     * @param array<string,PlacementEntry> $placements
     * @param array<string,TextTemplateEntry> $textTemplates
     * @param list<PageEntry> $pages
     */
    public function __construct(
        public ChannelDetails $channelDetails,
        public array $configurations,
        public array $placements,
        public array $textTemplates,
        public array $pages
    ) {
    }

    public function contentCount(): int
    {
        $count = 0;
        foreach ($this->pages as $page) {
            $count += count($page->content);
        }
        return $count;
    }
}
