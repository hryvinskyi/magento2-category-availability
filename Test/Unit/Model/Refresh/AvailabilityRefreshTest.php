<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Refresh;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityChangeListenerInterface;
use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityRefresh;
use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityWriter;
use Hryvinskyi\CategoryAvailability\Model\Refresh\ProductCategories;
use Hryvinskyi\CategoryAvailability\Model\Rule\RecountScope;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * A scheduled run of the queue: one at a time, and listeners only hear of changes that were stored
 */
class AvailabilityRefreshTest extends TestCase
{
    /**
     * @var PendingQueue&MockObject
     */
    private MockObject $queue;

    /**
     * @var AvailabilityWriter&MockObject
     */
    private MockObject $writer;

    /**
     * @var LockManagerInterface&MockObject
     */
    private MockObject $locks;

    /**
     * @var AvailabilityChangeListenerInterface&MockObject
     */
    private MockObject $listeners;

    protected function setUp(): void
    {
        $this->queue = $this->createMock(PendingQueue::class);
        $this->writer = $this->createMock(AvailabilityWriter::class);
        $this->locks = $this->createMock(LockManagerInterface::class);
        $this->listeners = $this->createMock(AvailabilityChangeListenerInterface::class);
    }

    public function testARunEndsWithoutReadingTheQueueWhileAnotherRunHoldsTheLock(): void
    {
        $this->locks->method('lock')->willReturn(false);
        $this->queue->expects(self::never())->method('read');
        $this->writer->expects(self::never())->method('write');

        self::assertSame(0, $this->refresh()->refreshQueued());
    }

    public function testListenersAreNotToldWhenTheEntriesReadChangedNothing(): void
    {
        $this->locks->method('lock')->willReturn(true);
        $this->queue->method('read')->willReturn([['kind' => 'category', 'entity_id' => 4, 'mark' => 1]]);
        $this->writer->method('write')->willReturn([]);
        $this->listeners->expects(self::never())->method('onAvailabilityChanged');

        self::assertSame(0, $this->refresh()->refreshQueued());
    }

    /**
     * @return AvailabilityRefresh
     */
    private function refresh(): AvailabilityRefresh
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStores')->willReturn([1 => $store]);

        return new AvailabilityRefresh(
            $this->queue,
            new RecountScope(),
            $this->createMock(ProductCategories::class),
            $this->writer,
            $stores,
            $this->locks,
            $this->listeners
        );
    }
}
