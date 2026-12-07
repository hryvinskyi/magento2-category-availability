<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Rule;

use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;
use Hryvinskyi\CategoryAvailability\Model\Data\Availability;
use Hryvinskyi\CategoryAvailability\Model\Rule\ChangeClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a change of a category's figures is called: emptiness is judged over the category and everything below it,
 * so only the branch mark says whether a category became empty or available again; any other difference is a change
 * of figures, and equal figures are no change at all
 */
class ChangeClassifierTest extends TestCase
{
    /**
     * @param array{0: int, 1: int, 2: bool} $before listed, in stock, stock in the branch
     * @param array{0: int, 1: int, 2: bool} $after listed, in stock, stock in the branch
     * @param ChangeKind|null $expected
     * @return void
     */
    #[DataProvider('changes')]
    public function testAChangeIsNamedByWhatAVisitorCanStillBuyInTheBranch(
        array $before,
        array $after,
        ?ChangeKind $expected
    ): void {
        $classifier = new ChangeClassifier();

        self::assertSame(
            $expected,
            $classifier->classify(new Availability(...$before), new Availability(...$after))
        );
    }

    /**
     * @return array<string, array{0: array{int, int, bool}, 1: array{int, int, bool}, 2: ChangeKind|null}>
     */
    public static function changes(): array
    {
        return [
            'one of two products in stock goes out of stock' => [
                [2, 2, true], [2, 1, true], ChangeKind::FiguresChanged,
            ],
            'the last product in stock goes out of stock' => [
                [1, 1, true], [1, 0, false], ChangeKind::BecameEmpty,
            ],
            'a product comes back in stock where none was' => [
                [1, 0, false], [1, 1, true], ChangeKind::BecameAvailable,
            ],
            'a product is listed while none is in stock' => [
                [1, 0, false], [2, 0, false], ChangeKind::FiguresChanged,
            ],
            'only a category below loses its last product in stock' => [
                [0, 0, true], [0, 0, false], ChangeKind::BecameEmpty,
            ],
            'nothing differs' => [
                [3, 1, true], [3, 1, true], null,
            ],
        ];
    }
}
