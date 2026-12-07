<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\ResourceModel;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Model\Data\AvailabilityFactoryInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * The stored figures of categories, one row per store view and category
 */
class AvailabilityTable
{
    private const TABLE = 'hryvinskyi_category_availability';
    private const CHUNK = 1000;

    /**
     * @param ResourceConnection $resource
     * @param AvailabilityFactoryInterface $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly AvailabilityFactoryInterface $values
    ) {
    }

    /**
     * The stored figures of a store view's categories
     *
     * @param int $storeId
     * @param list<int>|null $categoryIds null reads every stored category of the store view
     * @return array<int, AvailabilityInterface> keyed by category ID; a category without a row is missing
     */
    public function read(int $storeId, ?array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(self::TABLE),
                ['category_id', 'listed_count', 'in_stock_count', 'branch_has_stock']
            )
            ->where('store_id = ?', $storeId);
        if ($categoryIds !== null) {
            $select->where('category_id IN (?)', $categoryIds);
        }

        $stored = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $stored[$this->integer($row['category_id'] ?? null)] = $this->values->createAvailability(
                $this->integer($row['listed_count'] ?? null),
                $this->integer($row['in_stock_count'] ?? null),
                $this->integer($row['branch_has_stock'] ?? null) === 1
            );
        }

        return $stored;
    }

    /**
     * Store the figures of some categories and remove the rows of others, at once
     *
     * @param int $storeId
     * @param array<int,AvailabilityInterface> $figures keyed by category ID
     * @param list<int> $removed
     * @return void
     * @throws \Throwable when a statement fails; nothing is stored then
     */
    public function replace(int $storeId, array $figures, array $removed): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        $rows = [];
        foreach ($figures as $categoryId => $availability) {
            $rows[] = [
                'store_id' => $storeId,
                'category_id' => $categoryId,
                'listed_count' => $availability->getListedCount(),
                'in_stock_count' => $availability->getInStockCount(),
                'branch_has_stock' => (int) $availability->hasStockInBranch(),
            ];
        }

        $connection->beginTransaction();
        try {
            foreach (array_chunk($rows, self::CHUNK) as $chunk) {
                $connection->insertOnDuplicate(
                    $table,
                    $chunk,
                    ['listed_count', 'in_stock_count', 'branch_has_stock']
                );
            }
            foreach (array_chunk($removed, self::CHUNK) as $chunk) {
                $connection->delete($table, ['store_id = ?' => $storeId, 'category_id IN (?)' => $chunk]);
            }
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * A numeric column as an integer
     *
     * @param mixed $value a numeric column as the connection returns it
     * @return int
     * @throws \UnexpectedValueException when the column is not a number
     */
    private function integer(mixed $value): int
    {
        if (!is_numeric($value)) {
            throw new \UnexpectedValueException('A stored availability figure is not a number.');
        }

        return (int) $value;
    }
}
