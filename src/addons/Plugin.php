<?php

declare(strict_types=1);

namespace think\addons;

use think\App;

abstract class Plugin
{
    public function __construct(
        protected readonly App $app,
        protected readonly Manifest $manifest,
    ) {
    }

    abstract public function install(): bool;

    abstract public function uninstall(): bool;
}
