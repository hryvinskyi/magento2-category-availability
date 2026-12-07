<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Unit\Model;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityChangeListenerInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Model\ChangeListenerPool;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Every registered listener is told of the changes a run stored
 */
class ChangeListenerPoolTest extends TestCase
{
    public function testAListenerThatFailsIsLoggedAndTheNextOneIsStillTold(): void
    {
        $failing = $this->createMock(AvailabilityChangeListenerInterface::class);
        $failing->method('onAvailabilityChanged')->willThrowException(new \RuntimeException('broken listener'));
        $heard = [];
        $next = $this->createMock(AvailabilityChangeListenerInterface::class);
        $next->method('onAvailabilityChanged')->willReturnCallback(
            static function (array $changes) use (&$heard): void {
                $heard[] = $changes;
            }
        );
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');
        $changes = [$this->createMock(AvailabilityChangeInterface::class)];

        (new ChangeListenerPool($logger, ['failing' => $failing, 'next' => $next]))->onAvailabilityChanged($changes);

        self::assertSame([$changes], $heard);
    }
}
