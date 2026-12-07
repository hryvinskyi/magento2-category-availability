<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Api;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;

/**
 * Told after a refresh stored changes of availability
 *
 * A module registers its listener as an item of the `listeners` argument of
 * `Hryvinskyi\CategoryAvailability\Model\ChangeListenerPool` in its global di.xml. Each run of the refresh tells
 * every registered listener once, with every change it stored, and only when it stored at least one. A listener that
 * throws is logged and does not stop the others.
 *
 * @api
 */
interface AvailabilityChangeListenerInterface
{
    /**
     * React to the changes a refresh stored
     *
     * @param list<AvailabilityChangeInterface> $changes never empty
     * @return void
     */
    public function onAvailabilityChanged(array $changes): void;
}
