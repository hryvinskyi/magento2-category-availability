<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Api\Data;

/**
 * How many products a category lists in a store view and how many of them a visitor can buy
 *
 * A category lists the enabled products of the store view's website that are assigned to it (or, for an anchor
 * category, to a category below it) and are visible in the catalogue; a listed product is in stock when the stock of
 * that website says it can be sold.
 *
 * @api
 */
interface AvailabilityInterface
{
    /**
     * Products the category's own page lists
     *
     * @return int
     */
    public function getListedCount(): int;

    /**
     * Listed products that are in stock
     *
     * @return int
     */
    public function getInStockCount(): int;

    /**
     * True when a visitor can buy at least one product the category's own page lists
     *
     * @return bool
     */
    public function hasStock(): bool;

    /**
     * True when a visitor can buy something in the category or in a category below it
     *
     * @return bool
     */
    public function hasStockInBranch(): bool;
}
