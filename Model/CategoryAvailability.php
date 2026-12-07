<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Model\Data\AvailabilityFactoryInterface;
use Hryvinskyi\CategoryAvailability\Model\ResourceModel\AvailabilityTable;

/**
 * Reads the stored figures; a category without a row lists nothing and has no stock in its branch
 */
class CategoryAvailability implements CategoryAvailabilityInterface
{
    /**
     * @param AvailabilityTable $table
     * @param AvailabilityFactoryInterface $values
     */
    public function __construct(
        private readonly AvailabilityTable $table,
        private readonly AvailabilityFactoryInterface $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forCategory(int $storeId, int $categoryId): AvailabilityInterface
    {
        return $this->forCategories($storeId, [$categoryId])[$categoryId];
    }

    /**
     * @inheritDoc
     */
    public function forCategories(int $storeId, array $categoryIds): array
    {
        $stored = $this->table->read($storeId, $categoryIds);
        $answers = [];
        foreach ($categoryIds as $categoryId) {
            $answers[$categoryId] = $stored[$categoryId] ?? $this->values->createAvailability(0, 0, false);
        }

        return $answers;
    }
}
