<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Intake;

use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;

/**
 * Reads the cache tags of a change in the catalogue as what has to be counted again
 *
 * A category's tag, and the tag of a category's products, name the category; a product's tag names the product; the
 * bare tag of all categories or of all products names everything, beside whatever the other tags name: the platform
 * adds it to the tag of a category that is new, deleted, or shown in or taken out of the menu. A tag of another
 * kind, or whose id is not a whole number, is ignored. More products than one queue statement holds are read as
 * everything, which a run counts with one query per store view.
 */
class CacheTagReader
{
    public const MAX_PRODUCTS = 1000;

    private const PATTERN = '/^(?:cat_c(?:_p)?_(?<categoryId>[1-9]\d*)|cat_p_(?<productId>[1-9]\d*)'
        . '|(?<everything>cat_c|cat_p))$/';

    /**
     * What the tags of one change name
     *
     * @param array<array-key,mixed> $tags as the platform's tag resolver returns them
     * @return list<array{kind:string,entity_id:int}> each entry once, the entry of everything first
     */
    public function entriesFor(array $tags): array
    {
        $entries = [];
        $categories = [];
        $products = [];
        foreach ($tags as $tag) {
            if (!is_string($tag) || preg_match(self::PATTERN, $tag, $match) !== 1) {
                continue;
            }
            if (($match['everything'] ?? '') !== '') {
                $entries = [$this->everything()];
                continue;
            }
            if (($match['productId'] ?? '') !== '') {
                $products[(int) $match['productId']] = true;
                continue;
            }
            $categories[(int) $match['categoryId']] = true;
        }
        if (count($products) > self::MAX_PRODUCTS) {
            return [$this->everything()];
        }

        foreach (array_keys($categories) as $categoryId) {
            $entries[] = ['kind' => PendingQueue::CATEGORY, 'entity_id' => $categoryId];
        }
        foreach (array_keys($products) as $productId) {
            $entries[] = ['kind' => PendingQueue::PRODUCT, 'entity_id' => $productId];
        }

        return $entries;
    }

    /**
     * The entry that names every category of every store view
     *
     * @return array{kind:string,entity_id:int}
     */
    private function everything(): array
    {
        return ['kind' => PendingQueue::EVERYTHING, 'entity_id' => 0];
    }
}
