<?php

declare(strict_types=1);

namespace think\addons;

use think\App;
use think\addons\middleware\CanonicalUrl;
use think\addons\support\Str;

final class RouteRegistry
{
    public function __construct(
        private readonly App $app,
        private readonly ManifestRepository $manifests,
    ) {
    }

    public function register(): void
    {
        $route = $this->app->route;
        $route->rule('addons/:addon/[:controller]/[:action]', Route::class . '::execute')
            ->middleware(CanonicalUrl::class);

        foreach ($this->manifests->enabled() as $manifest) {
            foreach ($manifest->routes as $rule => $target) {
                $rule = (string) $rule;
                $parts = explode('/', trim((string) $target, '/'));
                if (count($parts) !== 3 || $parts[0] !== $manifest->name) {
                    continue;
                }
                if (!Str::isValidIdentifier($parts[1]) || !Str::isValidIdentifier($parts[2])) {
                    continue;
                }
                $route->rule($rule, Route::class . '::execute')
                    ->name(Str::routeName($manifest->name, $rule))
                    ->completeMatch(true)
                    ->append([
                        'addon'      => $parts[0],
                        'controller' => $parts[1],
                        'action'     => $parts[2],
                    ]);
            }
        }
    }

    public function url(string $addon, string $controller, string $action, array $params = [], bool $domain = false): ?string
    {
        $manifest = $this->manifests->find($addon);
        if ($manifest === null || !$manifest->status) {
            return null;
        }

        $target = $addon . '/' . $controller . '/' . $action;
        $rules = [];
        foreach ($manifest->routes as $rule => $value) {
            if (trim((string) $value, '/') === $target) {
                $rules[] = (string) $rule;
            }
        }
        if ($rules === []) {
            return null;
        }

        usort($rules, static fn (string $a, string $b): int =>
            preg_match_all('/<\w+\??>/', $b) <=> preg_match_all('/<\w+\??>/', $a));

        foreach ($rules as $rule) {
            $name = Str::routeName($addon, $rule);
            if ($this->app->route->getName($name) === []) {
                continue;
            }
            $url = $this->app->route->buildUrl('[' . $name . ']', $params);
            if ($domain) {
                $url->domain(true);
            }
            return (string) $url;
        }

        return null;
    }

    public function nativeUrl(string $addon, string $controller, string $action, array $params = [], bool $domain = false): string
    {
        $url = $this->app->route->buildUrl('/addons/' . $addon . '/' . $controller . '/' . $action, $params);
        if ($domain) {
            $url->domain(true);
        }
        return (string) $url;
    }
}
