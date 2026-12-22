<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Observer;

use Hryvinskyi\CategoryAvailability\Model\Intake\CacheTagReader;
use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Hryvinskyi\CategoryAvailability\Model\Queue\QueuedByRequest;
use Magento\Framework\App\Cache\Tag\Resolver;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Queues what a change of the catalogue makes worth counting again, from the cache tags the platform cleans for it
 *
 * Runs inside the request, the save or the indexer that made the change, so it only queues: one statement for the
 * change, on the change's own connection, and nothing is counted here. The tags are read the way the page cache
 * reads them, so an object with a tag strategy of its own is read right; an event without an object is passed over.
 * What was queued is also remembered for the length of the request, for a request that counts its own change. A
 * failure to queue is logged and never reaches the code that made the change.
 */
class QueueChangedCatalogue implements ObserverInterface
{
    /**
     * @param Resolver $tags
     * @param CacheTagReader $reader
     * @param PendingQueue $queue
     * @param QueuedByRequest $queued
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Resolver $tags,
        private readonly CacheTagReader $reader,
        private readonly PendingQueue $queue,
        private readonly QueuedByRequest $queued,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $object = $observer->getEvent()->getData('object');
        if (!is_object($object)) {
            return;
        }

        try {
            $entries = $this->reader->entriesFor($this->tags->getTags($object));
            $this->queue->add($entries);
            $this->queued->note($entries);
        } catch (\Throwable $exception) {
            $this->logger->error(
                'A change of the catalogue could not be queued for a recount of category availability: '
                . $exception->getMessage(),
                ['exception' => $exception]
            );
        }
    }
}
