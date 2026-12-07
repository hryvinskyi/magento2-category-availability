<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Integration\Fake;

use Hryvinskyi\CategoryAvailability\Model\Refresh\AvailabilityWriter;

/**
 * The real writer, which lets a change of the catalogue arrive while the first store view is being counted, as a
 * save in another process does
 */
class QueueingWhileCountingWriter extends AvailabilityWriter
{
    /**
     * @var (callable(): void)|null
     */
    private $whileCounting = null;

    /**
     * Run something once, while the next count is under way
     *
     * @param callable(): void $change
     * @return void
     */
    public function whileCounting(callable $change): void
    {
        $this->whileCounting = $change;
    }

    /**
     * @inheritDoc
     */
    public function write(int $storeId, ?array $categoryIds): array
    {
        $change = $this->whileCounting;
        $this->whileCounting = null;
        if ($change !== null) {
            $change();
        }

        return parent::write($storeId, $categoryIds);
    }
}
