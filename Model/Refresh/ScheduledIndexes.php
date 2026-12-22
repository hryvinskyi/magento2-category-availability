<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Refresh;

use Magento\Framework\Indexer\IndexerRegistry;

/**
 * Brings the platform's indexes the figures are counted from up to date for a few products
 *
 * An index that is updated on save already holds what the save changed. One that is updated by schedule holds it only
 * after the index cron has run, so it is run here for the products named; the index cron runs it again for them later,
 * which changes nothing.
 */
class ScheduledIndexes
{
    /**
     * @param IndexerRegistry $indexers
     * @param array<array-key,string> $indexerIds The indexes to bring up to date, in the order they are run
     */
    public function __construct(
        private readonly IndexerRegistry $indexers,
        private readonly array $indexerIds = []
    ) {
    }

    /**
     * Run each index that waits for its schedule for the products
     *
     * @param list<int> $productIds
     * @return void
     * @throws \Exception When an index cannot be run
     */
    public function bringUpToDate(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }
        foreach ($this->indexerIds as $indexerId) {
            $indexer = $this->indexers->get($indexerId);
            if ($indexer->isScheduled()) {
                $indexer->reindexList($productIds);
            }
        }
    }
}
