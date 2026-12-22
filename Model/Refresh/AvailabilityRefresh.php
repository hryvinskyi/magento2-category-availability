<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Refresh;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityChangeListenerInterface;
use Hryvinskyi\CategoryAvailability\Api\AvailabilityRefreshInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Hryvinskyi\CategoryAvailability\Model\Rule\RecountScope;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Counts again what the queue names, or every category, in every store view, and tells the listeners
 *
 * A named lock keeps a second refresh from counting at the same time. The queue is read once, before the count; the
 * entries read are removed after the count, each only with the mark it was read with, so whatever is queued while
 * the count runs is counted by the next run. The listeners are told once per run, after the changes are stored, and
 * only when there is at least one.
 */
class AvailabilityRefresh implements AvailabilityRefreshInterface, NamedRefreshInterface
{
    private const LOCK = 'hryvinskyi_category_availability_refresh';
    private const WAIT_FOR_A_RUNNING_REFRESH = 600;
    private const WAIT_FOR_NAMED_ENTRIES = 10;

    /**
     * @param PendingQueue $queue
     * @param RecountScope $scope
     * @param ProductCategories $productCategories
     * @param AvailabilityWriter $writer
     * @param StoreManagerInterface $stores
     * @param LockManagerInterface $locks
     * @param AvailabilityChangeListenerInterface $listeners
     */
    public function __construct(
        private readonly PendingQueue $queue,
        private readonly RecountScope $scope,
        private readonly ProductCategories $productCategories,
        private readonly AvailabilityWriter $writer,
        private readonly StoreManagerInterface $stores,
        private readonly LockManagerInterface $locks,
        private readonly AvailabilityChangeListenerInterface $listeners
    ) {
    }

    /**
     * @inheritDoc
     */
    public function refreshAll(): array
    {
        if (!$this->locks->lock(self::LOCK, self::WAIT_FOR_A_RUNNING_REFRESH)) {
            throw new LocalizedException(
                __('Another refresh of category availability is still running. Try again when it has ended.')
            );
        }
        try {
            return $this->count($this->queue->read(), null);
        } finally {
            $this->locks->unlock(self::LOCK);
        }
    }

    /**
     * @inheritDoc
     */
    public function refreshQueued(): int
    {
        if (!$this->locks->lock(self::LOCK, 0)) {
            return 0;
        }
        try {
            return $this->countEntries($this->queue->read());
        } finally {
            $this->locks->unlock(self::LOCK);
        }
    }

    /**
     * @inheritDoc
     */
    public function refreshNamed(array $named): int
    {
        if (!$this->locks->lock(self::LOCK, self::WAIT_FOR_NAMED_ENTRIES)) {
            return 0;
        }
        try {
            return $this->countEntries($this->queue->readNamed($named));
        } finally {
            $this->locks->unlock(self::LOCK);
        }
    }

    /**
     * Count what entries read from the queue ask for
     *
     * @param list<array{kind:string,entity_id:int,mark:int}> $entries
     * @return int the number of changes stored
     * @throws \Throwable when a store view cannot be counted
     */
    private function countEntries(array $entries): int
    {
        return $entries === [] ? 0 : array_sum($this->count($entries, $this->categoriesNamedBy($entries)));
    }

    /**
     * Count the categories in every store view, then remove the entries read and tell the listeners
     *
     * A store view that fails to count leaves the entries queued for the next run; the changes the store views
     * before it stored are told all the same, since the next run will find them already stored.
     *
     * @param list<array{kind:string,entity_id:int,mark:int}> $entries what was read from the queue
     * @param list<int>|null $categoryIds null counts every category
     * @return array<int, int> the number of changes stored, keyed by store view ID
     * @throws \Throwable when a store view cannot be counted
     */
    private function count(array $entries, ?array $categoryIds): array
    {
        $changes = [];
        $perStore = [];
        try {
            foreach ($this->storeIds() as $storeId) {
                $stored = $categoryIds === [] ? [] : $this->writer->write($storeId, $categoryIds);
                $perStore[$storeId] = count($stored);
                array_push($changes, ...$stored);
            }
        } catch (\Throwable $exception) {
            $this->tell($changes);
            throw $exception;
        }

        $this->queue->remove($entries);
        $this->tell($changes);

        return $perStore;
    }

    /**
     * The categories the entries name; null for every category
     *
     * @param list<array{kind:string,entity_id:int,mark:int}> $entries
     * @return list<int>|null
     */
    private function categoriesNamedBy(array $entries): ?array
    {
        $scope = $this->scope->of($entries);
        if ($scope['everything']) {
            return null;
        }

        return array_values(array_unique(array_merge(
            $scope['categoryIds'],
            $this->productCategories->listing($scope['productIds'], $this->storeIds())
        )));
    }

    /**
     * Tell the listeners, when anything changed
     *
     * @param list<AvailabilityChangeInterface> $changes
     * @return void
     */
    private function tell(array $changes): void
    {
        if ($changes !== []) {
            $this->listeners->onAvailabilityChanged($changes);
        }
    }

    /**
     * Every store view, the admin's excluded
     *
     * @return list<int>
     */
    private function storeIds(): array
    {
        $storeIds = [];
        foreach ($this->stores->getStores(false) as $store) {
            $storeIds[] = (int) $store->getId();
        }

        return $storeIds;
    }
}
