<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Api\Data;

/**
 * A stored change of one category's availability in one store view
 *
 * A category that had no stored figures reads as listing nothing before; one whose figures were removed reads as
 * listing nothing after.
 *
 * @api
 */
interface AvailabilityChangeInterface
{
    /**
     * The store view whose figures changed
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * The category whose figures changed
     *
     * @return int
     */
    public function getCategoryId(): int;

    /**
     * The figures before the change
     *
     * @return AvailabilityInterface
     */
    public function getBefore(): AvailabilityInterface;

    /**
     * The figures after the change
     *
     * @return AvailabilityInterface
     */
    public function getAfter(): AvailabilityInterface;

    /**
     * What the change means to a visitor
     *
     * @return ChangeKind
     */
    public function getKind(): ChangeKind;
}
