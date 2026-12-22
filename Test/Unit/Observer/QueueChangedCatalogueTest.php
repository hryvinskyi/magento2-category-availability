<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Observer;

use Hryvinskyi\CategoryAvailability\Model\Intake\CacheTagReader;
use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Hryvinskyi\CategoryAvailability\Model\Queue\QueuedByRequest;
use Hryvinskyi\CategoryAvailability\Observer\QueueChangedCatalogue;
use Magento\Framework\App\Cache\Tag\Resolver;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Queueing a change runs inside the request that made it, and never breaks that request
 */
class QueueChangedCatalogueTest extends TestCase
{
    public function testAQueueThatCannotBeWrittenIsLoggedAndTheChangeGoesOn(): void
    {
        $tags = $this->createMock(Resolver::class);
        $tags->method('getTags')->willReturn(['cat_c_5']);
        $queue = $this->createMock(PendingQueue::class);
        $queue->method('add')->willThrowException(new \RuntimeException('the queue is locked'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');
        $observer = new Observer(['event' => new Event(['object' => new DataObject()])]);

        (new QueueChangedCatalogue($tags, new CacheTagReader(), $queue, new QueuedByRequest(), $logger))
            ->execute($observer);
    }
}
