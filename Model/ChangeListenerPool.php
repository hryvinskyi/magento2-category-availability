<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Model;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityChangeListenerInterface;
use Psr\Log\LoggerInterface;

/**
 * The listeners other modules register, told one after another
 *
 * The extension point of the module: a module adds its listener as an item of the `listeners` argument of this type
 * in its global di.xml, and nothing of this module is edited. A listener that throws is logged, and the listeners
 * after it are still told.
 *
 * @api
 */
class ChangeListenerPool implements AvailabilityChangeListenerInterface
{
    /**
     * @var array<string, AvailabilityChangeListenerInterface>
     */
    private readonly array $listeners;

    /**
     * @param LoggerInterface $logger
     * @param array<array-key,mixed> $listeners keyed by a name of the registering module's choice
     * @throws \InvalidArgumentException when an item is not a listener
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        array $listeners = []
    ) {
        $typed = [];
        foreach ($listeners as $name => $listener) {
            if (!$listener instanceof AvailabilityChangeListenerInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'The availability listener "%s" does not implement %s.',
                    $name,
                    AvailabilityChangeListenerInterface::class
                ));
            }
            $typed[(string) $name] = $listener;
        }
        $this->listeners = $typed;
    }

    /**
     * @inheritDoc
     */
    public function onAvailabilityChanged(array $changes): void
    {
        foreach ($this->listeners as $name => $listener) {
            try {
                $listener->onAvailabilityChanged($changes);
            } catch (\Throwable $exception) {
                $this->logger->error(
                    sprintf('The availability listener "%s" failed: %s', $name, $exception->getMessage()),
                    ['exception' => $exception]
                );
            }
        }
    }
}
