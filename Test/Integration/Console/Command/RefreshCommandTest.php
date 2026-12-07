<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Integration\Console\Command;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Console\CommandListInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The console command that counts every category of every store view at once
 */
#[DbIsolation(true)]
class RefreshCommandTest extends TestCase
{
    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], as: 'product'),
    ]
    public function testTheCommandFillsAnEmptiedTableAndPrintsWhatChangedPerStoreView(): void
    {
        $this->get(IndexerRegistry::class)->get('catalog_category_product')->reindexList([$this->categoryId()]);
        $connection = $this->get(ResourceConnection::class)->getConnection();
        $connection->delete($connection->getTableName('hryvinskyi_category_availability'));
        $store = $this->get(StoreManagerInterface::class)->getDefaultStoreView();
        self::assertNotNull($store);

        $tester = new CommandTester($this->command('hryvinskyi:category-availability:refresh'));
        $status = $tester->execute([]);

        $availability = $this->get(CategoryAvailabilityInterface::class)
            ->forCategory((int) $store->getId(), $this->categoryId());
        self::assertSame(
            ['status' => Command::SUCCESS, 'counted' => [1, 1], 'names the store view' => true],
            [
                'status' => $status,
                'counted' => [$availability->getListedCount(), $availability->getInStockCount()],
                'names the store view' => str_contains($tester->getDisplay(), (string) $store->getCode()),
            ]
        );
    }

    /**
     * The command as the console application finds it
     *
     * @param string $name
     * @return Command
     */
    private function command(string $name): Command
    {
        foreach ($this->get(CommandListInterface::class)->getCommands() as $command) {
            if ($command->getName() === $name) {
                return $command;
            }
        }
        self::fail('The command ' . $name . ' is not registered.');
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

    /**
     * @return int
     */
    private function categoryId(): int
    {
        $fixture = DataFixtureStorageManager::getStorage()->get('category');
        self::assertInstanceOf(AbstractModel::class, $fixture);
        $id = $fixture->getId();
        self::assertIsNumeric($id);

        return (int) $id;
    }
}
