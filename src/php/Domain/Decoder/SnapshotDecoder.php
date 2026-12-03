<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Domain\Decoder;

use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\{ChannelDetails, ChannelPaths, ConfigurationEntry, ContentIssue, ContentItemEntry, DisclosureLanguage, EmbeddedPushStatus, IssueImpact, JsonObject, LanguageMode, PageEntry, PlacementEntry, PlacementSchema, RenderScriptRequirement, SlotValue, Snapshot, TextTemplateEntry, VisitorLanguageSettings};

final class SnapshotDecoder
{
    public function decode(string $body): Snapshot
    {
        $root = JsonDecoder::object($body, 'disclosure snapshot');
        return $this->decodeObject($root);
    }

    public function decodeObject(JsonObject $root): Snapshot
    {
        $channel = $this->channel(JsonDecoder::asObject($root->get('channelDetails'), 'channelDetails'));
        $configurations = [];
        foreach (JsonDecoder::requireMap($root, 'configurations') as $ref => $entry) {
            $configurations[$this->reference($ref)] = $this->configuration(JsonDecoder::asObject($entry, 'configuration'));
        }
        $placements = [];
        foreach (JsonDecoder::requireMap($root, 'placements') as $ref => $entry) {
            $placements[$this->reference($ref)] = $this->placement(JsonDecoder::asObject($entry, 'placement'));
        }
        $templates = [];
        foreach (JsonDecoder::requireMap($root, 'textTemplates') as $ref => $entry) {
            $templates[$this->reference($ref)] = $this->textTemplate(JsonDecoder::asObject($entry, 'text template'));
        }
        $pages = [];
        $seen = [];
        foreach (JsonDecoder::requireList($root, 'pages') as $entry) {
            $page = $this->page(JsonDecoder::asObject($entry, 'page'));
            if (isset($seen[$page->pageUrl])) {
                throw new ProtocolViolation('Duplicate snapshot page URL.');
            }
            $seen[$page->pageUrl] = true;
            $pages[] = $page;
        }
        return new Snapshot($channel, $configurations, $placements, $templates, $pages);
    }

    private function reference(string|int $ref): string
    {
        if (!is_string($ref) || trim($ref) === '' || strlen($ref) > 191) {
            throw new ProtocolViolation('Invalid dictionary reference.');
        }
        return $ref;
    }

    public function channel(JsonObject $object): ChannelDetails
    {
        $paths = JsonDecoder::asObject($object->get('paths'), 'channel paths');
        $mode = LanguageMode::tryFrom(JsonDecoder::requireString($object, 'visitorPreferredDisclosureLanguageMode'));
        $language = DisclosureLanguage::tryFrom(JsonDecoder::requireString($object, 'visitorFallbackDisclosureLanguageBcp47'));
        if ($mode === null || $language === null) {
            throw new ProtocolViolation('Unsupported channel language settings.');
        }
        $push = $object->get('pushApiStatus');
        return new ChannelDetails(
            JsonDecoder::nullableString($object, 'displayName'),
            new ChannelPaths(
                $this->path($paths, 'channelDashboardPath'),
                $this->path($paths, 'channelDisclosureConfigurationsPath'),
                $this->path($paths, 'channelDisclosureTextTemplatesPath'),
                $this->path($paths, 'channelDisclosurePlacementsPath'),
                $this->path($paths, 'channelContentManagementPath'),
                $this->path($paths, 'channelSettingsPath')
            ),
            new VisitorLanguageSettings($mode, $language),
            $push === null ? null : $this->embeddedPush(JsonDecoder::asObject($push, 'pushApiStatus'))
        );
    }

