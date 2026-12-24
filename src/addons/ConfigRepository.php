<?php

declare(strict_types=1);

namespace think\addons;

use InvalidArgumentException;
use think\facade\Cache;
use think\facade\Db;

final class ConfigRepository
{
    private const CACHE_PREFIX = 'addons.config.';

    public function __construct(private readonly ManifestRepository $manifests)
    {
    }

    /** @return array<string, mixed> */
    public function all(string $addon): array
    {
        $cached = Cache::get(self::CACHE_PREFIX . $addon);
        if (is_array($cached)) {
            return $cached;
        }

        $manifest = $this->manifests->find($addon);
        if ($manifest === null) {
            return [];
        }

        $defaults = [];
        foreach ($manifest->config as $field => $definition) {
            $defaults[$field] = is_array($definition) ? ($definition['default'] ?? null) : $definition;
        }

        $rows = Db::name('addon_config')->where('addon', $addon)->column('value', 'field');
        $values = $defaults;
        foreach ($rows as $field => $raw) {
            if (!array_key_exists($field, $defaults)) {
                continue;
            }
            $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
            $values[$field] = $decoded;
        }

        Cache::set(self::CACHE_PREFIX . $addon, $values);
        return $values;
    }

    public function get(string $addon, string $field, mixed $default = null): mixed
    {
        $all = $this->all($addon);
        return array_key_exists($field, $all) ? $all[$field] : $default;
    }

    /** @param array<string, mixed> $values */
    public function save(string $addon, array $values): void
    {
        $manifest = $this->manifests->find($addon);
        if ($manifest === null) {
            throw new InvalidArgumentException(sprintf('Unknown addon: %s', $addon));
        }
        foreach (array_keys($values) as $field) {
            if (!array_key_exists($field, $manifest->config)) {
                throw new InvalidArgumentException(sprintf('Unknown config field: %s.%s', $addon, $field));
            }
        }

        $now = time();
        Db::transaction(function () use ($addon, $values, $now): void {
            $existing = Db::name('addon_config')->where('addon', $addon)->column('id', 'field');
            foreach ($values as $field => $value) {
                $data = [
                    'value'       => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'update_time' => $now,
                ];
                if (isset($existing[$field])) {
                    Db::name('addon_config')->where('id', $existing[$field])->update($data);
                } else {
                    Db::name('addon_config')->insert($data + [
                        'addon'       => $addon,
                        'field'       => (string) $field,
                        'create_time' => $now,
                    ]);
                }
            }
        });

        $this->clearCache($addon);
    }

    public function set(string $addon, string $field, mixed $value): void
    {
        $this->save($addon, [$field => $value]);
    }

    public function purge(string $addon): void
    {
        Db::transaction(static function () use ($addon): void {
            Db::name('addon_config')->where('addon', $addon)->delete();
        });
        $this->clearCache($addon);
    }

    public function clearCache(string $addon): void
    {
        Cache::delete(self::CACHE_PREFIX . $addon);
    }
}
