<?php

declare(strict_types=1);

namespace think;

use think\addons\ConfigRepository;
use think\addons\HookRegistrar;
use think\addons\ManifestRepository;
use think\addons\Plugin;
use think\addons\RouteRegistry;
use think\addons\support\Str;
use think\event\RouteLoaded;
use think\facade\Event;

final class AddonsManager
{
    private readonly ManifestRepository $manifests;
    private readonly ConfigRepository $config;
    private readonly RouteRegistry $routes;
    private readonly HookRegistrar $hooks;

    public function __construct(private readonly App $app)
    {
        $this->manifests = new ManifestRepository($app);
        $this->config    = new ConfigRepository($this->manifests);
        $this->routes    = new RouteRegistry($app, $this->manifests);
        $this->hooks     = new HookRegistrar($this->manifests);
    }

    public function manifests(): ManifestRepository
    {
        return $this->manifests;
    }

    public function config(): ConfigRepository
    {
        return $this->config;
    }

    public function routes(): RouteRegistry
    {
        return $this->routes;
    }

    public function hooks(): HookRegistrar
    {
        return $this->hooks;
    }

    public function getAddonsPath(): string
    {
        return $this->manifests->getAddonsPath();
    }

    public function isEnabled(): bool
    {
        return (bool) $this->app->config->get('addons.enable', true);
    }

    public function getAddon(string $name): ?Plugin
    {
        if (!$this->isEnabled()) {
            return null;
        }
        $manifest = $this->manifests->find($name);
        if ($manifest === null || !$manifest->status) {
            return null;
        }
        $class = $manifest->pluginClass();
        if (!class_exists($class)) {
            return null;
        }
        return $this->app->make($class, [$this->app, $manifest]);
    }

    public function url(string $target, array $params = [], bool $domain = false): string
    {
        if (!$this->isEnabled()) {
            return '';
        }
        $parts = explode('/', trim($target, '/'));
        if (count($parts) !== 3 || !Str::isValidAddonName($parts[0])
            || !Str::isValidController($parts[1]) || !Str::isValidIdentifier($parts[2])) {
            return '';
        }
        [$addon, $controller, $action] = $parts;
        return $this->routes->url($addon, $controller, $action, $params, $domain)
            ?? $this->routes->nativeUrl($addon, $controller, $action, $params, $domain);
    }

    public function trigger(string $event, mixed $params = null): string
    {
        $results = Event::trigger($event, $params);
        $parts = [];
        foreach ($results as $result) {
            if (is_scalar($result) || $result instanceof \Stringable) {
                $parts[] = (string) $result;
            }
        }
        return implode('', $parts);
    }

    public function clearCache(): void
    {
        foreach (array_keys($this->manifests->all()) as $name) {
            $this->config->clearCache($name);
        }
        $this->manifests->clearCache();
    }

    public function uninstall(string $name): bool
    {
        $manifest = $this->manifests->find($name);
        if ($manifest === null) {
            return false;
        }
        $class = $manifest->pluginClass();
        if (!class_exists($class)) {
            return false;
        }
        $plugin = $this->app->make($class, [$this->app, $manifest]);
        if (!$plugin instanceof Plugin || !$plugin->uninstall()) {
            return false;
        }
        $this->config->purge($name);
        $this->manifests->clearCache();
        return true;
    }

    public function isAutoload(): bool
    {
        return (bool) $this->app->config->get('addons.autoload', false);
    }

    public function isAllowedApp(): bool
    {
        $allowed = (array) $this->app->config->get('addons.allowed_apps', ['', 'index']);
        return in_array($this->app->http->getName(), $allowed, true);
    }

    public function boot(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        if ($this->isAutoload()) {
            $this->hooks->register();
        }

        $bind = [];
        $commands = [];
        foreach ($this->manifests->enabled() as $manifest) {
            $bind = array_merge($bind, $manifest->services);
            foreach ($manifest->commands as $command) {
                if (is_string($command)) {
                    $commands[] = $command;
                }
            }
        }
        if ($bind !== []) {
            $this->app->bind($bind);
        }
        if ($commands !== []) {
            Console::starting(static function (Console $console) use ($commands): void {
                $console->addCommands($commands);
            });
        }

        Event::listen(RouteLoaded::class, function (): void {
            if ($this->isEnabled() && $this->isAllowedApp()) {
                $this->routes->register();
            }
        });
    }
}
