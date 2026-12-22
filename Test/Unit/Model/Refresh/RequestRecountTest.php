<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Refresh;

use Hryvinskyi\CategoryAvailability\Model\Queue\QueuedByRequest;
use Hryvinskyi\CategoryAvailability\Model\Refresh\NamedRefreshInterface;
use Hryvinskyi\CategoryAvailability\Model\Refresh\RequestRecount;
use Hryvinskyi\CategoryAvailability\Model\Refresh\ScheduledIndexes;
use Magento\Framework\Indexer\IndexerInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use PHPUnit\Framework\TestCase;

/**
 * Counting at once what a request queued: the products' figures come from the platform's indexes, so an index that
 * waits for a schedule is brought up to date for them first
 */
class RequestRecountTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $done = [];

    public function testAnIndexThatWaitsForItsScheduleIsRunForTheProductsBeforeTheCountAndWhatItQueuesIsCounted(): void
    {
        $queued = new QueuedByRequest();
        $queued->note([['kind' => 'product', 'entity_id' => 7]]);

        $this->recount($queued, [
            'on save' => $this->index('on save', false, $queued),
            'by schedule' => $this->index('by schedule', true, $queued),
        ])->recount();

        self::assertSame(['by schedule ran for [7]', 'counted {"category":31,"product":7}'], $this->done);
    }

    public function testARequestThatQueuedNothingRunsNoIndexAndCountsNothing(): void
    {
        $queued = new QueuedByRequest();

        $this->recount($queued, ['by schedule' => $this->index('by schedule', true, $queued)])->recount();

        self::assertSame([], $this->done);
    }

    /**
     * An index that, as the platform's do, announces the category the products are listed in once it ran
     */
    private function index(string $name, bool $scheduled, QueuedByRequest $queued): IndexerInterface
    {
        $index = $this->createStub(IndexerInterface::class);
        $index->method('isScheduled')->willReturn($scheduled);
        $index->method('reindexList')->willReturnCallback(function (array $ids) use ($name, $queued): void {
            $this->done[] = $name . ' ran for ' . (string)json_encode($ids);
            $queued->note([['kind' => 'category', 'entity_id' => 31]]);
        });

        return $index;
    }

    /**
     * @param array<string, IndexerInterface> $indexes
     */
    private function recount(QueuedByRequest $queued, array $indexes): RequestRecount
    {
        $registry = $this->createStub(IndexerRegistry::class);
        $registry->method('get')->willReturnCallback(
            static fn (string $id): IndexerInterface => $indexes[$id]
        );
        $refresh = $this->createStub(NamedRefreshInterface::class);
        $refresh->method('refreshNamed')->willReturnCallback(function (array $entries): int {
            $this->done[] = 'counted ' . (string)json_encode(array_column($entries, 'entity_id', 'kind'));

            return 0;
        });

        return new RequestRecount($queued, new ScheduledIndexes($registry, array_keys($indexes)), $refresh);
    }
}
