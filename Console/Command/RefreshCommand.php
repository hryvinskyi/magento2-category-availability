<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CategoryAvailability\Console\Command;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityRefreshInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `hryvinskyi:category-availability:refresh` — counts every category of every store view now and prints, per store
 * view, how many stored rows changed
 */
class RefreshCommand extends Command
{
    public const COMMAND_NAME = 'hryvinskyi:category-availability:refresh';

    /**
     * @param AvailabilityRefreshInterface $refresh
     * @param StoreManagerInterface $stores names the store views in the output
     */
    public function __construct(
        private readonly AvailabilityRefreshInterface $refresh,
        private readonly StoreManagerInterface $stores
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     */
    protected function configure(): void
    {
        $this->setName(self::COMMAND_NAME)
            ->setDescription((string) __('Count the products of every category in every store view now'));

        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $changed = $this->refresh->refreshAll();
        } catch (LocalizedException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        foreach ($changed as $storeId => $count) {
            $output->writeln((string) __(
                'Store view %1: %2 rows changed.',
                (string) $this->stores->getStore($storeId)->getCode(),
                $count
            ));
        }

        return Command::SUCCESS;
    }
}
