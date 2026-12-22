<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Api;

/**
 * Counts at once what the request in progress queued, without waiting for the scheduled run
 *
 * It is for a request in which a person changed something and is meant to be called once the answer was sent. Only
 * what this request queued is counted, and only while that is little: a change of many products or categories, a count
 * of everything and whatever other requests queued stay for the scheduled run.
 *
 * @api
 */
interface RequestRecountInterface
{
    /**
     * Count what this request queued and tell the listeners what changed
     *
     * Does nothing when this request queued nothing. Waits a few seconds for a refresh that is running to end; one
     * that takes longer, and a failure, leave what was queued to the scheduled run.
     *
     * @return void
     * @throws \Exception When an index of the platform cannot be brought up to date or a store view be counted
     */
    public function recount(): void;
}
