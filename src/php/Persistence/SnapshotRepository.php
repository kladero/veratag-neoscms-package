<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Kladero\VeraTag\Domain\Decoder\SnapshotDecoder;
use Kladero\VeraTag\Domain\Error\PersistenceException;
use Kladero\VeraTag\Domain\Value\Snapshot;

final readonly class SnapshotRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private IssueAggregator $issueAggregator,
        private SnapshotDecoder $decoder
    ) {
    }

    public function replaceAtomically(Snapshot $snapshot, DateTimeImmutable $now): BatchId
    {
        $db = $this->entityManager->getConnection();
        $time = $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        if ($db->isTransactionActive()) {
            throw new PersistenceException('Snapshot replacement requires its own transaction.');
        }
        $db->beginTransaction();
        try {
            $this->clearSnapshot($db);
            $db->insert('veratag_batches', [
                'fetched_at' => $time,
                'received_content_count' => $snapshot->contentCount(),
                'payload_hash' => hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)),
            ]);
            $batch = $this->lastId($db);
            foreach ($snapshot->configurations as $ref => $entry) {
                $slots = [];
                foreach ($entry->slots as $name => $languages) {
                    $values = [];
                    foreach ($languages as $language => $value) {
                        $values[$language] = $value->templateRef !== null
                            ? ['templateRef' => $value->templateRef] : ['custom' => $value->custom];
                    }
                    $slots[$name] = (object) $values;
                }
                $db->insert('veratag_configurations', [
                    'ref' => $ref, 'name' => $entry->name, 'placement_refs' => json_encode($entry->placementRefs, JSON_THROW_ON_ERROR),
                    'slots' => json_encode((object) $slots, JSON_THROW_ON_ERROR), 'issues' => json_encode($entry->issues, JSON_THROW_ON_ERROR), 'updated_at' => $time,
                ]);
            }
            foreach ($snapshot->placements as $ref => $entry) {
                $db->insert('veratag_placements', [
                    'ref' => $ref, 'name' => $entry->name, 'schema_name' => $entry->schema->schemaName,
                    'schema_version' => $entry->schema->schemaVersion, 'render_script_file_name' => $entry->renderScript->fileName,
                    'render_script_version' => $entry->renderScript->scriptReleaseVersion, 'raw_params' => json_encode($entry->rawParams, JSON_THROW_ON_ERROR),
                    'slot_bindings' => json_encode((object) $entry->slotBindings, JSON_THROW_ON_ERROR), 'issues' => json_encode($entry->issues, JSON_THROW_ON_ERROR), 'updated_at' => $time,
                ]);
            }
            foreach ($snapshot->textTemplates as $ref => $entry) {
                $db->insert('veratag_text_templates', [
                    'ref' => $ref, 'name' => $entry->name, 'texts' => json_encode((object) $entry->texts, JSON_THROW_ON_ERROR),
                    'issues' => json_encode($entry->issues, JSON_THROW_ON_ERROR), 'updated_at' => $time,
                ]);
            }
            foreach ($snapshot->pages as $page) {
                $db->insert('veratag_pages', ['disclosure_fetch_id' => $batch, 'page_url' => $page->pageUrl, 'page_url_hash' => hash('sha256', $page->pageUrl)]);
                $pageId = $this->lastId($db);
                foreach ($page->content as $item) {
                    $db->insert('veratag_content_items', [
                        'page_id' => $pageId, 'content_id' => $item->contentId, 'content_type' => $item->contentType,
                        'content_html_tag' => $item->contentHtmlTag, 'content_display' => json_encode($item->contentDisplay, JSON_THROW_ON_ERROR),
                        'is_disclosed' => $item->shouldBeDisclosed === null ? null : ($item->shouldBeDisclosed ? 1 : 0),
                        'disclosure_type' => $item->disclosureType, 'configuration_ref' => $item->configurationRef,
                        'issues' => json_encode($item->issues, JSON_THROW_ON_ERROR),
                    ]);
                    $itemId = $this->lastId($db);
                    foreach ($this->issueAggregator->forItem($snapshot, $item) as $issue) {
                        $db->insert('veratag_content_item_issues', [
                            'content_item_id' => $itemId, 'backend_id' => $issue->id, 'reason' => $issue->reason,
                            'impact' => $issue->impact->value, 'message' => $issue->message,
                            'detected_at' => $issue->detectedAt === null ? null : (new DateTimeImmutable($issue->detectedAt))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }
            $channel = $snapshot->channelDetails;
            $db->update('veratag_settings', [
                'channel_details' => json_encode([
                    'displayName' => $channel->displayName, 'paths' => $channel->paths,
                    'visitorPreferredDisclosureLanguageMode' => $channel->language->preferredMode->value,
                    'visitorFallbackDisclosureLanguageBcp47' => $channel->language->fallbackLanguageBcp47->value,
                    'pushApiStatus' => $channel->pushApiStatus,
                ], JSON_THROW_ON_ERROR),
                'connected_once' => 1,
            ], ['id' => 1]);
            $db->commit();
            return new BatchId($batch);
        } catch (Exception | \JsonException $error) {
            throw new PersistenceException('Could not store the disclosure snapshot.', 0, $error);
        } finally {
            if ($db->isTransactionActive()) {
                $db->rollBack();
            }
        }
    }

    /** The stored disclosures, or null before the first synchronization. Reading validates them like a response. */
    public function load(): ?Snapshot
    {
        $db = $this->entityManager->getConnection();
        $channel = $db->fetchOne('SELECT channel_details FROM veratag_settings WHERE id = 1');
        if ($channel === null) {
            return null;
        }
        if (!is_string($channel)) {
            throw new PersistenceException('Invalid stored channel details.');
        }
        $configurations = new \stdClass();
        foreach ($db->fetchAllAssociative('SELECT * FROM veratag_configurations ORDER BY ref') as $row) {
            $configurations->{DatabaseRowDecoder::text($row, 'ref')} = [
                'name' => DatabaseRowDecoder::text($row, 'name'), 'issues' => DatabaseRowDecoder::json($row, 'issues'),
                'placementRefs' => DatabaseRowDecoder::json($row, 'placement_refs'), 'slots' => DatabaseRowDecoder::json($row, 'slots'),
            ];
        }
        $placements = new \stdClass();
        foreach ($db->fetchAllAssociative('SELECT * FROM veratag_placements ORDER BY ref') as $row) {
            $placements->{DatabaseRowDecoder::text($row, 'ref')} = [
                'name' => DatabaseRowDecoder::text($row, 'name'), 'issues' => DatabaseRowDecoder::json($row, 'issues'),
                'schema' => ['schemaName' => DatabaseRowDecoder::text($row, 'schema_name'), 'schemaVersion' => DatabaseRowDecoder::text($row, 'schema_version')],
                'renderScript' => ['fileName' => DatabaseRowDecoder::text($row, 'render_script_file_name'), 'scriptReleaseVersion' => DatabaseRowDecoder::text($row, 'render_script_version')],
                'rawParams' => DatabaseRowDecoder::json($row, 'raw_params'), 'slotBindings' => DatabaseRowDecoder::json($row, 'slot_bindings'),
            ];
        }
        $templates = new \stdClass();
        foreach ($db->fetchAllAssociative('SELECT * FROM veratag_text_templates ORDER BY ref') as $row) {
            $templates->{DatabaseRowDecoder::text($row, 'ref')} = [
                'name' => DatabaseRowDecoder::text($row, 'name'), 'issues' => DatabaseRowDecoder::json($row, 'issues'),
                'texts' => DatabaseRowDecoder::json($row, 'texts'),
            ];
        }
        $items = [];
        foreach ($db->fetchAllAssociative('SELECT * FROM veratag_content_items ORDER BY id') as $row) {
            $disclosed = $row['is_disclosed'];
            $items[DatabaseRowDecoder::number($row, 'page_id')][] = [
                'contentId' => DatabaseRowDecoder::text($row, 'content_id'), 'contentType' => DatabaseRowDecoder::text($row, 'content_type'),
                'contentHtmlTag' => DatabaseRowDecoder::text($row, 'content_html_tag'), 'contentDisplay' => DatabaseRowDecoder::json($row, 'content_display'),
                'disclosureType' => DatabaseRowDecoder::nullableString($row, 'disclosure_type'),
                'configurationRef' => DatabaseRowDecoder::nullableString($row, 'configuration_ref'),
                'shouldBeDisclosed' => $disclosed === null ? null : DatabaseRowDecoder::boolean($row, 'is_disclosed'),
                'issues' => DatabaseRowDecoder::json($row, 'issues'),
            ];
        }
        $pages = [];
        foreach ($db->fetchAllAssociative('SELECT id, page_url FROM veratag_pages ORDER BY id') as $row) {
            $pages[] = ['pageUrl' => DatabaseRowDecoder::text($row, 'page_url'), 'content' => $items[DatabaseRowDecoder::number($row, 'id')] ?? []];
        }
        try {
            $wire = json_encode([
                'channelDetails' => json_decode($channel, false, 128, JSON_THROW_ON_ERROR),
                'configurations' => $configurations, 'placements' => $placements, 'textTemplates' => $templates, 'pages' => $pages,
            ], JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new PersistenceException('Could not read the stored disclosures.', 0, $error);
        }
        return $this->decoder->decode($wire);
    }

    /** @return array{batchId: int, fetchedAt: string, contentCount: int}|null */
    public function latestBatch(): ?array
    {
        $row = $this->entityManager->getConnection()->fetchAssociative('SELECT id, fetched_at, received_content_count FROM veratag_batches ORDER BY id DESC LIMIT 1');
        if ($row === false) {
            return null;
        }
        return [
            'batchId' => DatabaseRowDecoder::number($row, 'id'),
            'fetchedAt' => DatabaseRowDecoder::utc(DatabaseRowDecoder::text($row, 'fetched_at')),
            'contentCount' => DatabaseRowDecoder::number($row, 'received_content_count'),
        ];
    }

    private function lastId(Connection $db): int
    {
        $id = $db->lastInsertId();
        if ((!is_string($id) && !is_int($id)) || !ctype_digit((string) $id) || (int) $id < 1) {
            throw new PersistenceException('Invalid inserted record identifier.');
        }
        return (int) $id;
    }

    public function reset(): void
    {
        $this->clearSnapshot($this->entityManager->getConnection());
    }

    private function clearSnapshot(Connection $db): void
    {
        $db->executeStatement('DELETE FROM veratag_content_item_issues');
        $db->executeStatement('DELETE FROM veratag_content_items');
        $db->executeStatement('DELETE FROM veratag_pages');
        $db->executeStatement('DELETE FROM veratag_configurations');
        $db->executeStatement('DELETE FROM veratag_placements');
        $db->executeStatement('DELETE FROM veratag_text_templates');
        $db->executeStatement('DELETE FROM veratag_batches');
    }
}
