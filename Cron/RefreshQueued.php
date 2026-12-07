<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Cron;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityRefreshInterface;

/**
 * The scheduled run, every minute: works through what is queued
 */
class RefreshQueued
{
    /**
     * @param AvailabilityRefreshInterface $refresh
     */
    public function __construct(
        private readonly AvailabilityRefreshInterface $refresh
    ) {
    }

    /**
     * Work through what is queued; ends at once while another refresh runs
     *
     * @return void
     */
    public function execute(): void
    {
        $this->refresh->refreshQueued();
    }
}
