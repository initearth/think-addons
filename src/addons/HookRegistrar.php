<?php

declare(strict_types=1);

namespace think\addons;

use think\facade\Event;

final class HookRegistrar
{
    public function __construct(private readonly ManifestRepository $manifests)
    {
    }

    public function register(): void
    {
        $events = [];
        foreach ($this->manifests->enabled() as $manifest) {
            foreach ($manifest->hooks as $event => $listeners) {
                foreach ((array) $listeners as $listener) {
                    if (is_string($listener)) {
                        $events[$event][] = $this->resolve($listener);
                    }
                }
            }
        }
        if ($events !== []) {
            Event::listenEvents($events);
        }
    }

    /** @return array{0: string, 1: string}|string */
    private function resolve(string $listener): array|string
    {
        if (str_contains($listener, '@')) {
            [$class, $method] = explode('@', $listener, 2);
            return [$class, $method];
        }
        return $listener;
    }
}
