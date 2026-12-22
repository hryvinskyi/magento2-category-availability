# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Run the queued and nightly counts in the dedicated `hryvinskyi_category_availability` cron group.
- `RequestRecountInterface` counts what the request in progress queued, up to 100 products and 100 categories, without
  waiting for the scheduled job. It first brings the stock index and the index of a product's categories up to date
  for those products when they are updated by schedule.

### Changed
- A change whose cache tags name a category or a product beside the bare `cat_c` or `cat_p` queues that category or
  product too, not only a count of everything.

## [1.0.0] - 2026-12-04

### Added
- The number of products each category lists in a store view and how many of them are in stock, kept in table
  `hryvinskyi_category_availability`, with a mark of whether the category or any category below it has a product in
  stock. Read through `CategoryAvailabilityInterface` (`forCategory`, `forCategories`).
- A category lists the enabled products of the store view's website that are visible in the catalogue and assigned to
  it or, for an anchor category, to a category below it. In stock is the platform's stock status of the website.
- A queue of what to count again, in table `hryvinskyi_category_availability_pending`, filled from the platform's
  `clean_cache_by_tags` event and the `store_add` event, and by the data patch `QueueFirstCount`.
- Cron job `hryvinskyi_category_availability_refresh` (every minute) counts what is queued, and
  `hryvinskyi_category_availability_nightly` (03:17) queues a count of everything.
- The console command `hryvinskyi:category-availability:refresh`, and `AvailabilityRefreshInterface` (`refreshAll`,
  `refreshQueued`).
- Listeners told of changes: `AvailabilityChangeListenerInterface`, registered in the `listeners` argument of
  `Model\ChangeListenerPool`. They are told once per run, only when a figure changed, whether a category became
  empty, became available or only its figures changed (`ChangeKind`).
