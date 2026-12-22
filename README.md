# Category availability for Magento 2

For every store view and every category: how many products the category page lists, and how many of them a visitor can buy. The figures are kept in a table of their own, so a module that asks "is anything in this category in stock?" reads one row and queries no catalogue table. They follow the catalogue by themselves, and a module can listen for the categories that became empty or stopped being empty. The package names no consumer.

It has no admin page and no setting.

## What it counts

For a store view and a category:

- **Listed** is the number of products the category's own page lists in that store view: enabled products of the store view's website that are visible in the catalogue (**Catalog** or **Catalog, Search**; a product visible in search only is not listed) and assigned to the category or, for an anchor category, to a category below it. The count reads the platform's category index of the store view.
- **In stock** is the number of those listed products the platform's stock status of the store view's website calls salable. The count reads the stock through the platform's own stock join, so it follows whatever stock the website sells from, and it names none. A product the stock holds no row for counts as out of stock. A configurable product counts as in stock when the stock status holds it as salable, which is while one of its options is.
- **In stock in the branch** says whether the category, or any category below it, has a listed product in stock. It is a mark of its own, kept beside the two numbers: a landing category that is not an anchor and lists no product of its own has no stock itself and still has stock in its branch while a subcategory has some.

A category that was never counted reads as 0, 0 and no stock in the branch.

## What follows the catalogue

A change of the catalogue only queues what has to be counted again: one statement, on the connection of the change. The scheduled job counts what is queued. A module that shows the figures can also count what one request queued as soon as that request has answered (see *Count now*).

| Trigger | What is queued |
|---|---|
| The platform's `clean_cache_by_tags` event, for the cache tags `cat_c_<id>`, `cat_c_p_<id>` (a category), `cat_p_<id>` (a product), and the bare `cat_c` and `cat_p` | A category, a product, or everything. The tags are the platform's announcement that something a visitor sees changed, so a product save and a stock change are covered. A tag of another kind, or one whose id is not a whole number, is ignored. More than 1,000 products in one change are read as everything. |
| The event `store_add` | Everything, so a new store view is counted. |
| The data patch `QueueFirstCount`, run by `setup:upgrade` | Everything, so the first scheduled run fills the table. |
| The cron job `hryvinskyi_category_availability_nightly` | Everything, every night. |

The cron job `hryvinskyi_category_availability_refresh` works through the queue. A figure follows a change within two runs of it. A run ends at once when another refresh is running or when nothing is queued, and writes nothing when no figure changed.

**Cron must run.** While cron is down, the figures follow only what a module counts with `RequestRecountInterface` and what `bin/magento hryvinskyi:category-availability:refresh` counts. The rest stay as they were last counted: a category that ran out of stock still reads as in stock, and nobody is told.

The console command counts everything at once, and waits for a refresh already running to end:

```bash
bin/magento hryvinskyi:category-availability:refresh
```

It prints `Store view <code>: <n> rows changed.` for each store view. It records no actor: the package's tables keep none.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.x. The family is built and tested on 2.4.9.
- PHP 8.1 to 8.5.
- The platform's Catalog, Catalog Inventory, Store and Cron modules, and `psr/log` and `symfony/console`.
- The platform's cron, every minute (see *Stored data*).

## Installation

Run from the Magento root. `hryvinskyi/magento2-mega-menu-pack` installs this package with the rest of the mega menu. A module that uses the figures requires it.

