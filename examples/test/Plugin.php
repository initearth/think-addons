<?php

declare(strict_types=1);

namespace addons\test;

use think\addons\Plugin as BasePlugin;

class Plugin extends BasePlugin
{
    public function install(): bool
    {
        return true;
    }

    public function uninstall(): bool
    {
        return true;
    }

    public function testhook(mixed $params = null): string
    {
        return '<div class="test-hook">test hook</div>';
    }
}
