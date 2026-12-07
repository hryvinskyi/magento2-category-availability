<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Counting;

use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\App\ResourceConnection;

/**
 * Counts, in one query per store view, the products each category lists and how many of them are in stock
 *
 * A category lists what the store view's category index holds for it with a visibility in the catalogue. The index
 * already holds only enabled products of the store view's website, and, for an anchor category, the products of the
 * categories below it; it does not look at stock and also holds products visible in search only, so the visibility is
 * filtered here and the stock of the website is joined here. The platform's stock join adds a column, so the products
 * are listed in a subselect and counted over it.
 */
class ListedProductCounter
{
    private const CATALOGUE_VISIBILITIES = [Visibility::VISIBILITY_IN_CATALOG, Visibility::VISIBILITY_BOTH];

    /**
     * @param ResourceConnection $resource
     * @param TableMaintainer $indexTables
     * @param WebsiteStockStatus $stock
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly TableMaintainer $indexTables,
        private readonly WebsiteStockStatus $stock
    ) {
    }

    /**
     * The figures of the categories that list at least one product; a category missing from the answer lists none
     *
     * @param int $storeId
     * @param list<int>|null $categoryIds null counts every category of the store view
     * @return array<int, array{listed: int, inStock: int}> keyed by category ID
     */
    public function count(int $storeId, ?array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $listing = $connection->select()
            ->from(['listing' => $this->indexTables->getMainTable($storeId)], ['category_id', 'product_id'])
            ->where('listing.store_id = ?', $storeId)
            ->where('listing.visibility IN (?)', self::CATALOGUE_VISIBILITIES);
        if ($categoryIds !== null) {
            $listing->where('listing.category_id IN (?)', $categoryIds);
        }
        $this->stock->join($listing, 'listing.product_id', $storeId);

        $counts = $connection->select()
            ->from(
                ['listed' => $listing],
                [
                    'category_id',
                    'listed_count' => 'COUNT(DISTINCT listed.product_id)',
                    'in_stock_count' => 'COUNT(DISTINCT CASE WHEN listed.' . WebsiteStockStatus::SALABLE_COLUMN
                        . ' = 1 THEN listed.product_id END)',
                ]
            )
            ->group('listed.category_id');

        $figures = [];
        foreach ($connection->fetchAll($counts) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $figures[$this->integer($row['category_id'] ?? null)] = [
                'listed' => $this->integer($row['listed_count'] ?? null),
                'inStock' => $this->integer($row['in_stock_count'] ?? null),
            ];
        }

        return $figures;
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
            throw new \UnexpectedValueException('A product count read from the category index is not a number.');
        }

        return (int) $value;
    }
}
