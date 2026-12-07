<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Rule;

use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;

/**
 * Decides what a run counts again for the entries it read from the queue
 *
 * An entry of everything, or more products than are looked up one by one, means every category: one count of a
 * store view is cheaper than finding the categories of that many products. Otherwise a run counts the queued
 * categories and the categories that list the queued products.
 */
class RecountScope
{
    public const MAX_PRODUCTS = 1000;

    /**
     * Sort the entries into what they name
     *
     * @param list<array{kind:string,entity_id:int,mark:int}> $entries
     * @return array{everything:bool,categoryIds:list<int>,productIds:list<int>} the lists are empty when everything
     *     is counted
     */
    public function of(array $entries): array
    {
        $named = [PendingQueue::EVERYTHING => [], PendingQueue::CATEGORY => [], PendingQueue::PRODUCT => []];
        foreach ($entries as $entry) {
            if (isset($named[$entry['kind']])) {
                $named[$entry['kind']][$entry['entity_id']] = true;
            }
        }

        if ($named[PendingQueue::EVERYTHING] !== [] || count($named[PendingQueue::PRODUCT]) > self::MAX_PRODUCTS) {
            return ['everything' => true, 'categoryIds' => [], 'productIds' => []];
        }

        return [
            'everything' => false,
            'categoryIds' => array_keys($named[PendingQueue::CATEGORY]),
            'productIds' => array_keys($named[PendingQueue::PRODUCT]),
        ];
    }
}
