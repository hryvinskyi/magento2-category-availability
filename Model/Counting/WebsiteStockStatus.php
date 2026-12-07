<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Counting;

use Magento\CatalogInventory\Model\ResourceModel\Stock\Status;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\Website;

/**
 * Joins to a select of products the stock status of a store view's website, as the catalogue itself reads it
 *
 * The status comes from the platform's own join, the one an inventory implementation that keeps the stock elsewhere
 * adapts, so the count follows the stock the website sells from without naming how it is kept. That join reads the
 * product table under the alias `e` (by its ID or by its SKU), adds a left join under the alias `stock_status`, and
 * adds one column, `is_salable`, read from whatever table that stock uses. A product the stock holds no row for has
 * no status, and counts as out of stock.
 */
class WebsiteStockStatus
{
    /**
     * The column the platform's join adds: 1 when the product can be sold, 0 or null otherwise
     */
    public const SALABLE_COLUMN = 'is_salable';

    private const PRODUCT_ALIAS = 'e';

    /**
     * @param ResourceConnection $resource
     * @param StoreManagerInterface $storeManager
     * @param Status $statuses
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly Status $statuses
    ) {
    }

    /**
     * Add the stock status of the store view's website as the column `is_salable`
     *
     * The select must not use the aliases `e` and `stock_status` already.
     *
     * @param Select $select
     * @param string $productColumn the qualified column holding the product ID (`listing.product_id`)
     * @param int $storeId
     * @return void
     */
    public function join(Select $select, string $productColumn, int $storeId): void
    {
        $select->join(
            [self::PRODUCT_ALIAS => $this->resource->getTableName('catalog_product_entity')],
            self::PRODUCT_ALIAS . '.entity_id = ' . $productColumn,
            []
        );
        $this->statuses->addStockStatusToSelect($select, $this->website($storeId));
    }

    /**
     * The website of a store view, as the platform's join takes it
     *
     * @param int $storeId
     * @return Website
     * @throws \UnexpectedValueException when the store manager answers with another kind of website
     */
    private function website(int $storeId): Website
    {
        $website = $this->storeManager->getWebsite($this->storeManager->getStore($storeId)->getWebsiteId());
        if (!$website instanceof Website) {
            throw new \UnexpectedValueException('The store view\'s website is not one the stock status join reads.');
        }

        return $website;
    }
}
