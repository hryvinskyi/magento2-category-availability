<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Integration\Model\Refresh;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;
use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityWriter;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\ConfigurableProduct\Test\Fixture\Attribute as ConfigurableAttributeFixture;
use Magento\ConfigurableProduct\Test\Fixture\Product as ConfigurableProductFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Availability counted from the store view's category index and the stock of its website, stored, and read back
 * through the module's contract
 */
#[DbIsolation(true)]
class AvailabilityWriterTest extends TestCase
{
    private const OUT_OF_STOCK = ['stock_item' => ['qty' => 0, 'is_in_stock' => false]];

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'in'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'extension_attributes' => self::OUT_OF_STOCK],
            as: 'out1'
        ),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'extension_attributes' => self::OUT_OF_STOCK],
            as: 'out2'
        ),
    ]
    public function testTheCountsComeFromTheStoreViewsIndexAndTheStockOfItsWebsite(): void
    {
        $this->reindex('category');

        $this->writer()->write($this->storeId(), [$this->id('category')]);

        self::assertSame([3, 1], $this->figures($this->availability('category')));
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ConfigurableAttributeFixture::class, as: 'size'),
        DataFixture(ProductFixture::class, as: 'small'),
        DataFixture(ProductFixture::class, ['extension_attributes' => self::OUT_OF_STOCK], as: 'large'),
        DataFixture(
            ConfigurableProductFixture::class,
            ['category_ids' => ['$category.id$'], '_options' => ['$size$'], '_links' => ['$small$', '$large$']],
            as: 'configurable'
        ),
    ]
    public function testAConfigurableProductIsInStockWhileOneOfItsOptionsIs(): void
    {
        $this->reindex('category');
        $this->writer()->write($this->storeId(), [$this->id('category')]);
        $withAnOption = $this->figures($this->availability('category'));

        $this->takeOutOfStock('small');
        $this->writer()->write($this->storeId(), [$this->id('category')]);

        self::assertSame([[1, 1], [1, 0]], [$withAnOption, $this->figures($this->availability('category'))]);
    }

    #[
        DataFixture(CategoryFixture::class, ['is_anchor' => 1], as: 'anchor'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$anchor.id$'], as: 'sub'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$sub.id$']], as: 'product'),
    ]
    public function testAnAnchorCategoryCountsTheProductsOfItsDescendants(): void
    {
        $this->reindex('anchor', 'sub');

        $this->writer()->write($this->storeId(), [$this->id('anchor'), $this->id('sub')]);

        self::assertSame([1, 1], $this->figures($this->availability('anchor')));
    }

    #[
        DataFixture(WebsiteFixture::class, as: 'website'),
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'countable'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'status' => Status::STATUS_DISABLED],
            as: 'disabled'
        ),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$'], 'visibility' => Visibility::VISIBILITY_IN_SEARCH],
            as: 'searchOnly'
        ),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$category.id$'],
                'extension_attributes' => ['website_ids' => ['$website.id$']],
            ],
            as: 'elsewhere'
        ),
    ]
    public function testADisabledProductAProductHiddenFromTheCatalogueAndOneOfAnotherWebsiteAreNotCounted(): void
    {
        $this->reindex('category');

        $this->writer()->write($this->storeId(), [$this->id('category')]);

        self::assertSame([1, 1], $this->figures($this->availability('category')));
    }

    #[
        DataFixture(CategoryFixture::class, ['is_anchor' => 0], as: 'landing'),
        DataFixture(CategoryFixture::class, ['parent_id' => '$landing.id$'], as: 'sub'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$sub.id$']], as: 'product'),
    ]
    public function testALandingCategoryHasStockInItsBranchUntilTheLastProductBelowItGoesOutOfStock(): void
    {
        $this->reindex('landing', 'sub');
        $this->writer()->write($this->storeId(), [$this->id('landing'), $this->id('sub')]);
        $whileInStock = $this->availability('landing');

        $this->takeOutOfStock('product');
        $changes = $this->writer()->write($this->storeId(), [$this->id('sub')]);
        $afterwards = $this->availability('landing');

        self::assertSame(
            [
                'while in stock' => [false, true],
                'afterwards' => [false, false],
                'reported for the landing category' => [ChangeKind::BecameEmpty],
            ],
            [
                'while in stock' => [$whileInStock->hasStock(), $whileInStock->hasStockInBranch()],
                'afterwards' => [$afterwards->hasStock(), $afterwards->hasStockInBranch()],
                'reported for the landing category' => $this->kindsFor($changes, $this->id('landing')),
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'product'),
    ]
    public function testASecondRunWithNothingChangedReportsNothingAndWritesNothing(): void
    {
        $this->reindex('category');
        $first = $this->writer()->write($this->storeId(), null);

        $connection = $this->get(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);
        $profiler = $connection->getProfiler();
        self::assertInstanceOf(\Zend_Db_Profiler::class, $profiler);
        $profiler->setEnabled(true);
        $profiler->clear();
        try {
            $second = $this->writer()->write($this->storeId(), null);
            $writes = array_filter(
                $profiler->getQueryProfiles() ?: [],
                static fn (mixed $query): bool => $query instanceof \Zend_Db_Profiler_Query
                    && preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $query->getQuery()) === 1
                    && str_contains($query->getQuery(), 'hryvinskyi_category_availability')
            );
        } finally {
            $profiler->setEnabled(false);
        }

        self::assertSame(
            ['first run reports the category' => true, 'second run' => [], 'statements written' => 0],
            [
                'first run reports the category' => $this->kindsFor($first, $this->id('category')) !== [],
                'second run' => $second,
                'statements written' => count($writes),
            ]
        );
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
     * Take a product out of stock through the platform's stock registry, which updates its stock status
     *
     * @param string $product fixture name
     * @return void
     */
    private function takeOutOfStock(string $product): void
    {
        $fixture = DataFixtureStorageManager::getStorage()->get($product);
        self::assertInstanceOf(ProductInterface::class, $fixture);
        $sku = (string) $fixture->getSku();
        $registry = $this->get(StockRegistryInterface::class);
        $item = $registry->getStockItemBySku($sku);
        $item->setQty(0);
        $item->setIsInStock(false);
        $registry->updateStockItemBySku($sku, $item);
    }

    /**
     * The kinds of the changes reported for one category
     *
     * @param list<AvailabilityChangeInterface> $changes
     * @param int $categoryId
     * @return list<ChangeKind>
     */
    private function kindsFor(array $changes, int $categoryId): array
    {
        $kinds = [];
        foreach ($changes as $change) {
            if ($change->getStoreId() === $this->storeId() && $change->getCategoryId() === $categoryId) {
                $kinds[] = $change->getKind();
            }
        }

        return $kinds;
    }

    /**
     * @param AvailabilityInterface $availability
     * @return array{0: int, 1: int} listed, in stock
     */
    private function figures(AvailabilityInterface $availability): array
    {
        return [$availability->getListedCount(), $availability->getInStockCount()];
    }

    /**
     * @param string $category fixture name
     * @return AvailabilityInterface
     */
    private function availability(string $category): AvailabilityInterface
    {
        return $this->get(CategoryAvailabilityInterface::class)->forCategory($this->storeId(), $this->id($category));
    }

    /**
     * @return AvailabilityWriter
     */
    private function writer(): AvailabilityWriter
    {
        return $this->get(AvailabilityWriter::class);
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
        $service = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $service);

        return $service;
    }
}
