<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Setup\Patch\Data;

use Hryvinskyi\CategoryAvailability\Model\Queue\PendingQueue;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Queues a count of every category once, at installation, so the first scheduled run fills the table
 */
class QueueFirstCount implements DataPatchInterface
{
    /**
     * @param PendingQueue $queue
     */
    public function __construct(
        private readonly PendingQueue $queue
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $this->queue->addEverything();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
