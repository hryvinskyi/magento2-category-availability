<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Refresh;

/**
 * Counts what a few named entries of the queue ask for, and nothing else that is queued
 */
interface NamedRefreshInterface
{
    /**
     * Work through the entries named that are still queued and tell the listeners
     *
     * Waits a few seconds for a refresh that is running to end; an entry that refresh counted is not counted again.
     * When it does not end in time nothing is counted and the entries stay queued.
     *
     * @param list<array{kind:string,entity_id:int}> $named
     * @return int the number of changes stored
     */
    public function refreshNamed(array $named): int;
}
