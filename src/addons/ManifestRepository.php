<?php

declare(strict_types=1);

namespace think\addons;

use think\App;
use think\addons\support\Str;
use think\facade\Cache;

final class ManifestRepository
{
    private const CACHE_KEY = 'addons.manifests';
    private const CACHE_HASH_KEY = 'addons.manifests.hash';

    /** @var array<string, Manifest>|null */
    private ?array $manifests = null;

    /** @var list<string> */
    private array $errors = [];

    public function __construct(private readonly App $app)
    {
    }

    /** @return array<string, Manifest> */
    public function all(): array
    {
        if ($this->manifests !== null) {
            return $this->manifests;
        }

        $hash = $this->fingerprint();
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached) && isset($cached['manifests'])
            && Cache::get(self::CACHE_HASH_KEY) === $hash) {
            $this->manifests = $cached['manifests'];
            $this->errors = $cached['errors'] ?? [];
            return $this->manifests;
        }

        $this->manifests = $this->scan();
        Cache::set(self::CACHE_KEY, ['manifests' => $this->manifests, 'errors' => $this->errors]);
        Cache::set(self::CACHE_HASH_KEY, $hash);
        return $this->manifests;
    }

    public function find(string $name): ?Manifest
    {
        if (!Str::isValidAddonName($name)) {
            return null;
        }
        return $this->all()[$name] ?? null;
    }

    /** @return array<string, Manifest> */
    public function enabled(): array
    {
        return array_filter($this->all(), static fn (Manifest $m): bool => $m->status);
    }

    /** @return list<string> */
    public function errors(): array
    {
        $this->all();
        return $this->errors;
    }

    public function clearCache(): void
    {
        $this->manifests = null;
        $this->errors = [];
        Cache::delete(self::CACHE_KEY);
        Cache::delete(self::CACHE_HASH_KEY);
    }

    public function getAddonsPath(): string
    {
        return rtrim($this->app->getRootPath(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'addons' . DIRECTORY_SEPARATOR;
    }

    private function fingerprint(): string
    {
        $base = $this->getAddonsPath();
        if (!is_dir($base)) {
            return '0';
        }
        $parts = [(string) filemtime($base)];
        foreach (new \DirectoryIterator($base) as $entry) {
            if ($entry->isDot() || !$entry->isDir()) {
                continue;
            }
            $file = $entry->getPathname() . DIRECTORY_SEPARATOR . 'addon.json';
            $parts[] = $entry->getFilename() . ':' . (is_file($file) ? (string) filemtime($file) : '-');
        }
        sort($parts);
        return hash('xxh128', implode('|', $parts));
    }

    /** @return array<string, Manifest> */
    private function scan(): array
    {
        $this->errors = [];
        $base = $this->getAddonsPath();
        if (!is_dir($base)) {
            return [];
        }

        $manifests = [];
        foreach (new \DirectoryIterator($base) as $entry) {
            if ($entry->isDot() || !$entry->isDir()) {
                continue;
            }
            $name = $entry->getFilename();
            if (!Str::isValidAddonName($name)) {
                continue;
            }
            $file = $entry->getPathname() . DIRECTORY_SEPARATOR . 'addon.json';
            if (!is_file($file)) {
                continue;
            }
            try {
                $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($data)) {
                    throw new \InvalidArgumentException('manifest must be a JSON object');
                }
                $errors = ManifestValidator::validate($data, $name);
                if ($errors !== []) {
                    $this->errors[] = sprintf('%s: %s', $file, implode('; ', $errors));
                    continue;
                }
                $manifests[$name] = new Manifest(
                    name: $name,
                    path: $entry->getPathname() . DIRECTORY_SEPARATOR,
                    title: (string) ($data['title'] ?? $name),
                    version: (string) ($data['version'] ?? '0.0.0'),
                    description: (string) ($data['description'] ?? ''),
                    status: (bool) ($data['status'] ?? true),
                    hooks: $data['hooks'] ?? [],
                    routes: $data['routes'] ?? [],
                    services: $data['services'] ?? [],
                    commands: $data['commands'] ?? [],
                    menu: $data['menu'] ?? [],
                    config: $data['config'] ?? [],
                );
            } catch (\Throwable $e) {
                $this->errors[] = sprintf('%s: %s', $file, $e->getMessage());
            }
        }

        return $manifests;
    }
}
