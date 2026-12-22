<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Intake;

use Hryvinskyi\CategoryAvailability\Model\Intake\CacheTagReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The cache tags of a change in the catalogue, read as what has to be counted again
 */
class CacheTagReaderTest extends TestCase
{
    /**
     * @param list<string> $tags
     * @param list<array{kind: string, entity_id: int}> $expected
     */
    #[DataProvider('tags')]
    public function testTheTagsOfAChangeAreReadAsWhatHasToBeCountedAgain(array $tags, array $expected): void
    {
        self::assertSame($expected, (new CacheTagReader())->entriesFor($tags));
    }

    /**
     * @return array<string, array{0: list<string>, 1: list<array{kind: string, entity_id: int}>}>
     */
    public static function tags(): array
    {
        return [
            'a category' => [['cat_c_12'], [['kind' => 'category', 'entity_id' => 12]]],
            'the products of a category' => [['cat_c_p_12'], [['kind' => 'category', 'entity_id' => 12]]],
            'a product' => [['cat_p_7'], [['kind' => 'product', 'entity_id' => 7]]],
            'every category' => [['cat_c'], [['kind' => 'all', 'entity_id' => 0]]],
            'every product' => [['cat_p'], [['kind' => 'all', 'entity_id' => 0]]],
            'every category, and one by its own tag' => [
                ['cat_c_12', 'cat_c'],
                [['kind' => 'all', 'entity_id' => 0], ['kind' => 'category', 'entity_id' => 12]],
            ],
            'a tag of another kind' => [['cms_b_3'], []],
            'a malformed id' => [['cat_p_12x'], []],
            'as many products as one statement holds' => [
                self::productTags(1000),
                array_map(
                    static fn (int $id): array => ['kind' => 'product', 'entity_id' => $id],
                    range(1, 1000)
                ),
            ],
            'more products than one statement holds' => [
                self::productTags(1001),
                [['kind' => 'all', 'entity_id' => 0]],
            ],
        ];
    }

    /**
     * @param int $count
     * @return list<string>
     */
    private static function productTags(int $count): array
    {
        return array_map(static fn (int $id): string => 'cat_p_' . $id, range(1, $count));
    }
}
