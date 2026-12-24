# 缓存与失效

本包只使用三类缓存键，配置与清单均不做文件/数据库双写。

| 键 | 内容 | 失效方式 |
|----|------|----------|
| `addons.manifests` | `['manifests' => array<string, Manifest>, 'errors' => list<string>]` | `mtime` 指纹变化自动失效；`manifests()->clearCache()` 或 `php think addons:clear` |
| `addons.manifests.hash` | `addons/` 目录及每个 `addon.json` 的 `mtime` 指纹 | 同上 |
| `addons.config.{插件名}` | schema 默认值与数据库记录合并后的配置数组 | `config()->clearCache($addon)`、`save()`/`set()` 自动失效、`purge()` 或 `addons:clear` |

## 清单缓存

`ManifestRepository` 首次读取时扫描一层 `addons/*/addon.json`，使用 `ManifestValidator` 校验后写入缓存，同时记录 `addon.json` 文件的 `mtime` 指纹。部署新版清单时指纹变化会自动失效，无需手动清缓存；解析或校验失败的插件会被跳过，具体错误可通过 `manifests()->errors()` 查看。详见 [插件清单](../concepts/manifest.md#加载与校验)。

## 配置缓存

`ConfigRepository::all()` 合并清单 `default` 与 `{前缀}addon_config` 表记录后缓存；`save()` 采用单事务批量 upsert，成功后自动清除对应插件缓存。数据库表不存在时异常直接抛出，不做静默降级，以便尽早发现部署问题。详见 [配置仓储](../concepts/config.md)。

## 主动清理

```bash
php think addons:clear
```

等价于调用 `app('addons')->clearCache()`：先遍历全部已发现插件清理配置缓存，再清理清单缓存。

卸载插件时调用 `app('addons')->uninstall('demo')`，在插件类 `uninstall()` 成功后执行 `ConfigRepository::purge('demo')` 与清单缓存失效。命令说明见 [内置命令](../reference/commands.md)。
