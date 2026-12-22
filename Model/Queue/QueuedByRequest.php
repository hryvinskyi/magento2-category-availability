<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Queue;

use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * Remembers which categories and products the request in progress queued, while they are few enough to count at once
 *
 * The queue itself is shared by every request and may hold a long backlog; this names the few entries of one request.
 * A kind queued more often than the most counted at once is forgotten and stays forgotten, so an import or an indexer
 * that announces the whole catalogue costs no memory here and is left to the scheduled run. A count of everything is
 * never remembered.
 */
class QueuedByRequest implements ResetAfterRequestInterface
{
    /**
     * The most products, and the most categories, one request has counted at once
     */
    public const MOST = 100;

    private const NOTHING = [PendingQueue::CATEGORY => [], PendingQueue::PRODUCT => []];

    /**
     * @var array<string, array<int, true>|null> kind => the ids queued; null once there were too many
     */
    private array $ids = self::NOTHING;

    /**
     * Remember entries that were queued
     *
     * @param list<array{kind:string,entity_id:int}> $entries
     * @return void
     */
    public function note(array $entries): void
    {
        foreach ($entries as $entry) {
            $kind = $entry['kind'];
            if (!isset($this->ids[$kind])) {
                continue;
            }
            $this->ids[$kind][$entry['entity_id']] = true;
            if (count($this->ids[$kind]) > self::MOST) {
                $this->ids[$kind] = null;
            }
        }
    }

    /**
     * The products among what is remembered
     *
     * @return list<int>
     */
    public function products(): array
    {
        return array_keys($this->ids[PendingQueue::PRODUCT] ?? []);
    }

    /**
     * Hand over what is remembered and forget it
     *
     * @return list<array{kind:string,entity_id:int}>
     */
    public function take(): array
    {
        $entries = [];
        foreach ($this->ids as $kind => $ids) {
            foreach (array_keys($ids ?? []) as $id) {
                $entries[] = ['kind' => $kind, 'entity_id' => $id];
            }
        }
        $this->_resetState();

        return $entries;
    }

    /**
     * Forget what the request queued
     *
     * @return void
     */
    public function _resetState(): void
    {
        $this->ids = self::NOTHING;
    }
}
