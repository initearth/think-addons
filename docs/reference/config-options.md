# 配置项参考

包内默认配置位于 `src/config.php`，由 `composer.json` 的 `extra.think.config` 注册；项目可在 `config/addons.php` 覆盖，或使用 `php think addons:config` 发布默认配置后修改。

```php
return [
    'enable'             => true,
    'autoload'           => false,
    'allowed_apps'       => ['', 'index'],
    'canonical_redirect' => true,
    'middleware'         => [],
];
```

| 键 | 类型 | 默认值 | 说明 |
|----|------|--------|------|
| `enable` | bool | `true` | 插件系统总开关。关闭后不加载语言包、不注册钩子/服务/命令/路由；`Route::execute()` 返回 404，`url()` 返回空字符串，`getAddon()` 返回 `null`。容器仍绑定 `AddonsManager` 单例以便查询 `isEnabled()` |
| `autoload` | bool | `false` | 是否在 `boot()` 中自动读取 `addon.json` 的 `hooks` 并注册监听。关闭时可手动调用 `app('addons')->hooks()->register()` |
| `allowed_apps` | array | `['', 'index']` | 允许加载和执行插件路由的应用名；空字符串表示单应用模式。其他应用访问插件地址返回 404 |
| `canonical_redirect` | bool | `true` | 是否启用原生 `/addons/...` 地址到清单路由的 301 规范化（仅 GET/HEAD） |
| `middleware` | array | `[]` | 附加到原生路由与全部清单路由的公共中间件类名列表 |

响应结构与业务码配置属于 `initearth/think-response`，位于 `config/think_response.php`；本包不再维护独立响应配置。

相关阅读：[安装与配置](../guide/installation.md)、[钩子与事件](../concepts/hooks.md)、[路由与地址生成](../concepts/routing.md)、[内置命令](commands.md)。
