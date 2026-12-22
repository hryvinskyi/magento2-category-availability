<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model\Queue;

use Hryvinskyi\CategoryAvailability\Model\Queue\QueuedByRequest;
use PHPUnit\Framework\TestCase;

/**
 * What one request queued, remembered while it is little enough to be counted at once
 */
class QueuedByRequestTest extends TestCase
{
    public function testAKindQueuedMoreOftenThanIsCountedAtOnceIsForgottenAndTheOtherKindIsKept(): void
    {
        $queued = new QueuedByRequest();
        $queued->note([['kind' => 'category', 'entity_id' => 5]]);

        $queued->note($this->products(1, 100));
        $most = count($queued->products());
        $queued->note($this->products(101, 101));

        self::assertSame(
            [
                'as many products as are counted at once' => 100,
                'one more' => [],
                'left to count' => [['kind' => 'category', 'entity_id' => 5]],
            ],
            [
                'as many products as are counted at once' => $most,
                'one more' => $queued->products(),
                'left to count' => $queued->take(),
            ]
        );
    }

    public function testACountOfEverythingIsLeftToTheScheduledRunAndWhatElseWasQueuedIsTakenOnce(): void
    {
        $queued = new QueuedByRequest();
        $queued->note([['kind' => 'all', 'entity_id' => 0], ['kind' => 'category', 'entity_id' => 12]]);
        $queued->note([['kind' => 'category', 'entity_id' => 12], ['kind' => 'product', 'entity_id' => 7]]);

        self::assertSame(
            [
                [['kind' => 'category', 'entity_id' => 12], ['kind' => 'product', 'entity_id' => 7]],
                [],
            ],
            [$queued->take(), $queued->take()]
        );
    }

    /**
     * @return list<array{kind: string, entity_id: int}>
     */
    private function products(int $first, int $last): array
    {
        return array_map(
            static fn (int $id): array => ['kind' => 'product', 'entity_id' => $id],
            range($first, $last)
        );
    }
}
