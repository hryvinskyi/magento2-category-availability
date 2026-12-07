<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Data;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;

/**
 * Creates the values the module answers with: a category's figures and a change of them
 */
interface AvailabilityFactoryInterface
{
    /**
     * The figures of a category
     *
     * @param int $listedCount
     * @param int $inStockCount
     * @param bool $branchHasStock
     * @return AvailabilityInterface
     * @throws \InvalidArgumentException when the figures cannot come from a count
     */
    public function createAvailability(
        int $listedCount,
        int $inStockCount,
        bool $branchHasStock
    ): AvailabilityInterface;

    /**
     * A change of a category's figures
     *
     * @param int $storeId
     * @param int $categoryId
     * @param AvailabilityInterface $before
     * @param AvailabilityInterface $after
     * @param ChangeKind $kind
     * @return AvailabilityChangeInterface
     */
    public function createChange(
        int $storeId,
        int $categoryId,
        AvailabilityInterface $before,
        AvailabilityInterface $after,
        ChangeKind $kind
    ): AvailabilityChangeInterface;
}
