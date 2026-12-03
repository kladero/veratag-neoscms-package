<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Admin;

use Kladero\VeraTag\Domain\Value\Snapshot;
use Kladero\VeraTag\Persistence\SnapshotRepository;

/** The stored disclosures in the shape the vera[tag] API and the admin UI use. */
final readonly class SnapshotView
{
    public function __construct(private SnapshotRepository $snapshots)
    {
    }

    /** @return array<string, mixed> */
    public function raw(): array
    {
        $snapshot = $this->snapshots->load();
        $channel = $snapshot?->channelDetails;
        return [
            'channelDetails' => [
                'displayName' => $channel?->displayName,
                'paths' => $channel === null ? array_fill_keys([
                    'channelDashboardPath', 'channelDisclosureConfigurationsPath', 'channelDisclosureTextTemplatesPath',
                    'channelDisclosurePlacementsPath', 'channelContentManagementPath', 'channelSettingsPath',
                ], '') : $channel->paths,
                'pushApiStatus' => $channel?->pushApiStatus,
            ],
            'configurations' => (object) $this->configurations($snapshot),
            'placements' => (object) ($snapshot->placements ?? []),
            'textTemplates' => (object) array_map(
                static fn ($template): array => ['name' => $template->name, 'issues' => $template->issues, 'texts' => (object) $template->texts],
                $snapshot->textTemplates ?? []
            ),
            'pages' => $snapshot->pages ?? [],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private function configurations(?Snapshot $snapshot): array
    {
        $result = [];
        foreach ($snapshot->configurations ?? [] as $ref => $configuration) {
            $slots = [];
            foreach ($configuration->slots as $slot => $languages) {
                $values = [];
                foreach ($languages as $language => $value) {
                    // Exactly one of the two keys is present.
                    $values[$language] = $value->templateRef !== null ? ['templateRef' => $value->templateRef] : ['custom' => $value->custom];
                }
                $slots[$slot] = (object) $values;
            }
            $result[$ref] = ['name' => $configuration->name, 'issues' => $configuration->issues, 'placementRefs' => $configuration->placementRefs, 'slots' => (object) $slots];
        }
        return $result;
    }
}
