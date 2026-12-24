<?php

declare(strict_types=1);

namespace think\addons\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;

final class ConfigPublish extends Command
{
    protected function configure(): void
    {
        $this->setName('addons:config')->setDescription('Publish the default addons config');
    }

    protected function execute(Input $input, Output $output): int
    {
        $target = config_path() . 'addons.php';
        if (is_file($target)) {
            throw new \RuntimeException(sprintf('Config file already exists: %s', $target));
        }
        copy(__DIR__ . '/../../config.php', $target);
        $output->writeln('<info>addons config published</info>');
        return 0;
    }
}
