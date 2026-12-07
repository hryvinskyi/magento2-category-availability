<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Cron;

use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;

/**
 * Once a night, queues a count of every category, which repairs whatever changed without the platform announcing it;
 * the next scheduled run does the count
 */
class QueueNightlyRecount
{
    /**
     * @param PendingQueue $queue
     */
    public function __construct(
        private readonly PendingQueue $queue
    ) {
    }

    /**
     * Queue a count of every category of every store view
     *
     * @return void
     */
    public function execute(): void
    {
        $this->queue->addEverything();
    }
}
