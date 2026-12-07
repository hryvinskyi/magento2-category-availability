<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Integration\Model;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityWriter;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Reading availability answers every category asked for, from the stored figures
 */
#[
    DbIsolation(true),
    DataFixture(CategoryFixture::class, as: 'stocked'),
    DataFixture(CategoryFixture::class, as: 'empty'),
    DataFixture(ProductFixture::class, ['category_ids' => ['$stocked.id$']], as: 'product'),
]
class CategoryAvailabilityTest extends TestCase
{
    public function testACategoryWithoutStoredFiguresAnswersNoProductAndNoneInStock(): void
    {
        $stocked = $this->id('stocked');
        $empty = $this->id('empty');
        $this->get(IndexerRegistry::class)->get('catalog_category_product')->reindexList([$stocked, $empty]);
        $this->get(AvailabilityWriter::class)->write($this->storeId(), [$stocked, $empty]);

        $answers = $this->get(CategoryAvailabilityInterface::class)->forCategories(
            $this->storeId(),
            [$stocked, $empty]
        );

        self::assertSame(
            [$stocked => [1, 1, true], $empty => [0, 0, false]],
            array_map(
                static fn (AvailabilityInterface $availability): array => [
                    $availability->getListedCount(),
                    $availability->getInStockCount(),
                    $availability->hasStockInBranch(),
                ],
                $answers
            )
        );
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
