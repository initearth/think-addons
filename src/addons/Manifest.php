<?php

declare(strict_types=1);

namespace think\addons;

final readonly class Manifest
{
    /**
     * @param array<string, list<string>> $hooks
     * @param array<string, string>       $routes
     * @param array<string, string>       $services
     * @param list<string>                $commands
     * @param array<mixed>                $menu
     * @param array<string, array<mixed>> $config
     */
    public function __construct(
        public string $name,
        public string $path,
        public string $title,
        public string $version,
        public string $description,
        public bool $status,
        public array $hooks = [],
        public array $routes = [],
        public array $services = [],
        public array $commands = [],
        public array $menu = [],
        public array $config = [],
    ) {
    }

    public function pluginClass(): string
    {
        return '\\addons\\' . $this->name . '\\Plugin';
    }
}
