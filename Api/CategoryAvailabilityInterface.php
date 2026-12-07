<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Api;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;

/**
 * Reads the stored availability of categories; counts nothing
 *
 * @api
 */
interface CategoryAvailabilityInterface
{
    /**
     * The availability of one category in a store view; a category without stored figures answers 0 and 0
     *
     * @param int $storeId
     * @param int $categoryId
     * @return AvailabilityInterface
     */
    public function forCategory(int $storeId, int $categoryId): AvailabilityInterface;

    /**
     * The availability of several categories in a store view, read at once
     *
     * @param int $storeId
     * @param list<int> $categoryIds
     * @return array<int, AvailabilityInterface> keyed by category ID; a category without stored figures answers 0
     *     and 0
     */
    public function forCategories(int $storeId, array $categoryIds): array;
}
