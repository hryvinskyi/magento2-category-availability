<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Rule;

use Hryvinskyi\CategoryAvailability\Model\Rule\RecountScope;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a run counts again for the entries it read from the queue
 */
class RecountScopeTest extends TestCase
{
    /**
     * @param list<array{kind: string, entity_id: int, mark: int}> $entries
     * @param array{everything: bool, categoryIds: list<int>, productIds: list<int>} $expected
     */
    #[DataProvider('entries')]
    public function testTheQueuedEntriesNameWhatIsCountedAgain(array $entries, array $expected): void
    {
        self::assertSame($expected, (new RecountScope())->of($entries));
    }

    /**
     * @return array<string, array{
     *     0: list<array{kind: string, entity_id: int, mark: int}>,
     *     1: array{everything: bool, categoryIds: list<int>, productIds: list<int>}
     * }>
     */
    public static function entries(): array
    {
        return [
            'everything, beside a category' => [
                [self::entry('category', 4), self::entry('all', 0)],
                ['everything' => true, 'categoryIds' => [], 'productIds' => []],
            ],
            'categories and the products whose categories are looked up' => [
                [self::entry('category', 4), self::entry('product', 9), self::entry('category', 5)],
                ['everything' => false, 'categoryIds' => [4, 5], 'productIds' => [9]],
            ],
            'as many products as are looked up one by one' => [
                self::products(1000),
                ['everything' => false, 'categoryIds' => [], 'productIds' => range(1, 1000)],
            ],
            'more products than are looked up one by one' => [
                self::products(1001),
                ['everything' => true, 'categoryIds' => [], 'productIds' => []],
            ],
        ];
    }

    /**
     * @param string $kind
     * @param int $id
     * @return array{kind: string, entity_id: int, mark: int}
     */
    private static function entry(string $kind, int $id): array
    {
        return ['kind' => $kind, 'entity_id' => $id, 'mark' => 1];
    }

    /**
     * @param int $count
     * @return list<array{kind: string, entity_id: int, mark: int}>
     */
    private static function products(int $count): array
    {
        return array_map(static fn (int $id): array => self::entry('product', $id), range(1, $count));
    }
}
