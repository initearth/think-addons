# 内置命令

`think\addons\Service::boot()` 始终注册以下两条命令，即使 `addons.enable => false` 也可用于排查与维护。

## `php think addons:config`

将包内 `src/config.php` 发布为项目 `config/addons.php`，便于覆盖默认配置项。

```bash
php think addons:config
```

目标文件已存在时不覆盖。配置项说明见 [配置项参考](config-options.md)。

## `php think addons:clear`

清理本包全部缓存：遍历已发现插件清理 `addons.config.{插件名}`，再清理 `addons.manifests` 与 `addons.manifests.hash`。

```bash
php think addons:clear
```

新增、修改或删除插件目录后可执行此命令；多数情况下清单缓存会按 `mtime` 指纹自动失效。缓存键细节见 [缓存与失效](../architecture/caching.md)。

## 插件命令

启用插件可在 `addon.json` 的 `commands` 中声明控制台命令类名，由 `AddonsManager::boot()` 通过 `Console::starting()` 注册。示例见 [插件清单](../concepts/manifest.md#字段说明) 与 `examples/demo/addon.json` 中的 `demo:hello`。
