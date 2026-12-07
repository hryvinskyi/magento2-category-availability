<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model\Rule;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;

/**
 * Names a change of a category's figures by what it means to a visitor
 *
 * Emptiness is judged over the category and everything below it, so the stock in the branch alone decides whether a
 * category became empty or available again, also when its own figures stayed the same; any other difference is a
 * change of figures, and equal figures are no change.
 */
class ChangeClassifier
{
    /**
     * The kind of a change from one set of figures to another
     *
     * @param AvailabilityInterface $before
     * @param AvailabilityInterface $after
     * @return ChangeKind|null null when nothing differs
     */
    public function classify(AvailabilityInterface $before, AvailabilityInterface $after): ?ChangeKind
    {
        if ($before->hasStockInBranch() && !$after->hasStockInBranch()) {
            return ChangeKind::BecameEmpty;
        }
        if (!$before->hasStockInBranch() && $after->hasStockInBranch()) {
            return ChangeKind::BecameAvailable;
        }
        if ($before->getListedCount() !== $after->getListedCount()
            || $before->getInStockCount() !== $after->getInStockCount()
        ) {
            return ChangeKind::FiguresChanged;
        }

        return null;
    }
}
