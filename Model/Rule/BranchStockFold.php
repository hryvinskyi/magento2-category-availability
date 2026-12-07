<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Rule;

/**
 * Works out which categories of a tree have stock in their branch
 *
 * A category has stock in its branch when it has a product in stock itself or a category below it has stock in its
 * branch. An anchor category already counts the products below it, but a category that is not an anchor does not,
 * while a visitor still reaches those products through it.
 */
class BranchStockFold
{
    /**
     * Mark every category of a tree by whether it or a category below it has a product in stock
     *
     * @param array<int,int> $parents category ID => parent ID, for every category of the tree; a parent outside the
     *     tree ends the climb
     * @param list<int> $stocked the categories with a product in stock of their own; one outside the tree is passed
     *     over
     * @return array<int,bool> category ID => whether it or a category below it has a product in stock, for every
     *     category of the tree
     */
    public function fold(array $parents, array $stocked): array
    {
        $marks = array_fill_keys(array_keys($parents), false);
        foreach ($stocked as $categoryId) {
            $current = $categoryId;
            while (array_key_exists($current, $marks) && !$marks[$current]) {
                $marks[$current] = true;
                $current = $parents[$current];
            }
        }

        return $marks;
    }
}
