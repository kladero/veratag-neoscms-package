<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Push;

use Kladero\VeraTag\Domain\Decoder\JsonDecoder;
use Kladero\VeraTag\Domain\Decoder\SnapshotDecoder;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\ChannelDetails;
use Kladero\VeraTag\Domain\Value\ConfigurationEntry;
use Kladero\VeraTag\Domain\Value\ContentItemEntry;
use Kladero\VeraTag\Domain\Value\DisclosureLanguage;
use Kladero\VeraTag\Domain\Value\JsonObject;
use Kladero\VeraTag\Domain\Value\LanguageMode;
use Kladero\VeraTag\Domain\Value\PageEntry;
use Kladero\VeraTag\Domain\Value\PushInstruction;
use Kladero\VeraTag\Domain\Value\Snapshot;
use Kladero\VeraTag\Domain\Value\VisitorLanguageSettings;

/** Applies one incremental push instruction. CHANNEL_DELETE is a disconnect and handled by the caller. */
final readonly class SnapshotEditor
{
    public function __construct(private SnapshotDecoder $decoder)
    {
    }

    public function apply(Snapshot $snapshot, PushInstruction $instruction, JsonObject $data): Snapshot
    {
        return match ($instruction) {
            PushInstruction::WEB_CONTENT_UPSERT => $this->contentUpsert($snapshot, $data),
            PushInstruction::WEB_CONTENT_DELETE => $this->contentDelete($snapshot, $data),
            PushInstruction::WEB_CONFIGURATION_UPSERT => $this->configurationUpsert($snapshot, $data),
            PushInstruction::WEB_CONFIGURATION_DELETE => $this->configurationDelete($snapshot, $data),
            PushInstruction::WEB_PLACEMENT_UPSERT => $this->with($snapshot, placements: array_replace($snapshot->placements, [
                $this->text($data, 'placementRef') => $this->decoder->placement($this->object($data, 'placement')),
            ])),
            PushInstruction::WEB_PLACEMENT_DELETE => $this->with($snapshot, placements: array_diff_key($snapshot->placements, [$this->text($data, 'placementRef') => true])),
            PushInstruction::WEB_TEXT_TEMPLATE_UPSERT => $this->with($snapshot, textTemplates: array_replace($snapshot->textTemplates, [
                $this->text($data, 'textTemplateRef') => $this->decoder->textTemplate($this->object($data, 'textTemplate')),
            ])),
            PushInstruction::WEB_TEXT_TEMPLATE_DELETE => $this->with($snapshot, textTemplates: array_diff_key($snapshot->textTemplates, [$this->text($data, 'textTemplateRef') => true])),
            PushInstruction::CHANNEL_UPSERT => $this->channelUpsert($snapshot, $data),
            PushInstruction::CHANNEL_DELETE => throw new ProtocolViolation('A channel deletion is not an incremental change.'),
        };
    }

    private function contentUpsert(Snapshot $snapshot, JsonObject $data): Snapshot
    {
        $url = $this->text($data, 'pageUrl');
        $item = $this->decoder->content($this->object($data, 'content'));
        $snapshot = $this->bundled($snapshot, $data);
        $previous = null;
        $items = [];
        $replaced = false;
        foreach ($this->items($snapshot, $url) as $existing) {
            if ($existing->contentId === $item->contentId) {
                $previous = $existing->configurationRef;
                $items[] = $item;
                $replaced = true;
            } else {
                $items[] = $existing;
            }
        }
        if (!$replaced) {
            $items[] = $item;
        }
        $snapshot = $this->withPage($snapshot, $url, $items);
        return $previous !== null && $previous !== $item->configurationRef ? $this->dropOrphan($snapshot, $previous) : $snapshot;
    }

    private function contentDelete(Snapshot $snapshot, JsonObject $data): Snapshot
    {
        $url = $this->text($data, 'pageUrl');
        $id = $this->text($data, 'contentId');
        $previous = null;
        $items = [];
        foreach ($this->items($snapshot, $url) as $existing) {
            if ($existing->contentId === $id) {
                $previous = $existing->configurationRef;
            } else {
                $items[] = $existing;
            }
        }
        $snapshot = $this->withPage($snapshot, $url, $items);
        return $previous === null ? $snapshot : $this->dropOrphan($snapshot, $previous);
    }

    private function configurationUpsert(Snapshot $snapshot, JsonObject $data): Snapshot
    {
        $ref = $this->text($data, 'configurationRef');
        $entry = $this->decoder->configuration($this->object($data, 'configuration'));
        $previous = $snapshot->configurations[$ref] ?? null;
        $snapshot = $this->bundled($snapshot, $data);
        $snapshot = $this->with($snapshot, configurations: array_replace($snapshot->configurations, [$ref => $entry]));
        return $previous === null ? $snapshot : $this->dropDetached($snapshot, $previous);
    }

    private function configurationDelete(Snapshot $snapshot, JsonObject $data): Snapshot
    {
        $ref = $this->text($data, 'configurationRef');
        $previous = $snapshot->configurations[$ref] ?? null;
        $snapshot = $this->with($snapshot, configurations: array_diff_key($snapshot->configurations, [$ref => true]));
        return $previous === null ? $snapshot : $this->dropDetached($snapshot, $previous);
    }

    /** Upserts may carry the dictionaries their new content depends on. */
    private function bundled(Snapshot $snapshot, JsonObject $data): Snapshot
    {
        if ($data->has('textTemplates')) {
            $templates = $snapshot->textTemplates;
            foreach (JsonDecoder::requireMap($data, 'textTemplates') as $ref => $entry) {
                $templates[(string) $ref] = $this->decoder->textTemplate(JsonDecoder::asObject($entry, 'text template'));
            }
            $snapshot = $this->with($snapshot, textTemplates: $templates);
        }
        if ($data->has('placements')) {
            $placements = $snapshot->placements;
            foreach (JsonDecoder::requireMap($data, 'placements') as $ref => $entry) {
                $placements[(string) $ref] = $this->decoder->placement(JsonDecoder::asObject($entry, 'placement'));
            }
            $snapshot = $this->with($snapshot, placements: $placements);
        }
        if ($data->has('configurations')) {
            foreach (JsonDecoder::requireMap($data, 'configurations') as $ref => $entry) {
                $previous = $snapshot->configurations[(string) $ref] ?? null;
                $configurations = $snapshot->configurations;
                $configurations[(string) $ref] = $this->decoder->configuration(JsonDecoder::asObject($entry, 'configuration'));
                $snapshot = $this->with($snapshot, configurations: $configurations);
                if ($previous !== null) {
                    $snapshot = $this->dropDetached($snapshot, $previous);
                }
            }
        }
        return $snapshot;
    }

    private function dropOrphan(Snapshot $snapshot, string $configurationRef): Snapshot
    {
        foreach ($snapshot->pages as $page) {
            foreach ($page->content as $item) {
                if ($item->configurationRef === $configurationRef) {
                    return $snapshot;
                }
            }
        }
        $previous = $snapshot->configurations[$configurationRef] ?? null;
        if ($previous === null) {
            return $snapshot;
        }
        return $this->dropDetached($this->with($snapshot, configurations: array_diff_key($snapshot->configurations, [$configurationRef => true])), $previous);
    }

    /** Removes the placements and templates of a former configuration that no remaining configuration references. */
    private function dropDetached(Snapshot $snapshot, ConfigurationEntry $previous): Snapshot
    {
        $placements = [];
        $templates = [];
        foreach ($snapshot->configurations as $configuration) {
            $placements += array_fill_keys($configuration->placementRefs, true);
            $templates += array_fill_keys($this->templateReferences($configuration), true);
        }
        return $this->with(
            $snapshot,
            placements: array_diff_key($snapshot->placements, array_diff_key(array_fill_keys($previous->placementRefs, true), $placements)),
            textTemplates: array_diff_key($snapshot->textTemplates, array_diff_key(array_fill_keys($this->templateReferences($previous), true), $templates))
        );
    }

    /** @return list<string> */
    private function templateReferences(ConfigurationEntry $configuration): array
    {
        $references = [];
        foreach ($configuration->slots as $languages) {
            foreach ($languages as $value) {
                if ($value->templateRef !== null) {
                    $references[] = $value->templateRef;
                }
            }
        }
        return $references;
    }

    private function channelUpsert(Snapshot $snapshot, JsonObject $data): Snapshot
    {
        $channel = $snapshot->channelDetails;
        $mode = $data->has('visitorPreferredDisclosureLanguageMode') ? JsonDecoder::nullableString($data, 'visitorPreferredDisclosureLanguageMode') : null;
        $fallback = $data->has('visitorFallbackDisclosureLanguageBcp47') ? JsonDecoder::nullableString($data, 'visitorFallbackDisclosureLanguageBcp47') : null;
        $language = $channel->language;
        if ($mode !== null || $fallback !== null) {
            $newMode = $mode === null ? null : LanguageMode::tryFrom($mode);
            $newFallback = $fallback === null ? null : DisclosureLanguage::tryFrom($fallback);
            if ($newMode === null || $newFallback === null) {
                throw new ProtocolViolation('Channel disclosure language mode and fallback must both be supported values.');
            }
            $language = new VisitorLanguageSettings($newMode, $newFallback);
        }
        return new Snapshot(
            new ChannelDetails($this->text($data, 'displayName'), $channel->paths, $language, $channel->pushApiStatus),
            $snapshot->configurations,
            $snapshot->placements,
            $snapshot->textTemplates,
            $snapshot->pages
        );
    }

    /** @return list<ContentItemEntry> */
    private function items(Snapshot $snapshot, string $url): array
    {
        foreach ($snapshot->pages as $page) {
            if ($page->pageUrl === $url) {
                return $page->content;
            }
        }
        return [];
    }

    /** @param list<ContentItemEntry> $items */
    private function withPage(Snapshot $snapshot, string $url, array $items): Snapshot
    {
        // The page address is validated like a synchronized one.
        $this->decoder->page(new JsonObject(['pageUrl' => $url, 'content' => new \Kladero\VeraTag\Domain\Value\JsonList([])]));
        $pages = [];
        $found = false;
        foreach ($snapshot->pages as $page) {
            if ($page->pageUrl !== $url) {
                $pages[] = $page;
                continue;
            }
            $found = true;
            if ($items !== []) {
                $pages[] = new PageEntry($url, $items);
            }
        }
        if (!$found && $items !== []) {
            $pages[] = new PageEntry($url, $items);
        }
        return new Snapshot($snapshot->channelDetails, $snapshot->configurations, $snapshot->placements, $snapshot->textTemplates, $pages);
    }

    /**
     * @param array<string,ConfigurationEntry>|null $configurations
     * @param array<string,\Kladero\VeraTag\Domain\Value\PlacementEntry>|null $placements
     * @param array<string,\Kladero\VeraTag\Domain\Value\TextTemplateEntry>|null $textTemplates
     */
    private function with(Snapshot $snapshot, ?array $configurations = null, ?array $placements = null, ?array $textTemplates = null): Snapshot
    {
        return new Snapshot(
            $snapshot->channelDetails,
            $configurations ?? $snapshot->configurations,
            $placements ?? $snapshot->placements,
            $textTemplates ?? $snapshot->textTemplates,
            $snapshot->pages
        );
    }

    private function text(JsonObject $data, string $key): string
    {
        return trim(JsonDecoder::requireNonEmptyString($data, $key));
    }

    private function object(JsonObject $data, string $key): JsonObject
    {
        return JsonDecoder::asObject($data->get($key), $key);
    }
}
