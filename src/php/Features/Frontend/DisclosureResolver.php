<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Frontend;

use Kladero\VeraTag\Domain\Value\ConfigurationEntry;
use Kladero\VeraTag\Domain\Value\LanguageMode;
use Kladero\VeraTag\Domain\Value\PlacementEntry;
use Kladero\VeraTag\Domain\Value\Snapshot;
use Kladero\VeraTag\Features\Renderer\RendererCache;
use Kladero\VeraTag\Persistence\SnapshotRepository;

/** Builds the disclosure data of one public page. */
final readonly class DisclosureResolver
{
    private const REQUIRED_SLOTS = [
        'disclosure_acronym' => 'disclosureAcronym',
        'disclosure_label' => 'disclosureLabel',
        'disclosure_message' => 'disclosureGeneralMessage',
    ];

    public function __construct(private SnapshotRepository $snapshots, private RendererCache $renderers)
    {
    }

    /** @return array{data: array<string,mixed>, scripts: array<string,string>}|null scripts: file name to content hash */
    public function resolve(string $origin, string $pageUrl, string $pageLanguage, string $acceptLanguage): ?array
    {
        $snapshot = $this->snapshots->load();
        if ($snapshot === null) {
            return null;
        }
        $wanted = $this->identity($pageUrl);
        $records = [];
        $scripts = [];
        $language = $snapshot->channelDetails->language;
        $preferred = $language->preferredMode === LanguageMode::VISITOR_PREFERRED ? $this->browserLanguages($acceptLanguage) : [$pageLanguage];
        $preferred[] = $language->fallbackLanguageBcp47->value;
        foreach ($snapshot->pages as $page) {
            if ($this->identity($page->pageUrl) !== $wanted) {
                continue;
            }
            foreach ($page->content as $item) {
                $configuration = $item->shouldBeDisclosed === true && $item->configurationRef !== null
                    ? ($snapshot->configurations[$item->configurationRef] ?? null) : null;
                if ($configuration === null || $item->disclosureType === null || trim($item->disclosureType) === '') {
                    continue;
                }
                $selected = $this->select($snapshot, $configuration, $preferred);
                if ($selected === null) {
                    continue;
                }
                [$code, $texts] = $selected;
                $placements = [];
                foreach ($configuration->placementRefs as $reference) {
                    $placement = $snapshot->placements[$reference] ?? null;
                    $params = $placement === null ? null : $this->bind($placement, $texts);
                    if ($placement === null || $params === null) {
                        continue;
                    }
                    $placements[] = [
                        'placementName' => $placement->name,
                        'placementConfigSchema' => ['schemaName' => $placement->schema->schemaName, 'schemaVersion' => $placement->schema->schemaVersion],
                        'params' => $params,
                    ];
                    $hash = $this->renderers->hash($placement->renderScript->fileName, $placement->renderScript->scriptReleaseVersion);
                    if ($hash !== null) {
                        $scripts[$placement->renderScript->fileName] = $hash;
                    }
                }
                if ($placements === []) {
                    continue;
                }
                $information = [];
                foreach (self::REQUIRED_SLOTS as $slot => $field) {
                    $information[$field] = $texts[$slot];
                }
                $records[] = [
                    'contentIdentification' => ['contentId' => $item->contentId, 'contentType' => $item->contentType, 'contentHtmlTag' => $item->contentHtmlTag],
                    'disclosure' => ['type' => $item->disclosureType, 'disclosureInformation' => $information + ['disclosureLanguage' => $code], 'disclosurePlacements' => $placements],
                ];
            }
        }
        return $records === [] ? null : ['data' => ['site' => $origin, 'page' => $pageUrl, 'contentRecords' => $records], 'scripts' => $scripts];
    }

    /** Host and decoded path: a stored "über" address matches the percent-encoded request. */
    private function identity(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['host'])) {
            return '';
        }
        $path = rtrim(rawurldecode($parts['path'] ?? ''), '/');
        return strtolower($parts['host']) . ($path === '' ? '/' : $path);
    }

    /** @return list<string> */
    private function browserLanguages(string $header): array
    {
        $weighted = [];
        foreach (explode(',', $header) as $position => $part) {
            if (preg_match('/\A\s*([A-Za-z]{2,3})(?:-[A-Za-z0-9]+)*\s*(?:;\s*q=([0-9.]+))?\s*\z/', $part, $match) === 1) {
                $weighted[] = [strtolower($match[1]), isset($match[2]) ? (float) $match[2] : 1.0, $position];
            }
        }
        usort($weighted, static fn (array $a, array $b): int => [$b[1], $a[2]] <=> [$a[1], $b[2]]);
        return array_column($weighted, 0);
    }

    /**
     * The first preferred language that has all required texts, with every slot text available in it.
     *
     * @param list<string> $preferred
     * @return array{string, array<string,string>}|null
     */
    private function select(Snapshot $snapshot, ConfigurationEntry $configuration, array $preferred): ?array
    {
        foreach ($preferred as $candidate) {
            $code = strtolower(explode('-', str_replace('_', '-', $candidate))[0]);
            $texts = [];
            foreach ($configuration->slots as $slot => $languages) {
                $value = $languages[$code] ?? null;
                if ($value === null) {
                    continue;
                }
                $text = $value->templateRef === null ? $value->custom : (($snapshot->textTemplates[$value->templateRef] ?? null)?->texts[$code] ?? null);
                if ($text !== null && trim($text) !== '') {
                    $texts[$slot] = trim($text);
                }
            }
            if (array_diff_key(self::REQUIRED_SLOTS, $texts) === []) {
                return [$code, $texts];
            }
        }
        return null;
    }

    /**
     * The placement parameters with its texts filled in, or null when a bound text is not available.
     *
     * @param array<string,string> $texts
     */
    private function bind(PlacementEntry $placement, array $texts): ?\stdClass
    {
        $params = (object) json_decode(json_encode($placement->rawParams, JSON_THROW_ON_ERROR), false, 128, JSON_THROW_ON_ERROR);
        foreach ($placement->slotBindings as $path => $slot) {
            $text = $texts[$slot] ?? null;
            if ($text === null) {
                return null;
            }
            $target = $params;
            $segments = explode('.', (string) $path);
            $last = array_pop($segments);
            foreach ($segments as $segment) {
                if (!(($target->{$segment} ?? null) instanceof \stdClass)) {
                    $target->{$segment} = new \stdClass();
                }
                $target = $target->{$segment};
            }
            $target->{$last} = $text;
        }
        return $params;
    }
}
