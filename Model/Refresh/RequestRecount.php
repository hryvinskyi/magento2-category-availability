<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Refresh;

use Hryvinskyi\CategoryAvailability\Api\RequestRecountInterface;
use Hryvinskyi\CategoryAvailability\Model\Queue\QueuedByRequest;

/**
 * Counts what the request in progress queued, over indexes brought up to date for the products it queued
 *
 * What the indexes announce while they run is queued by the same request, so it is counted with the rest: a product
 * that left a category names that category only then.
 */
class RequestRecount implements RequestRecountInterface
{
    /**
     * @param QueuedByRequest $queued
     * @param ScheduledIndexes $indexes
     * @param NamedRefreshInterface $refresh
     */
    public function __construct(
        private readonly QueuedByRequest $queued,
        private readonly ScheduledIndexes $indexes,
        private readonly NamedRefreshInterface $refresh
    ) {
    }

    /**
     * @inheritDoc
     */
    public function recount(): void
    {
        $this->indexes->bringUpToDate($this->queued->products());
        $entries = $this->queued->take();
        if ($entries !== []) {
            $this->refresh->refreshNamed($entries);
        }
    }
}
