# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-22

### Added
- The number of products each category lists in a store view and how many of them are in stock, with a mark of whether the
  category or any category below it has a product in stock. Read through `CategoryAvailabilityInterface`.
- A queue of what to count again, filled from the platform's own cache cleaning. A change that names a category or a
  product queues that one, and a change that names none queues a count of everything.
- Cron jobs in the group `hryvinskyi_category_availability`: one every minute for what is queued, and one a night for a
  count of everything.
- `RequestRecountInterface` counts what the request in progress queued, up to 100 products and 100 categories, without
  waiting for the scheduled job.
- The console command `hryvinskyi:category-availability:refresh`, and `AvailabilityRefreshInterface`.
- `AvailabilityChangeListenerInterface`: listeners told once per run which categories became empty, became available or
  changed their figures.
- Dictionaries for 26 locales. Most of the rows are machine-translated.
