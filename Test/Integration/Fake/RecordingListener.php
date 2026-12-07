<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Test\Integration\Fake;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityChangeListenerInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Model\ChangeListenerPool;
use Magento\TestFramework\ObjectManager;

/**
 * A listener that keeps what it was told, registered in the module's pool the way another module registers one
 */
class RecordingListener implements AvailabilityChangeListenerInterface
{
    /**
     * @var list<list<AvailabilityChangeInterface>>
     */
    private array $calls = [];

    /**
     * Register the recording listener in the pool and rebuild every service that holds the pool
     *
     * @param ObjectManager $objectManager
     * @param list<class-string> $holders services built with the pool, built again with the listener in it
     * @return self the shared, emptied listener
     */
    public static function register(ObjectManager $objectManager, array $holders): self
    {
        $objectManager->configure([
            ChangeListenerPool::class => [
                'arguments' => ['listeners' => ['recording' => ['instance' => self::class]]],
            ],
        ]);
        foreach ([ChangeListenerPool::class, ...$holders] as $holder) {
            $objectManager->removeSharedInstance($holder);
        }
        $listener = $objectManager->get(self::class);
        if (!$listener instanceof self) {
            throw new \LogicException('The recording listener could not be built.');
        }
        $listener->calls = [];

        return $listener;
    }

    /**
     * @inheritDoc
     */
    public function onAvailabilityChanged(array $changes): void
    {
        $this->calls[] = $changes;
    }

    /**
     * Forget what the listener was told so far
     *
     * @return void
     */
    public function forget(): void
    {
        $this->calls = [];
    }

    /**
     * Every call the listener received, each with the changes it was told
     *
     * @return list<list<AvailabilityChangeInterface>>
     */
    public function calls(): array
    {
        return $this->calls;
    }
}
