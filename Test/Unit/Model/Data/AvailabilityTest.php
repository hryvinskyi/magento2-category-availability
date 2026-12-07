<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Data;

use Hryvinskyi\CategoryAvailability\Model\Data\Availability;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Figures that no count can give are refused rather than stored or answered
 */
class AvailabilityTest extends TestCase
{
    /**
     * @param int $listed
     * @param int $inStock
     * @param bool $branchHasStock
     * @return void
     */
    #[DataProvider('impossibleFigures')]
    public function testFiguresNoCountCanGiveAreRefused(int $listed, int $inStock, bool $branchHasStock): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Availability($listed, $inStock, $branchHasStock);
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: bool}>
     */
    public static function impossibleFigures(): array
    {
        return [
            'more products in stock than listed' => [1, 2, true],
            'a negative count' => [-1, 0, false],
            'a product in stock without stock in the branch' => [1, 1, false],
        ];
    }
}
