<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Rule;

use Hryvinskyi\CategoryAvailability\Model\Rule\BranchStockFold;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A category has stock in its branch when it has a product in stock itself or a category below it has stock in its
 * branch; nothing else gives a category the mark
 */
class BranchStockFoldTest extends TestCase
{
    /**
     * @param array<int, int> $parents category ID => parent ID; 2 is the root, its parent 1 is outside the tree
     * @param list<int> $stocked the categories with a product in stock of their own
     * @param array<int, bool> $expected
     * @return void
     */
    #[DataProvider('trees')]
    public function testStockInABranchRisesFromTheCategoriesThatHaveIt(
        array $parents,
        array $stocked,
        array $expected
    ): void {
        $marks = (new BranchStockFold())->fold($parents, $stocked);
        ksort($marks);

        self::assertSame($expected, $marks);
    }

    /**
     * @return array<string, array{0: array<int, int>, 1: list<int>, 2: array<int, bool>}>
     */
    public static function trees(): array
    {
        return [
            'a parent without stock above a child with stock' => [
                [2 => 1, 10 => 2, 11 => 10],
                [11],
                [2 => true, 10 => true, 11 => true],
            ],
            'a parent whose only stocked child has lost its stock' => [
                [2 => 1, 10 => 2, 11 => 10],
                [],
                [2 => false, 10 => false, 11 => false],
            ],
            'a sibling branch without stock beside one with stock' => [
                [2 => 1, 10 => 2, 11 => 10, 20 => 2, 21 => 20],
                [11],
                [2 => true, 10 => true, 11 => true, 20 => false, 21 => false],
            ],
            'three levels above the stocked category' => [
                [2 => 1, 10 => 2, 11 => 10, 12 => 11],
                [12],
                [2 => true, 10 => true, 11 => true, 12 => true],
            ],
            'a parent with stock of its own above an empty child' => [
                [2 => 1, 10 => 2, 11 => 10],
                [10],
                [2 => true, 10 => true, 11 => false],
            ],
        ];
    }
}
