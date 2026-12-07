<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Api\Data;

/**
 * What a change of a category's availability means to a visitor
 *
 * Emptiness is judged over the category and every category below it, so a category becomes empty or available
 * again only when its stock in the branch flips; any other change of its figures is a change of figures.
 *
 * @api
 */
enum ChangeKind: string
{
    /** It had a product in stock in its branch and has none now */
    case BecameEmpty = 'became_empty';

    /** It had no product in stock in its branch and has one now */
    case BecameAvailable = 'became_available';

    /** A figure changed while its stock in the branch did not */
    case FiguresChanged = 'figures_changed';
}
