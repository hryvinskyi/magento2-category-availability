<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Observer;

use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Queues a count of every category when a store view is created, so the new store view has figures after the next
 * run; a failure to queue is logged and never reaches the code that created the store view
 */
class QueueNewStoreView implements ObserverInterface
{
    /**
     * @param PendingQueue $queue
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly PendingQueue $queue,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        try {
            $this->queue->addEverything();
        } catch (\Throwable $exception) {
            $this->logger->error(
                'A new store view could not be queued for a count of category availability: '
                . $exception->getMessage(),
                ['exception' => $exception]
            );
        }
    }
}
