# 安装与配置

## 环境要求

- PHP >= 8.4
- `topthink/framework` ^8.1
- `topthink/think-view` ^2.0
- `initearth/think-response` ^9.0

## 安装

```bash
composer require initearth/think-addons
php think addons:config      # 可选：发布默认配置到 config/addons.php
php think service:discover
```

`composer.json` 的 `extra.think.services` 声明 `think\addons\Service`，`extra.think.config` 声明包内 `src/config.php`。安装后 `app('addons')` 与 `think\AddonsManager` 指向同一个单例。

## 启用与钩子开关

项目级配置发布到 `config/addons.php`：

```php
return [
    'enable'             => true,
    'autoload'           => false,
    'allowed_apps'       => ['', 'index'],
    'canonical_redirect' => true,
    'middleware'         => [],
];
```

- `enable`：插件系统总开关，默认 `true`。设为 `false` 时不注册钩子、服务、命令与路由，插件分发返回 404，`url()` 返回空字符串，`getAddon()` 返回 `null`。容器仍绑定 `AddonsManager` 单例，宿主可通过 `isEnabled()` 查询状态。
- `autoload`：是否自动读取并注册 `addon.json` 中声明的插件钩子，默认 `false`（安装不改变宿主事件行为）。设为 `true` 时由 `AddonsManager::boot()` 自动注册，也可随时手动调用 `app('addons')->hooks()->register()`。

完整说明见 [配置项参考](../reference/config-options.md) 与 [钩子与事件](../concepts/hooks.md)。

## 配置表

使用数据库配置前需创建 `{前缀}addon_config` 表，建表语句见 [配置仓储](../concepts/config.md#数据表)。

接下来创建第一个插件：[快速开始](quick-start.md)。
