<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Refresh;

use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Framework\App\ResourceConnection;

/**
 * Finds the categories that list products now, in the category index of the store views
 *
 * An anchor category lists the products of the categories below it, so the anchor categories above a product's own
 * categories are among those found. A category a product has left is no longer found here once the index is updated;
 * it is queued by the change that took the product out.
 */
class ProductCategories
{
    /**
     * @param ResourceConnection $resource
     * @param TableMaintainer $indexTables
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly TableMaintainer $indexTables
    ) {
    }

    /**
     * The categories that list any of the products in any of the store views
     *
     * @param list<int> $productIds
     * @param list<int> $storeIds
     * @return list<int>
     */
    public function listing(array $productIds, array $storeIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $categories = [];
        foreach ($storeIds as $storeId) {
            $select = $connection->select()
                ->distinct()
                ->from($this->indexTables->getMainTable($storeId), ['category_id'])
                ->where('store_id = ?', $storeId)
                ->where('product_id IN (?)', $productIds);
            foreach ($connection->fetchCol($select) as $categoryId) {
                if (is_numeric($categoryId)) {
                    $categories[(int) $categoryId] = true;
                }
            }
        }

        return array_keys($categories);
    }
}
