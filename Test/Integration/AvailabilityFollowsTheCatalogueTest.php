<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Integration;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;
use Hryvinskyi\CategoryAvailability\Api\RequestRecountInterface;
use Hryvinskyi\CategoryAvailability\Cron\RefreshQueued;
use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Hryvinskyi\CategoryAvailability\Model\Queue\QueuedByRequest;
use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityRefresh;
use Hryvinskyi\CategoryAvailability\Setup\Patch\Data\QueueFirstCount;
use Hryvinskyi\CategoryAvailability\Test\Integration\Fake\RecordingListener;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * Availability follows changes of the catalogue made the way the shop makes them, through the platform's own signal
 * and the scheduled run
 *
 * The saves commit, so that the work the platform does after a commit (the indexers, the events of a new store
 * view) happens as it does in the shop; every test removes the rows it left in the module's tables.
 */
#[DbIsolation(false)]
class AvailabilityFollowsTheCatalogueTest extends TestCase
{
    private const INDEXES = ['cataloginventory_stock', 'catalog_category_product', 'catalog_product_category'];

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
        $this->emptyTable('hryvinskyi_category_availability_pending');
        $this->emptyTable('hryvinskyi_category_availability');
    }

    protected function tearDown(): void
    {
        $this->emptyTable('hryvinskyi_category_availability_pending');
        $this->emptyTable('hryvinskyi_category_availability');
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'product'),
    ]
    public function testACategoryWhoseOnlyProductGoesOutOfStockIsReportedEmptyOnceWithinTwoRuns(): void
    {
        $this->reindex('category');
        $this->runUntilNothingIsQueued();
        $inStockBefore = $this->availability($this->storeId(), 'category')[1];
        $this->listener->forget();

        $this->saveOutOfStockAsAnAdminDoes('product');
        $runs = $this->runUntilNothingIsQueued();

        self::assertSame(
            [
                'in stock before' => 1,
                'in stock after' => 0,
                'told of the category' => [ChangeKind::BecameEmpty],
                'runs' => true,
            ],
            [
                'in stock before' => $inStockBefore,
                'in stock after' => $this->availability($this->storeId(), 'category')[1],
                'told of the category' => $this->kindsToldFor($this->storeId(), $this->id('category')),
                'runs' => $runs <= 2,
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['is_anchor' => 1], as: 'parent'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$parent.id$'], as: 'child'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$child.id$']], as: 'product'),
    ]
    public function testAProductTakenOutOfItsOnlyCategoryIsNoLongerCountedThereNorInItsAnchorParent(): void
    {
        $this->reindex('parent', 'child');
        $this->runUntilNothingIsQueued();
        $before = [
            $this->availability($this->storeId(), 'child')[0],
            $this->availability($this->storeId(), 'parent')[0],
        ];

        $product = $this->productRepository()->get($this->sku('product'), true, null, true);
        $product->getExtensionAttributes()?->setCategoryLinks([]);
        self::assertInstanceOf(AbstractModel::class, $product);
        $product->setData('category_ids', []);
        self::assertInstanceOf(ProductInterface::class, $product);
        $this->productRepository()->save($product);
        $this->runUntilNothingIsQueued();

        self::assertSame(
            ['listed before' => [1, 1], 'listed after' => [0, 0]],
            [
                'listed before' => $before,
                'listed after' => [
                    $this->availability($this->storeId(), 'child')[0],
                    $this->availability($this->storeId(), 'parent')[0],
                ],
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(CategoryFixture::class, as: 'other'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'product'),
    ]
    public function testARequestCountsTheProductItDisabledBeforeAnyScheduleRunsAndLeavesWhatOthersQueued(): void
    {
        $this->reindex('category', 'other');
        $this->runUntilNothingIsQueued();
        $before = $this->availability($this->storeId(), 'category');
        $queuedByOthers = [
            ['kind' => 'all', 'entity_id' => 0],
            ['kind' => 'category', 'entity_id' => $this->id('other')],
        ];
        $this->get(PendingQueue::class)->add($queuedByOthers);
        $this->get(QueuedByRequest::class)->take();

        $after = $this->whileIndexesWaitForTheirSchedule(function (): array {
            $product = $this->productRepository()->get($this->sku('product'), true, 0, true);
            $product->setStatus(Status::STATUS_DISABLED);
            $this->productRepository()->save($product);
            $this->get(RequestRecountInterface::class)->recount();

            return [
                'after' => $this->availability($this->storeId(), 'category'),
                'still queued' => $this->queued(),
            ];
        });

        self::assertSame(
            ['before' => [1, 1], 'after' => [0, 0], 'still queued' => $queuedByOthers],
            ['before' => $before, ...$after]
        );
    }

    #[
        DataFixture(StoreFixture::class, as: 'secondStoreView'),
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'product'),
    ]
    public function testTheFirstRunAfterInstallationCountsEveryCategoryOfEveryStoreView(): void
    {
        $this->reindex('category');
        $this->emptyTable('hryvinskyi_category_availability_pending');
        $this->emptyTable('hryvinskyi_category_availability');

        $this->create(QueueFirstCount::class)->apply();
        $this->get(RefreshQueued::class)->execute();

        self::assertSame(
            ['default store view' => [1, 1], 'second store view' => [1, 1]],
            [
                'default store view' => $this->availability($this->storeId(), 'category'),
                'second store view' => $this->availability($this->id('secondStoreView'), 'category'),
            ]
        );
    }

    public function testCreatingAStoreViewQueuesACountOfEveryCategory(): void
    {
        $fixture = $this->get(StoreFixture::class);
        $store = $fixture->apply();
        self::assertInstanceOf(DataObject::class, $store);
        try {
            $queued = $this->queued();
        } finally {
            $registry = $this->get(Registry::class);
            $registry->register('isSecureArea', true, true);
            try {
                $fixture->revert($store);
            } finally {
                $registry->unregister('isSecureArea');
            }
        }

        self::assertContains(['kind' => 'all', 'entity_id' => 0], $queued);
    }

    /**
     * Do something while the indexes the figures are counted from are updated by schedule, and no schedule runs
     *
     * @template T
     * @param \Closure(): T $work
     * @return T what the work returns
     */
    private function whileIndexesWaitForTheirSchedule(\Closure $work): mixed
    {
        $switched = [];
        try {
            foreach (self::INDEXES as $id) {
                $indexer = $this->get(IndexerRegistry::class)->get($id);
                if (!$indexer->isScheduled()) {
                    $indexer->setScheduled(true);
                    $switched[] = $indexer;
                }
            }

            return $work();
        } finally {
            foreach ($switched as $indexer) {
                $indexer->setScheduled(false);
            }
        }
    }

    /**
     * Run the scheduled job until it leaves nothing queued, at most twice
     *
     * @return int the number of runs
     */
    private function runUntilNothingIsQueued(): int
    {
        $job = $this->get(RefreshQueued::class);
        $runs = 0;
        do {
            $job->execute();
            $runs++;
        } while ($runs < 2 && $this->queued() !== []);

        return $runs;
    }

    /**
     * Save a product out of stock the way the admin's product form does: with its stock data
     *
     * @param string $product fixture name
     * @return void
     */
    private function saveOutOfStockAsAnAdminDoes(string $product): void
    {
        $saved = $this->productRepository()->get($this->sku($product), true, null, true);
        self::assertInstanceOf(AbstractModel::class, $saved);
        $saved->setData('stock_data', ['qty' => 0, 'is_in_stock' => 0]);
        self::assertInstanceOf(ProductInterface::class, $saved);
        $this->productRepository()->save($saved);
    }

    /**
     * The kinds of the changes the listener was told for one store view and category, over all its calls
     *
     * @param int $storeId
     * @param int $categoryId
     * @return list<ChangeKind>
     */
    private function kindsToldFor(int $storeId, int $categoryId): array
    {
        $kinds = [];
        foreach ($this->listener->calls() as $changes) {
            foreach ($changes as $change) {
                if ($change->getStoreId() === $storeId && $change->getCategoryId() === $categoryId) {
                    $kinds[] = $change->getKind();
                }
            }
        }

        return $kinds;
    }

    /**
     * What is queued, without the marks
     *
     * @return list<array{kind: string, entity_id: int}>
     */
    private function queued(): array
    {
        $connection = $this->get(ResourceConnection::class)->getConnection();
        $select = $connection->select()
            ->from(
                $connection->getTableName('hryvinskyi_category_availability_pending'),
                ['kind', 'entity_id']
            )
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
     * @param string $table
     * @return void
     */
    private function emptyTable(string $table): void
    {
        $connection = $this->get(ResourceConnection::class)->getConnection();
        $connection->delete($connection->getTableName($table));
    }

    /**
     * Rebuild the category index of the store views for the named categories, as the indexer does after a save
     *
     * @param string ...$categories fixture names
     * @return void
     */
    private function reindex(string ...$categories): void
    {
        $this->get(IndexerRegistry::class)->get('catalog_category_product')->reindexList(
            array_map(fn (string $name): int => $this->id($name), $categories)
        );
    }

    /**
     * @param int $storeId
     * @param string $category fixture name
     * @return array{0: int, 1: int} listed, in stock
     */
    private function availability(int $storeId, string $category): array
    {
        $availability = $this->get(CategoryAvailabilityInterface::class)
            ->forCategory($storeId, $this->id($category));

        return [$availability->getListedCount(), $availability->getInStockCount()];
    }

    /**
     * @return ProductRepositoryInterface
     */
    private function productRepository(): ProductRepositoryInterface
    {
        return $this->get(ProductRepositoryInterface::class);
    }

    /**
     * @param string $product fixture name
     * @return string
     */
    private function sku(string $product): string
    {
        $fixture = DataFixtureStorageManager::getStorage()->get($product);
        self::assertInstanceOf(ProductInterface::class, $fixture);

        return (string) $fixture->getSku();
    }

    /**
     * @return int
     */
    private function storeId(): int
    {
        return (int) $this->get(StoreManagerInterface::class)->getDefaultStoreView()?->getId();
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
     * A new object from the container
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function create(string $type): object
    {
        $created = $this->objectManager()->create($type);
        self::assertInstanceOf($type, $created);

        return $created;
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
