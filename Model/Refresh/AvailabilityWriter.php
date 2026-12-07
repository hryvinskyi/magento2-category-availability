<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Refresh;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Model\Counting\ListedProductCounter;
use Hryvinskyi\CategoryAvailability\Model\Data\AvailabilityFactoryInterface;
use Hryvinskyi\CategoryAvailability\Model\ResourceModel\AvailabilityTable;
use Hryvinskyi\CategoryAvailability\Model\Rule\BranchStockFold;
use Hryvinskyi\CategoryAvailability\Model\Rule\ChangeClassifier;

/**
 * Counts a store view's categories again and stores what differs
 *
 * The categories asked for are counted; every other category of the store view keeps its stored counts. The stock in
 * each branch is then worked out over the store view's whole tree, so a category above the counted ones whose branch
 * changed is stored and reported too. A category that lists nothing and has no stock in its branch has no row; one
 * whose branch has stock keeps a row even when it lists nothing itself. A row of a category no longer in the store
 * view's tree is removed. A row that did not change is neither written nor reported.
 */
class AvailabilityWriter
{
    /**
     * @param CategoryTree $tree
     * @param ListedProductCounter $counter
     * @param AvailabilityTable $table
     * @param BranchStockFold $fold
     * @param ChangeClassifier $classifier
     * @param AvailabilityFactoryInterface $values
     */
    public function __construct(
        private readonly CategoryTree $tree,
        private readonly ListedProductCounter $counter,
        private readonly AvailabilityTable $table,
        private readonly BranchStockFold $fold,
        private readonly ChangeClassifier $classifier,
        private readonly AvailabilityFactoryInterface $values
    ) {
    }

    /**
     * Counts again and stores what differs
     *
     * @param int $storeId
     * @param list<int>|null $categoryIds null counts every category
     * @return list<AvailabilityChangeInterface> one entry per stored row that changed, was added or was removed
     */
    public function write(int $storeId, ?array $categoryIds): array
    {
        $parents = $this->tree->parentsOf($storeId);
        $stored = $this->table->read($storeId, null);
        $figures = $this->figures($parents, $stored, $this->counter->count($storeId, $categoryIds), $categoryIds);
        $branches = $this->fold->fold(
            $parents,
            array_keys(array_filter($figures, static fn (array $own): bool => $own['inStock'] > 0))
        );

        $none = $this->values->createAvailability(0, 0, false);
        $changes = [];
        $kept = [];
        $removed = [];
        foreach (array_keys($parents + $stored) as $categoryId) {
            $before = $stored[$categoryId] ?? $none;
            $after = isset($figures[$categoryId])
                ? $this->values->createAvailability(
                    $figures[$categoryId]['listed'],
                    $figures[$categoryId]['inStock'],
                    $branches[$categoryId] ?? false
                )
                : $none;
            $kind = $this->classifier->classify($before, $after);
            if ($kind === null) {
                continue;
            }
            if ($this->hasRow($after)) {
                $kept[$categoryId] = $after;
            } else {
                $removed[] = $categoryId;
            }
            $changes[] = $this->values->createChange($storeId, $categoryId, $before, $after, $kind);
        }

        if ($changes !== []) {
            $this->table->replace($storeId, $kept, $removed);
        }

        return $changes;
    }

    /**
     * Each category's own counts: counted now when it was asked for, as stored otherwise
     *
     * @param array<int,int> $parents the store view's tree
     * @param array<int,AvailabilityInterface> $stored
     * @param array<int,array{listed:int,inStock:int}> $counted
     * @param list<int>|null $categoryIds the categories counted now; null for all
     * @return array<int, array{listed: int, inStock: int}> keyed by category ID, for every category of the tree
     */
    private function figures(array $parents, array $stored, array $counted, ?array $categoryIds): array
    {
        $recounted = $categoryIds === null ? null : array_fill_keys($categoryIds, true);
        $figures = [];
        foreach (array_keys($parents) as $categoryId) {
            if ($recounted === null || isset($recounted[$categoryId])) {
                $figures[$categoryId] = $counted[$categoryId] ?? ['listed' => 0, 'inStock' => 0];
                continue;
            }
            $kept = $stored[$categoryId] ?? null;
            $figures[$categoryId] = [
                'listed' => $kept?->getListedCount() ?? 0,
                'inStock' => $kept?->getInStockCount() ?? 0,
            ];
        }

        return $figures;
    }

    /**
     * A category has a row while it lists a product or has stock in its branch
     *
     * @param AvailabilityInterface $availability
     * @return bool
     */
    private function hasRow(AvailabilityInterface $availability): bool
    {
        return $availability->getListedCount() > 0 || $availability->hasStockInBranch();
    }
}
