<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Admin;

use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\ContentIssue;
use Kladero\VeraTag\Domain\Value\ContentSortField;
use Kladero\VeraTag\Domain\Value\JsonObject;
use Kladero\VeraTag\Domain\Value\SortDirection;
use Kladero\VeraTag\Persistence\IssueAggregator;
use Kladero\VeraTag\Persistence\SnapshotRepository;

final readonly class ContentOverview
{
    public function __construct(private SnapshotRepository $snapshots, private IssueAggregator $issues)
    {
    }

    /**
     * @param array<array-key, mixed> $query untrusted query parameters
     * @return array<string, mixed>
     */
    public function page(array $query): array
    {
        $page = $this->positive($query, 'pageNumber', 1, 1000000);
        $size = $this->positive($query, 'pageSize', 15, 100);
        $sort = ContentSortField::tryFrom($this->scalar($query, 'sortBy', ContentSortField::ADDED_ORDER->value));
        $direction = SortDirection::tryFrom($this->scalar($query, 'sortDir', SortDirection::DESC->value));
        if ($sort === null || $direction === null) {
            throw new ProtocolViolation('Unknown content sort option.');
        }
        $search = mb_strtolower($this->scalar($query, 'searchText', ''));
        $disclosed = $this->scalar($query, 'isDisclosed', '');
        $types = $this->listed($query, 'contentType');
        $disclosureTypes = $this->listed($query, 'disclosureType');
        $urls = $this->listed($query, 'pageUrl');
        $impacts = $this->listed($query, 'issueImpact');
        $rows = [];
        $order = 0;
        $snapshot = $this->snapshots->load();
        foreach ($snapshot->pages ?? [] as $entry) {
            foreach ($entry->content as $item) {
                $order++;
                $display = $item->contentDisplay;
                $haystack = $item->contentId;
                foreach (['text', 'caption', 'alt'] as $key) {
                    $value = $display instanceof JsonObject && $display->has($key) ? $display->get($key) : null;
                    $haystack .= is_string($value) ? ' ' . $value : '';
                }
                $isDisclosed = $item->configurationRef === null ? null : $item->shouldBeDisclosed === true;
                $issues = $snapshot === null ? [] : $this->issues->forItem($snapshot, $item);
                $itemImpacts = $issues === [] ? ['none'] : array_map(static fn (ContentIssue $issue): string => $issue->impact->value, $issues);
                if (
                    ($search !== '' && !str_contains(mb_strtolower($haystack), $search))
                    || ($types !== [] && !in_array($item->contentType, $types, true))
                    || ($disclosureTypes !== [] && !in_array($item->disclosureType, $disclosureTypes, true))
                    || ($urls !== [] && !in_array($entry->pageUrl, $urls, true))
                    || ($disclosed !== '' && $isDisclosed !== ($disclosed === 'true'))
                    || ($impacts !== [] && array_intersect($itemImpacts, $impacts) === [])
                ) {
                    continue;
                }
                $rows[] = ['order' => $order, 'item' => [
                    'id' => $item->contentId, 'pageUrl' => $entry->pageUrl, 'contentType' => $item->contentType,
                    'contentHtmlTag' => $item->contentHtmlTag, 'contentDisplay' => $display, 'disclosureType' => $item->disclosureType,
                    'configurationRef' => $item->configurationRef,
                    'configurationName' => $item->configurationRef === null ? null : ($snapshot?->configurations[$item->configurationRef] ?? null)?->name,
                    'isDisclosed' => $isDisclosed, 'issues' => $issues,
                ]];
            }
        }
        usort($rows, static function (array $first, array $second) use ($sort, $direction): int {
            $result = match ($sort) {
                ContentSortField::ADDED_ORDER => $first['order'] <=> $second['order'],
                ContentSortField::CONTENT_TYPE => $first['item']['contentType'] <=> $second['item']['contentType'],
                ContentSortField::DISCLOSURE_TYPE => $first['item']['disclosureType'] <=> $second['item']['disclosureType'],
                ContentSortField::PAGE_URL => $first['item']['pageUrl'] <=> $second['item']['pageUrl'],
            };
            return $direction === SortDirection::DESC ? -$result : $result;
        });
        $items = array_column(array_slice($rows, ($page - 1) * $size, $size), 'item');
        return Pagination::of($items, count($rows), $page, $size);
    }

    /** @return array{pageUrls: list<array{pageUrl: string, contentCount: int}>} */
    public function pageUrls(): array
    {
        $urls = [];
        foreach ($this->snapshots->load()->pages ?? [] as $page) {
            $urls[] = ['pageUrl' => $page->pageUrl, 'contentCount' => count($page->content)];
        }
        return ['pageUrls' => $urls];
    }

    /** @param array<array-key, mixed> $query */
    private function scalar(array $query, string $key, string $default): string
    {
        $value = $query[$key] ?? $default;
        if (!is_string($value)) {
            throw new ProtocolViolation('Invalid query parameter: ' . $key);
        }
        return trim($value);
    }

    /**
     * @param array<array-key, mixed> $query
     * @return list<string>
     */
    private function listed(array $query, string $key): array
    {
        $value = $query[$key] ?? [];
        if (!is_array($value)) {
            throw new ProtocolViolation('Invalid query filter: ' . $key);
        }
        $result = [];
        foreach ($value as $entry) {
            if (!is_string($entry)) {
                throw new ProtocolViolation('Invalid query filter: ' . $key);
            }
            $result[] = $entry;
        }
        return $result;
    }

    /** @param array<array-key, mixed> $query */
    private function positive(array $query, string $key, int $default, int $maximum): int
    {
        $value = $this->scalar($query, $key, (string) $default);
        if (preg_match('/\A[1-9][0-9]{0,8}\z/', $value) !== 1 || (int) $value > $maximum) {
            throw new ProtocolViolation('Invalid pagination parameter: ' . $key);
        }
        return (int) $value;
    }
}
