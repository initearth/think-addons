<?php

declare(strict_types=1);

namespace think\addons\middleware;

use Closure;
use think\AddonsManager;
use think\exception\HttpResponseException;
use think\Request;
use think\Response;

final class CanonicalUrl
{
    public function handle(Request $request, Closure $next): mixed
    {
        $manager = app(AddonsManager::class);
        if (!$manager->isEnabled()
            || (!$request->isGet() && !$request->isHead())
            || !app()->config->get('addons.canonical_redirect', true)
            || !str_starts_with($request->pathinfo(), 'addons/')) {
            return $next($request);
        }

        $addon      = $request->route('addon');
        $controller = $request->route('controller');
        $action     = $request->route('action');
        if (!is_string($addon) || !is_string($controller) || !is_string($action)) {
            return $next($request);
        }

        $params = array_merge($request->get(), (array) $request->route());
        unset($params['addon'], $params['controller'], $params['action']);

        $canonical = $manager->routes()->url($addon, $controller, $action, $params);
        if ($canonical === null
            || trim((string) parse_url($canonical, PHP_URL_PATH), '/') === trim($request->pathinfo(), '/')) {
            return $next($request);
        }

        throw new HttpResponseException(Response::create($canonical, 'redirect')->code(301));
    }
}
