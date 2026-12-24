<?php

declare(strict_types=1);

namespace think\addons;

use think\AddonsManager;
use think\exception\HttpException;
use think\facade\Event;

final class Route
{
    public static function execute(): mixed
    {
        $app     = app();
        $manager = $app->get(AddonsManager::class);
        if (!$manager->isAllowedApp()) {
            throw new HttpException(404, lang('addon not available'));
        }

        $request    = $app->request;
        $addon      = $request->route('addon');
        $controller = $request->route('controller');
        $action     = $request->route('action');

        if (!is_string($addon) || !is_string($controller) || !is_string($action)
            || !support\Str::isValidAddonName($addon)
            || !support\Str::isValidIdentifier($controller)
            || !support\Str::isValidIdentifier($action)) {
            throw new HttpException(404, lang('addon not found'));
        }

        $manifest = $manager->manifests()->find($addon);
        if ($manifest === null || !$manifest->status) {
            throw new HttpException(404, lang('addon not found'));
        }

        Event::trigger('addons_begin', $request);
        $request->addon = $addon;
        $request->setController($controller)->setAction($action);

        $class = '\\addons\\' . $addon . '\\controller\\' . support\Str::studly($controller);
        if (!class_exists($class)) {
            throw new HttpException(404, lang('addon controller not found'));
        }

        try {
            $method = new \ReflectionMethod($class, $action);
        } catch (\ReflectionException) {
            throw new HttpException(404, lang('addon action not found'));
        }

        if (!$method->isPublic()
            || $method->getDeclaringClass()->getName() !== ltrim($class, '\\')
            || str_starts_with($action, '_')) {
            throw new HttpException(404, lang('addon action not found'));
        }

        $instance = $app->make($class);
        Event::trigger('addons_action_begin', [$instance, $action]);

        return $app->invokeMethod([$instance, $action]);
    }
}
