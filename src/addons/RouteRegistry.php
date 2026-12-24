<?php

declare(strict_types=1);

namespace think\addons;

use think\App;
use think\addons\middleware\CanonicalUrl;
use think\addons\support\Str;
use think\facade\Log;

final class RouteRegistry
{
    /** @var list<string> */
    private array $conflicts = [];

    public function __construct(
        private readonly App $app,
        private readonly ManifestRepository $manifests,
    ) {
    }

    /** @return list<string> */
    public function conflicts(): array
    {
        return $this->conflicts;
    }

    public function register(): void
    {
        $this->conflicts = [];
        $route = $this->app->route;
        $middleware = $this->commonMiddleware();

        $native = $route->rule('addons/:addon/[:controller]/[:action]', Route::class . '::execute')
            ->middleware(CanonicalUrl::class);
        foreach ($middleware as $item) {
            $native->middleware($item);
        }

        $seen = [];
        foreach ($this->manifests->enabled() as $manifest) {
            foreach ($manifest->routes as $rule => $target) {
                $rule = (string) $rule;
                $key = trim($rule, '/');
                if (isset($seen[$key])) {
                    $message = sprintf('Route "%s" of addon "%s" conflicts with "%s", ignored', $rule, $manifest->name, $seen[$key]);
                    $this->conflicts[] = $message;
                    Log::warning($message);
                    continue;
                }
                $parts = explode('/', trim((string) $target, '/'));
                if (count($parts) !== 3 || $parts[0] !== $manifest->name
                    || !Str::isValidController($parts[1]) || !Str::isValidIdentifier($parts[2])) {
                    continue;
                }
                $seen[$key] = $manifest->name;
                $item = $route->rule($rule, Route::class . '::execute')
                    ->name(Str::routeName($manifest->name, $rule))
                    ->completeMatch(true)
                    ->append([
                        'addon'      => $parts[0],
                        'controller' => $parts[1],
                        'action'     => $parts[2],
                    ]);
                foreach ($middleware as $mw) {
                    $item->middleware($mw);
                }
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

    /** @return list<string> */
    private function commonMiddleware(): array
    {
        $middleware = $this->app->config->get('addons.middleware', []);
        if (!is_array($middleware)) {
            return [];
        }
        return array_values(array_filter($middleware, static fn (mixed $item): bool => is_string($item) && $item !== ''));
    }
}
