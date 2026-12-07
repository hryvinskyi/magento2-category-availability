<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Refresh;

use Magento\Framework\App\ResourceConnection;
use Magento\Store\Api\GroupRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the category tree of a store view: its root category and every category below it, in one query of the
 * category table
 */
class CategoryTree
{
    /**
     * @param ResourceConnection $resource
     * @param StoreManagerInterface $storeManager
     * @param GroupRepositoryInterface $groups
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly GroupRepositoryInterface $groups
    ) {
    }

    /**
     * The parent of each category of the store view's tree
     *
     * @param int $storeId
     * @return array<int,int> category ID => parent ID; the root's parent is outside the tree
     */
    public function parentsOf(int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('catalog_category_entity');
        $select = $connection->select()
            ->from(['root' => $table], [])
            ->join(
                ['category' => $table],
                'category.entity_id = root.entity_id OR category.path LIKE CONCAT(root.path, \'/%\')',
                ['entity_id', 'parent_id']
            )
            ->where('root.entity_id = ?', $this->rootCategoryId($storeId));

        $parents = [];
        foreach ($connection->fetchPairs($select) as $categoryId => $parentId) {
            if (is_numeric($parentId)) {
                $parents[(int) $categoryId] = (int) $parentId;
            }
        }

        return $parents;
    }

    /**
     * The root category of the store view's group
     *
     * @param int $storeId
     * @return int
     * @throws \Magento\Framework\Exception\NoSuchEntityException when the store view or its group does not exist
     */
    private function rootCategoryId(int $storeId): int
    {
        $groupId = (int) $this->storeManager->getStore($storeId)->getStoreGroupId();

        return (int) $this->groups->get($groupId)->getRootCategoryId();
    }
}
