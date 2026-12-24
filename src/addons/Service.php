<?php

declare(strict_types=1);

namespace think\addons;

use think\AddonsManager;
use think\addons\command\ClearCache;
use think\addons\command\ConfigPublish;
use think\facade\Lang;

final class Service extends \think\Service
{
    public function register(): void
    {
        $manager = new AddonsManager($this->app);
        $this->app->instance(AddonsManager::class, $manager);
        $this->app->instance('addons', $manager);
    }

    public function boot(): void
    {
        $this->commands([ConfigPublish::class, ClearCache::class]);

        $manager = $this->app->get(AddonsManager::class);
        if (!$manager->isEnabled()) {
            return;
        }
        Lang::load([dirname(__DIR__) . '/lang/zh-cn.php']);
        $manager->boot();
    }
}
