<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Queue;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Sql\ExpressionFactory;

/**
 * What has to be counted again: categories, products whose categories have to be counted, or everything
 *
 * Every queueing of an entry raises its mark, and a run removes an entry only with the mark it read. An entry queued
 * again while a run counts therefore stays for the next run, whether or not that run had read it. Entries are
 * written on the connection of the change that queues them, so an entry queued inside a transaction that is rolled
 * back goes with it.
 */
class PendingQueue
{
    public const CATEGORY = 'category';
    public const PRODUCT = 'product';
    public const EVERYTHING = 'all';

    private const TABLE = 'hryvinskyi_category_availability_pending';
    private const CHUNK = 1000;

    /**
     * @param ResourceConnection $resource
     * @param ExpressionFactory $expressions Creates the raised mark of the statement
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ExpressionFactory $expressions
    ) {
    }

    /**
     * Queue entries, raising the mark of those already queued
     *
     * @param list<array{kind:string,entity_id:int}> $entries
     * @return void
     */
    public function add(array $entries): void
    {
        if ($entries === []) {
            return;
        }

        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        foreach (array_chunk($entries, self::CHUNK) as $chunk) {
            $connection->insertOnDuplicate(
                $table,
                array_map(
                    static fn (array $entry): array => [
                        'kind' => $entry['kind'],
                        'entity_id' => $entry['entity_id'],
                    ],
                    $chunk
                ),
                ['mark' => $this->expressions->create(['expression' => 'mark + 1'])]
            );
        }
    }

    /**
     * Queue a count of every category of every store view
     *
     * @return void
     */
    public function addEverything(): void
    {
        $this->add([['kind' => self::EVERYTHING, 'entity_id' => 0]]);
    }

    /**
     * Everything queued, with the mark each entry has now
     *
     * @return list<array{kind:string,entity_id:int,mark:int}>
     */
    public function read(): array
    {
        return $this->entries($this->queued());
    }

    /**
     * Those of the entries named that are queued, with the mark each has now
     *
     * @param list<array{kind:string,entity_id:int}> $named
     * @return list<array{kind:string,entity_id:int,mark:int}>
     */
    public function readNamed(array $named): array
    {
        $ids = [];
        foreach ($named as $entry) {
            $ids[$entry['kind']][] = $entry['entity_id'];
        }
        $entries = [];
        foreach ($ids as $kind => $entityIds) {
            array_push($entries, ...$this->entries(
                $this->queued()->where('kind = ?', $kind)->where('entity_id IN (?)', $entityIds)
            ));
        }

        return $entries;
    }

    /**
     * Remove the entries a run read, each only while it still has the mark the run read
     *
     * @param list<array{kind:string,entity_id:int,mark:int}> $entries
     * @return void
     */
    public function remove(array $entries): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        foreach (array_chunk($entries, self::CHUNK) as $chunk) {
            $conditions = [];
            foreach ($chunk as $entry) {
                $conditions[] = sprintf(
                    '(%s AND entity_id = %d AND mark = %d)',
                    $connection->quoteInto('kind = ?', $entry['kind']),
                    $entry['entity_id'],
                    $entry['mark']
                );
            }
            $connection->delete($table, implode(' OR ', $conditions));
        }
    }

    /**
     * The select of what is queued
     *
     * @return Select
     */
    private function queued(): Select
    {
        return $this->resource->getConnection()->select()->from(
            $this->resource->getTableName(self::TABLE),
            ['kind', 'entity_id', 'mark']
        );
    }

    /**
     * The entries a select finds
     *
     * @param Select $select
     * @return list<array{kind:string,entity_id:int,mark:int}>
     */
    private function entries(Select $select): array
    {
        $entries = [];
        foreach ($this->resource->getConnection()->fetchAll($select) as $row) {
            if (!is_array($row) || !is_string($row['kind'] ?? null)
                || !is_numeric($row['entity_id'] ?? null) || !is_numeric($row['mark'] ?? null)
            ) {
                continue;
            }
            $entries[] = ['kind' => $row['kind'], 'entity_id' => (int) $row['entity_id'], 'mark' => (int) $row['mark']];
        }

        return $entries;
    }
}