```bash
composer require hryvinskyi/magento2-category-availability
bin/magento module:enable Hryvinskyi_CategoryAvailability
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

`setup:upgrade` creates the two tables listed under *Stored data* and queues the first count. Verify: `bin/magento module:status Hryvinskyi_CategoryAvailability` prints `Hryvinskyi_CategoryAvailability : Module is enabled`. After cron has run once, or after `bin/magento hryvinskyi:category-availability:refresh`, `hryvinskyi_category_availability` holds a row for each category that lists a product or has stock below it. A category that lists nothing and has no stock below it has no row, and reads as 0, 0 and no stock.

## Configuration

None.

## Stored data

| Table | Holds |
|---|---|
| `hryvinskyi_category_availability` | `store_id`, `category_id` (primary key together), `listed_count`, `in_stock_count`, `branch_has_stock`. A category that lists nothing and has no stock below it has no row. Rows go with their store view and their category. |
| `hryvinskyi_category_availability_pending` | What must be counted again: `kind` (`category`, `product` or `all`) and `entity_id` (primary key together), and `mark`, a counter raised by every queueing of the entry, so a run removes only the entries it has read. |

| Cron job | Schedule | Does |
|---|---|---|
| `hryvinskyi_category_availability_refresh` | `* * * * *` | Counts what is queued. |
| `hryvinskyi_category_availability_nightly` | `17 3 * * *` | Queues a count of everything. |

Both run in the cron group `hryvinskyi_category_availability`. The usual `bin/magento cron:run` includes it.
If you run selected groups, schedule this group every minute after `index` and before `hryvinskyi_mega_menu`.

## Limits

- **Figures lag by up to two cron runs** after a change, unless the request that made it counts it (see *Count now*).
- **The count follows the platform's category index.** A product the index does not hold yet is not counted, so a catalogue whose indexers are not up to date is counted as the index says. `RequestRecountInterface` brings the index up to date for the products the request changed. It does not do so for a category: with the indexers on **Update by Schedule**, products assigned on the category's own page are counted after the index cron has run.
- **A queue of more than 1,000 products becomes one full count.** One count of a store view costs one query, which is cheaper than finding the categories of that many products.

## Registrations

| Where | What |
|---|---|
| Preferences | `Api\CategoryAvailabilityInterface`, `Api\AvailabilityRefreshInterface`, `Api\RequestRecountInterface`, `Api\Data\AvailabilityInterface`, `Api\Data\AvailabilityChangeInterface`, and the internal `Model\Data\AvailabilityFactoryInterface` and `Model\Refresh\NamedRefreshInterface`. |
| `Model\Refresh\ScheduledIndexes` | Argument `indexerIds`: the indexes `RequestRecountInterface` brings up to date before it counts, in this order: `cataloginventory_stock`, `catalog_product_category`. |
| Pool `Hryvinskyi\CategoryAvailability\Model\ChangeListenerPool` | Argument `listeners`: empty here. Every module that wants to be told adds an item. |
| Event `clean_cache_by_tags` | `Observer\QueueChangedCatalogue`. |
| Event `store_add` | `Observer\QueueNewStoreView`. |
| Cron | The two jobs above. |
| Console | `hryvinskyi:category-availability:refresh`. |
| Data patch | `Setup\Patch\Data\QueueFirstCount`. |
| Tables | `hryvinskyi_category_availability`, `hryvinskyi_category_availability_pending`. |

## Extension points

Every interface in `Api/` is `@api`, in the namespace `Hryvinskyi\CategoryAvailability\Api`.

### Read the figures

`CategoryAvailabilityInterface::forCategory(int $storeId, int $categoryId)` and `forCategories(int $storeId, array $categoryIds)` (a list of ids in, the figures keyed by category id out) read the table. They count nothing. `Data\AvailabilityInterface` answers:

| Method | Answers |
|---|---|
| `getListedCount()` | The products the category page lists. |
| `getInStockCount()` | How many of them are in stock. |
| `hasStock()` | Whether the category's own products include one in stock. |
| `hasStockInBranch()` | Whether the category, or anything below it, has one in stock. |

### Count now

`AvailabilityRefreshInterface::refreshAll()` counts everything and answers the number of changes stored for each store view, keyed by store view id. It waits for a refresh already running to end. `refreshQueued()` counts what is queued and answers the number of changes stored; it ends at once when another refresh is running or nothing is queued. Both tell the listeners.

`RequestRecountInterface::recount()` counts what the request in progress queued, and tells the listeners. Call it in a request in which a person changed something, after the answer was sent:

- It brings the stock index and the index of a product's categories up to date for the products queued, when they are on **Update by Schedule**.
- It counts up to 100 products and up to 100 categories. When one request queued more of a kind, that kind stays queued for the scheduled job. So do a count of everything and whatever other requests queued.
- It waits up to 10 seconds for a refresh that is running. After that it counts nothing, and the entries stay queued.
- A failure is thrown to the caller, and the entries stay queued.

### Be told of a change

Implement `Api\AvailabilityChangeListenerInterface::onAvailabilityChanged(array $changes): void` and add it to the pool in your module's **global** `etc/di.xml`:

```xml
<type name="Hryvinskyi\CategoryAvailability\Model\ChangeListenerPool">
    <arguments>
        <argument name="listeners" xsi:type="array">
            <item name="vendor_module" xsi:type="object">Vendor\Module\Model\AvailabilityListener</item>
        </argument>
    </arguments>
</type>
```

A change (`Data\AvailabilityChangeInterface`) has `getStoreId()`, `getCategoryId()`, `getBefore()`, `getAfter()` (both `AvailabilityInterface`) and `getKind()`:

| `ChangeKind` | Value | When |
|---|---|---|
| `BecameEmpty` | `became_empty` | The category had a product in stock in its branch and has none now. |
| `BecameAvailable` | `became_available` | It had none in its branch and has one now. |
| `FiguresChanged` | `figures_changed` | A figure changed while the stock in the branch did not. A category whose own products ran out while a subcategory still has stock is this kind, not `BecameEmpty`. |

Each run of the refresh tells every registered listener once, with the changes of every store view in one list, after the rows are stored, and only when the run stored at least one change. A listener that throws is logged, and the others are still told. A run that changed nothing tells nobody.

The pool tells every listener it holds, whatever the item is called: the item name only names the listener in the log line of one that failed. Add to the pool only in a global `etc/di.xml`. An area `di.xml` that names `listeners` replaces the whole list in that area instead of adding to it.

## Versioning

The package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html). What changed in each version is in [CHANGELOG.md](CHANGELOG.md).

## Tests

Run from the Magento root.

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/CategoryAvailability/phpunit.xml.dist`.
- Integration: the platform's harness in `dev/tests/integration`, one run at a time against its own database. `cd dev/tests/integration && php -d memory_limit=4G ../../../vendor/bin/phpunit -c phpunit.xml ../../../app/code/Hryvinskyi/CategoryAvailability/Test/Integration`. A change to `db_schema.xml` needs the harness's database rebuilt. The tests that count configurable products need the platform's Configurable Product module.
- Static analysis: `vendor/bin/phpstan analyse -c app/code/Hryvinskyi/CategoryAvailability/phpstan.neon.dist` and `vendor/bin/phpcs --standard=app/code/Hryvinskyi/CategoryAvailability/phpcs.xml.dist app/code/Hryvinskyi/CategoryAvailability`. The package's `phpstan.neon.dist` already sets level 10, which needs PHPStan 2.x: PHPStan 1.x has no level 10 and stops with `Level config file … config.level10.neon was not found`.

## Translations

The wording ships in `en_US` and 25 more locales: the official languages of the European Union, Norwegian Bokmål and Ukrainian. The translations are machine-made and no native speaker has read them. Override a phrase in a theme or a language pack. The only wording is the text of a console message and of an exception.
