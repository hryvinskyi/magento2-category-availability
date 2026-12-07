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
 * A stored change of one category's figures in one store view
 */
class AvailabilityChange implements AvailabilityChangeInterface
{
    /**
     * @param int $storeId
     * @param int $categoryId
     * @param AvailabilityInterface $before
     * @param AvailabilityInterface $after
     * @param ChangeKind $kind
     */
    public function __construct(
        private readonly int $storeId,
        private readonly int $categoryId,
        private readonly AvailabilityInterface $before,
        private readonly AvailabilityInterface $after,
        private readonly ChangeKind $kind
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    /**
     * @inheritDoc
     */
    public function getBefore(): AvailabilityInterface
    {
        return $this->before;
    }

    /**
     * @inheritDoc
     */
    public function getAfter(): AvailabilityInterface
    {
        return $this->after;
    }

    /**
     * @inheritDoc
     */
    public function getKind(): ChangeKind
    {
        return $this->kind;
    }
}
