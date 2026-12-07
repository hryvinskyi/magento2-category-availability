<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Data;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;

/**
 * The figures of one category in one store view
 *
 * Only figures a count can give exist: no negative count, no more products in stock than listed, and no product in
 * stock in a category whose branch is marked as having none.
 */
class Availability implements AvailabilityInterface
{
    /**
     * @param int $listedCount
     * @param int $inStockCount
     * @param bool $branchHasStock
     * @throws \InvalidArgumentException when the figures cannot come from a count
     */
    public function __construct(
        private readonly int $listedCount,
        private readonly int $inStockCount,
        private readonly bool $branchHasStock
    ) {
        if ($listedCount < 0 || $inStockCount < 0) {
            throw new \InvalidArgumentException('A count of products cannot be negative.');
        }
        if ($inStockCount > $listedCount) {
            throw new \InvalidArgumentException('A category cannot have more products in stock than it lists.');
        }
        if ($inStockCount > 0 && !$branchHasStock) {
            throw new \InvalidArgumentException('A category with a product in stock has stock in its branch.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getListedCount(): int
    {
        return $this->listedCount;
    }

    /**
     * @inheritDoc
     */
    public function getInStockCount(): int
    {
        return $this->inStockCount;
    }

    /**
     * @inheritDoc
     */
    public function hasStock(): bool
    {
        return $this->inStockCount > 0;
    }

    /**
     * @inheritDoc
     */
    public function hasStockInBranch(): bool
    {
        return $this->branchHasStock;
    }
}
