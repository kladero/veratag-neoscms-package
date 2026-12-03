<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Persistence;

use Doctrine\ORM\EntityManagerInterface;

final readonly class PushLogRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function record(string $instruction, ?string $ref, bool $success, ?string $message): void
    {
        $this->entityManager->getConnection()->insert('veratag_push_received_log', [
            'received_at' => gmdate('Y-m-d H:i:s'), 'instruction' => substr($instruction, 0, 64),
            'ref_value' => $ref === null ? null : mb_substr($ref, 0, 191),
            'applied_successfully' => $success ? 1 : 0, 'error_message' => $message,
        ]);
    }

    /** @return list<array{id: int, receivedAt: string, instruction: string, ref: ?string, appliedSuccessfully: bool, errorMessage: ?string}> */
    public function page(int $offset, int $limit): array
    {
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            sprintf('SELECT * FROM veratag_push_received_log ORDER BY id DESC LIMIT %d OFFSET %d', $limit, $offset)
        );
        return array_map($this->entry(...), $rows);
    }

    public function count(): int
    {
        return DatabaseRowDecoder::number(['total' => $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM veratag_push_received_log')], 'total');
    }

    /** @return array{id: int, receivedAt: string, instruction: string, ref: ?string, appliedSuccessfully: bool, errorMessage: ?string}|null */
    public function latest(?bool $successful = null): ?array
    {
        $where = $successful === null ? '' : ' WHERE applied_successfully = ' . ($successful ? 1 : 0);
        $row = $this->entityManager->getConnection()->fetchAssociative('SELECT * FROM veratag_push_received_log' . $where . ' ORDER BY id DESC LIMIT 1');
        return $row === false ? null : $this->entry($row);
    }

    public function clear(): void
    {
        $this->entityManager->getConnection()->executeStatement('DELETE FROM veratag_push_received_log');
    }

    /**
     * @param array<string,mixed> $row Driver boundary.
     * @return array{id: int, receivedAt: string, instruction: string, ref: ?string, appliedSuccessfully: bool, errorMessage: ?string}
     */
    private function entry(array $row): array
    {
        return [
            'id' => DatabaseRowDecoder::number($row, 'id'),
            'receivedAt' => DatabaseRowDecoder::utc(DatabaseRowDecoder::text($row, 'received_at')),
            'instruction' => DatabaseRowDecoder::text($row, 'instruction'),
            'ref' => DatabaseRowDecoder::nullableString($row, 'ref_value'),
            'appliedSuccessfully' => DatabaseRowDecoder::boolean($row, 'applied_successfully'),
            'errorMessage' => DatabaseRowDecoder::nullableString($row, 'error_message'),
        ];
    }
}
