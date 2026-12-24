<?php

declare(strict_types=1);

namespace think\addons\command;

use think\AddonsManager;
use think\console\Command;
use think\console\Input;
use think\console\Output;

final class ClearCache extends Command
{
    protected function configure(): void
    {
        $this->setName('addons:clear')->setDescription('Clear addons manifest and config caches');
    }

    protected function execute(Input $input, Output $output): int
    {
        app(AddonsManager::class)->clearCache();
        $output->writeln('<info>addons cache cleared</info>');
        return 0;
    }
}
