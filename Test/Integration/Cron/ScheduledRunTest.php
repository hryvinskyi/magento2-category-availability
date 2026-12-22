<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Integration\Cron;

use Hryvinskyi\CategoryAvailability\Cron\QueueNightlyRecount;
use Hryvinskyi\CategoryAvailability\Cron\RefreshQueued;
use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityRefresh;
use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityWriter;
use Hryvinskyi\CategoryAvailability\Test\Integration\Fake\QueueingWhileCountingWriter;
use Hryvinskyi\CategoryAvailability\Test\Integration\Fake\RecordingListener;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The scheduled jobs: the run that works through the queue, and the nightly recount
 */
#[DbIsolation(true)]
class ScheduledRunTest extends TestCase
{
    private const QUEUE = 'hryvinskyi_category_availability_pending';

    public function testTheRefreshCanRunBeforeMenuPublicationIndependentlyOfOtherJobs(): void
    {
        $config = $this->objectManager()->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $group = $config->getJobs()['hryvinskyi_category_availability'] ?? [];
        self::assertIsArray($group);
        self::assertEqualsCanonicalizing([
            'hryvinskyi_category_availability_refresh',
            'hryvinskyi_category_availability_nightly',
        ], array_keys($group));
    }

    /**
     * @var RecordingListener the listener registered in the pool
     */
    private RecordingListener $listener;

    protected function setUp(): void
    {
        $this->listener = RecordingListener::register(
            $this->objectManager(),
            [AvailabilityRefresh::class, RefreshQueued::class]
        );
        $connection = $this->connection();
        $connection->delete($connection->getTableName(self::QUEUE));
    }

    protected function tearDown(): void
    {
        $this->objectManager()->removeSharedInstance(AvailabilityWriter::class);
        $this->objectManager()->removeSharedInstance(AvailabilityRefresh::class);
        $this->objectManager()->removeSharedInstance(RefreshQueued::class);
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'product'),
    ]
    public function testARunWithNothingQueuedWritesNothingAndTellsNoListener(): void
    {
        $this->get(IndexerRegistry::class)->get('catalog_category_product')
            ->reindexList([$this->id('category')]);
        $connection = $this->connection();
        $connection->delete($connection->getTableName(self::QUEUE));

        $profiler = $connection->getProfiler();
        self::assertInstanceOf(\Zend_Db_Profiler::class, $profiler);
        $profiler->setEnabled(true);
        $profiler->clear();
        try {
            $this->job()->execute();
            $writes = array_filter(
                $profiler->getQueryProfiles() ?: [],
                static fn (mixed $query): bool => $query instanceof \Zend_Db_Profiler_Query
                    && preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $query->getQuery()) === 1
                    && str_contains($query->getQuery(), 'hryvinskyi_category_availability')
            );
        } finally {
            $profiler->setEnabled(false);
        }
        $nothingQueued = ['statements written' => count($writes), 'calls told' => count($this->listener->calls())];

        $this->get(PendingQueue::class)->add([['kind' => 'category', 'entity_id' => $this->id('category')]]);
        $this->job()->execute();

        self::assertSame(
            [
                'nothing queued' => ['statements written' => 0, 'calls told' => 0],
                'the category queued' => true,
            ],
            [
                'nothing queued' => $nothingQueued,
                'the category queued' => $this->listener->calls() !== [],
            ]
        );
    }

    public function testAnEntryQueuedWhileARunCountsIsKeptForTheNextRunEvenWhenTheRunHadReadIt(): void
    {
        $queue = $this->get(PendingQueue::class);
        $queue->add([
            ['kind' => 'category', 'entity_id' => 900001],
            ['kind' => 'category', 'entity_id' => 900002],
        ]);
        $writer = $this->objectManager()->create(QueueingWhileCountingWriter::class);
        self::assertInstanceOf(QueueingWhileCountingWriter::class, $writer);
        $writer->whileCounting(static function () use ($queue): void {
            $queue->add([
                ['kind' => 'category', 'entity_id' => 900001],
                ['kind' => 'product', 'entity_id' => 900003],
            ]);
        });
        $this->objectManager()->addSharedInstance($writer, AvailabilityWriter::class);
        $this->objectManager()->removeSharedInstance(AvailabilityRefresh::class);
        $this->objectManager()->removeSharedInstance(RefreshQueued::class);

        $this->job()->execute();

        self::assertSame(
            [
                ['kind' => 'category', 'entity_id' => 900001],
                ['kind' => 'product', 'entity_id' => 900003],
            ],
            $this->queued()
        );
    }

    public function testTheNightlyJobQueuesACountOfEveryCategory(): void
    {
        $this->get(QueueNightlyRecount::class)->execute();

        self::assertSame([['kind' => 'all', 'entity_id' => 0]], $this->queued());
    }

    /**
     * @return RefreshQueued
     */
    private function job(): RefreshQueued
    {
        return $this->get(RefreshQueued::class);
    }

    /**
     * What is queued, without the marks
     *
     * @return list<array{kind: string, entity_id: int}>
     */
    private function queued(): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($connection->getTableName(self::QUEUE), ['kind', 'entity_id'])
            ->order(['kind', 'entity_id']);
        $queued = [];
        foreach ($connection->fetchAll($select) as $row) {
            self::assertIsArray($row);
            self::assertIsString($row['kind']);
            self::assertIsNumeric($row['entity_id']);
            $queued[] = ['kind' => $row['kind'], 'entity_id' => (int) $row['entity_id']];
        }

        return $queued;
    }

    /**
     * @return AdapterInterface&\Zend_Db_Adapter_Abstract
     */
    private function connection(): AdapterInterface
    {
        $connection = $this->get(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);
        self::assertInstanceOf(AdapterInterface::class, $connection);

        return $connection;
    }

    /**
     * A service from the container
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $service = $this->objectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }

    /**
     * @param string $name fixture name
     * @return int
     */
    private function id(string $name): int
    {
        $fixture = DataFixtureStorageManager::getStorage()->get($name);
        self::assertInstanceOf(AbstractModel::class, $fixture);
        $id = $fixture->getId();
        self::assertIsNumeric($id);

        return (int) $id;
    }

    /**
     * @return ObjectManager
     */
    private function objectManager(): ObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);

        return $objectManager;
    }
}
