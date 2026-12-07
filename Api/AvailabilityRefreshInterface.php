<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Api;

/**
 * Brings the stored availability up to date with the catalogue and tells the listeners what changed
 *
 * One refresh runs at a time. What is queued while a refresh counts stays queued for the next one.
 *
 * @api
 */
interface AvailabilityRefreshInterface
{
    /**
     * Count every category of every store view now and tell the listeners
     *
     * Waits for a refresh that is running to end.
     *
     * @return array<int, int> the number of changes stored, keyed by store view ID, for every store view
     * @throws \Magento\Framework\Exception\LocalizedException when a running refresh does not end in time
     */
    public function refreshAll(): array;

    /**
     * Work through what is queued and tell the listeners
     *
     * Ends at once when another refresh is running, or when nothing is queued.
     *
     * @return int the number of changes stored
     */
    public function refreshQueued(): int;
}