    private function path(JsonObject $paths, string $key): string
    {
        $path = JsonDecoder::requireNonEmptyString($paths, $key);
        if (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\x00-\x20\x7F]/', $path) === 1) {
            throw new ProtocolViolation('Invalid dashboard path.');
        }
        return $path;
    }

    private function embeddedPush(JsonObject $object): EmbeddedPushStatus
    {
        return new EmbeddedPushStatus(
            JsonDecoder::requireBoolean($object, 'configured'),
            JsonDecoder::requireBoolean($object, 'enabled'),
            JsonDecoder::requireBoolean($object, 'hasSecret'),
            JsonDecoder::nullableString($object, 'secretStub'),
            JsonDecoder::nullableString($object, 'lastPushAttemptAt'),
            JsonDecoder::nullableString($object, 'lastPushAttemptStatus'),
            JsonDecoder::nullableString($object, 'lastPushAttemptStatusMessage'),
            JsonDecoder::nullableString($object, 'lastSuccessfulPushAt'),
            JsonDecoder::nullableString($object, 'lastSuccessfulPushMessage')
        );
    }

    /** @return list<ContentIssue> */
    private function issues(JsonObject $object): array
    {
        $issues = [];
        foreach (JsonDecoder::requireList($object, 'issues') as $entry) {
            $issue = JsonDecoder::asObject($entry, 'issue');
            $impact = IssueImpact::tryFrom(JsonDecoder::requireString($issue, 'impact'));
            if ($impact === null) {
                throw new ProtocolViolation('Unsupported issue impact.');
            }
            $detectedAt = JsonDecoder::nullableString($issue, 'detectedAt');
            if ($detectedAt !== null) {
                $date = date_parse($detectedAt);
                if (
                    preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})\z/', $detectedAt) !== 1
                    || $date['error_count'] !== 0 || $date['warning_count'] !== 0
                ) {
                    throw new ProtocolViolation('Invalid issue detection timestamp.');
                }
            }
            $issues[] = new ContentIssue(
                JsonDecoder::nullableInteger($issue, 'id'),
                JsonDecoder::requireNonEmptyString($issue, 'reason'),
                $impact,
                JsonDecoder::requireNonEmptyString($issue, 'message'),
                $detectedAt
            );
        }
        return $issues;
    }

    public function configuration(JsonObject $object): ConfigurationEntry
    {
        $refs = [];
        foreach (JsonDecoder::requireList($object, 'placementRefs') as $ref) {
            $refs[] = $this->reference(JsonDecoder::asString($ref, 'placement reference'));
        }
        $slots = [];
        foreach (JsonDecoder::requireMap($object, 'slots') as $slot => $byLanguage) {
            $slot = $this->reference($slot);
            $slots[$slot] = [];
            foreach (JsonDecoder::asObject($byLanguage, 'slot languages')->values as $language => $value) {
                if (!is_string($language) || DisclosureLanguage::tryFrom($language) === null) {
                    throw new ProtocolViolation('Invalid slot language.');
                }
                $value = JsonDecoder::asObject($value, 'slot value');
                if ($value->has('templateRef') === $value->has('custom')) {
                    throw new ProtocolViolation('Slot requires exactly one text source.');
                }
                $slots[$slot][$language] = $value->has('templateRef')
                    ? new SlotValue(JsonDecoder::requireNonEmptyString($value, 'templateRef'), null)
                    : new SlotValue(null, JsonDecoder::requireString($value, 'custom'));
            }
        }
        return new ConfigurationEntry(JsonDecoder::requireNonEmptyString($object, 'name'), $this->issues($object), $refs, $slots);
    }

    public function placement(JsonObject $object): PlacementEntry
    {
        $schema = JsonDecoder::asObject($object->get('schema'), 'placement schema');
        $script = JsonDecoder::asObject($object->get('renderScript'), 'renderer');
        $name = JsonDecoder::requireNonEmptyString($script, 'fileName');
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,180}\.js\z/', $name) || str_contains($name, '..')) {
            throw new ProtocolViolation('Invalid renderer filename.');
        }
        $bindings = [];
        foreach (JsonDecoder::requireMap($object, 'slotBindings') as $path => $slot) {
            $bindings[$this->reference($path)] = JsonDecoder::asString($slot, 'slot binding');
        }
        return new PlacementEntry(
            JsonDecoder::requireNonEmptyString($object, 'name'),
            $this->issues($object),
            new PlacementSchema(JsonDecoder::requireNonEmptyString($schema, 'schemaName'), JsonDecoder::requireNonEmptyString($schema, 'schemaVersion')),
            new RenderScriptRequirement($name, JsonDecoder::requireNonEmptyString($script, 'scriptReleaseVersion')),
            JsonDecoder::asObject($object->get('rawParams'), 'renderer parameters'),
            $bindings
        );
    }

    public function textTemplate(JsonObject $object): TextTemplateEntry
    {
        $texts = [];
        foreach (JsonDecoder::requireMap($object, 'texts') as $language => $value) {
            if (!is_string($language) || DisclosureLanguage::tryFrom($language) === null) {
                throw new ProtocolViolation('Unsupported text template language.');
            }
            $texts[$language] = JsonDecoder::asString($value, 'template text');
        }
        return new TextTemplateEntry(JsonDecoder::requireNonEmptyString($object, 'name'), $this->issues($object), $texts);
    }

    public function page(JsonObject $object): PageEntry
    {
        $url = JsonDecoder::requireNonEmptyString($object, 'pageUrl');
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (
            !in_array($scheme, ['http', 'https'], true) || !is_string(parse_url($url, PHP_URL_HOST))
            || preg_match('/[\x00-\x20\x7F]/', $url) === 1
        ) {
            throw new ProtocolViolation('Invalid page URL.');
        }
        $items = [];
        $seen = [];
        foreach (JsonDecoder::requireList($object, 'content') as $entry) {
            $item = $this->content(JsonDecoder::asObject($entry, 'content'));
            if (isset($seen[$item->contentId])) {
                throw new ProtocolViolation('Duplicate content identity.');
            }
            $seen[$item->contentId] = true;
            $items[] = $item;
        }
        return new PageEntry($url, $items);
    }

    public function content(JsonObject $object): ContentItemEntry
    {
        return new ContentItemEntry(
            JsonDecoder::requireNonEmptyString($object, 'contentId'),
            JsonDecoder::requireNonEmptyString($object, 'contentType'),
            JsonDecoder::requireNonEmptyString($object, 'contentHtmlTag'),
            $object->get('contentDisplay'),
            JsonDecoder::nullableString($object, 'disclosureType'),
            JsonDecoder::nullableString($object, 'configurationRef'),
            JsonDecoder::nullableBoolean($object, 'shouldBeDisclosed'),
            $this->issues($object)
        );
    }
}
