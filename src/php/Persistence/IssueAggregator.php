<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

use Kladero\VeraTag\Domain\Value\ContentIssue;
use Kladero\VeraTag\Domain\Value\ContentItemEntry;
use Kladero\VeraTag\Domain\Value\Snapshot;

final readonly class IssueAggregator
{
    /** @return list<ContentIssue> */
    public function forItem(Snapshot $snapshot, ContentItemEntry $item): array
    {
        $issues = $item->issues;
        if ($item->configurationRef === null) {
            return $issues;
        }
        $configuration = $snapshot->configurations[$item->configurationRef] ?? null;
        if ($configuration === null) {
            // Unresolved references cannot contribute issues, but the item's own issues remain visible.
            return $issues;
        }
        array_push($issues, ...$configuration->issues);
        foreach ($configuration->placementRefs as $reference) {
            $placement = $snapshot->placements[$reference] ?? null;
            if ($placement !== null) {
                array_push($issues, ...$placement->issues);
            }
        }
        $references = [];
        foreach ($configuration->slots as $languages) {
            foreach ($languages as $value) {
                if ($value->templateRef !== null) {
                    $references[$value->templateRef] = true;
                }
            }
        }
        foreach (array_keys($references) as $reference) {
            $template = $snapshot->textTemplates[$reference] ?? null;
            if ($template !== null) {
                array_push($issues, ...$template->issues);
            }
        }
        return $issues;
    }
}
