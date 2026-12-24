<?php

declare(strict_types=1);

namespace addons\demo;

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

    public function demoContent(mixed $params = null): string
    {
        return '<div class="demo-hook">demo hook</div>';
    }
}
