<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Data;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterfaceFactory;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterfaceFactory;
use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;

/**
 * The typed factory of the module's values, over the factories the platform generates for their contracts
 */
class AvailabilityFactoryAdapter implements AvailabilityFactoryInterface
{
    /**
     * @param AvailabilityInterfaceFactory $availabilities
     * @param AvailabilityChangeInterfaceFactory $changes
     */
    public function __construct(
        private readonly AvailabilityInterfaceFactory $availabilities,
        private readonly AvailabilityChangeInterfaceFactory $changes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function createAvailability(int $listedCount, int $inStockCount, bool $branchHasStock): AvailabilityInterface
    {
        return $this->availabilities->create([
            'listedCount' => $listedCount,
            'inStockCount' => $inStockCount,
            'branchHasStock' => $branchHasStock,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function createChange(
        int $storeId,
        int $categoryId,
        AvailabilityInterface $before,
        AvailabilityInterface $after,
        ChangeKind $kind
    ): AvailabilityChangeInterface {
        return $this->changes->create([
            'storeId' => $storeId,
            'categoryId' => $categoryId,
            'before' => $before,
            'after' => $after,
            'kind' => $kind,
        ]);
    }
}
