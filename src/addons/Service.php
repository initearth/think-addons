<?php

declare(strict_types=1);

namespace think\addons;

use think\AddonsManager;
use think\facade\Lang;

final class Service extends \think\Service
{
    public function register(): void
    {
        $manager = new AddonsManager($this->app);
        $this->app->instance(AddonsManager::class, $manager);
        $this->app->instance('addons', $manager);

        Lang::load([dirname(__DIR__) . '/lang/zh-cn.php']);
    }

    public function boot(): void
    {
        $this->app->get(AddonsManager::class)->boot();
    }
}
