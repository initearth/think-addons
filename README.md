# initearth/think-addons

面向 ThinkPHP 8 的清单驱动插件系统。

一个 `addon.json` 声明插件的全部扩展点，启动期不做反射扫描，不依赖全局函数，也不回写插件目录文件。

## 特性

- **单一插件清单**：元数据、钩子、路由、容器绑定、命令、菜单与配置 schema 集中在 `addon.json`，带逐字段结构校验。
- **显式钩子**：监听在清单中声明，不扫描 `Plugin.php`；默认不自动注册，安装不改变宿主事件行为。
- **单一路由表**：清单路由同时驱动注册与 `Route::buildUrl()` 反向生成，重复路径自动检测告警；原生地址可 301 规范化。
- **统一配置与响应**：配置以 `{前缀}addon_config` 表为唯一运行时存储；响应委托 `initearth/think-response`，与宿主共用五字段结构。

## 环境要求

- PHP >= 8.4（含 `ext-json`、`ext-mbstring`）
- `topthink/framework` ^8.1
- `topthink/think-view` ^2.0
- `initearth/think-response` ^9.0

## 安装

```bash
composer require initearth/think-addons
php think addons:config      # 可选：发布默认配置到 config/addons.php
php think service:discover
```

`think\addons\Service` 由 `composer.json` 的 `extra.think.services` 自动发现：`register()` 仅将 `AddonsManager` 单例绑定到容器（`app('addons')` 与 `think\AddonsManager` 为同一实例），`boot()` 注册内置命令并委托启动逻辑。

## 快速开始

在应用根目录创建 `addons/demo/`：

```text
addons/demo/
├─ addon.json
├─ Plugin.php
├─ controller/Index.php
└─ view/index.html
```

`addon.json`：

```json
{
    "name": "demo",
    "title": "示例插件",
    "version": "1.0.0",
    "status": true,
    "routes": { "/demo": "demo/index/index" },
    "config": {
        "welcome": { "title": "欢迎语", "type": "string", "default": "Hello Demo" }
    }
}
```

`Plugin.php`：

```php
<?php

declare(strict_types=1);

namespace addons\demo;

use think\addons\Plugin;

class Plugin extends Plugin
{
    public function install(): bool
    {
        return true;
    }

    public function uninstall(): bool
    {
        return true;
    }
}
```

`controller/Index.php`：

```php
<?php

declare(strict_types=1);

namespace addons\demo\controller;

use think\AddonsManager;
use think\addons\Controller;

class Index extends Controller
{
    public function index(): string
    {
        $welcome = $this->app->get(AddonsManager::class)->config()->get('demo', 'welcome');
        return $this->fetch('index', ['welcome' => $welcome]);
    }
}
```

访问 `/addons/demo/index/index` 或清单路由 `/demo`；在模板中生成地址：

```html
<a href="{:app('addons')->url('demo/index/index')}">demo</a>
```

## 全局开关

发布到 `config/addons.php` 的默认配置：

```php
return [
    'enable'             => true,
    'autoload'           => false,
    'allowed_apps'       => ['', 'index'],
    'canonical_redirect' => true,
    'middleware'         => [],
];
```

| 配置 | 说明 |
|------|------|
| `enable` | 插件系统总开关；`false` 时不注册钩子/服务/命令/路由，插件访问返回 404 |
| `autoload` | 是否在启动时自动注册 `addon.json` 的 `hooks`；`false` 时可手动调用 `app('addons')->hooks()->register()` |
| `allowed_apps` | 允许加载插件路由的应用名，空字符串表示单应用模式 |
| `canonical_redirect` | 是否将原生 `/addons/...` GET/HEAD 请求 301 到清单路由 |
| `middleware` | 附加到全部插件路由的公共中间件 |

## 核心约定

| 能力 | 约定 |
|------|------|
| 清单 | `addons/{name}/addon.json` 是唯一清单，`name` 须与目录名一致，命名空间为 `addons\{name}` |
| 配置 | `addon.json::config` 只声明结构与 `default`；运行时值统一存于 `{前缀}addon_config` 表 |
| 路由 | 键为 ThinkPHP 原生规则（支持 `<id>` / `<id?>`），值为 `插件/控制器/操作`，控制器支持点号多级写法 |
| 响应 | `Jump` trait 委托 `Initearth\ThinkResponse\Response`，提供 `success()`、`redirect()`、`error()`、`fail()`、`html()` |
| 缓存 | 清单按 `mtime` 指纹自动失效；配置写入自动清缓存；可运行 `php think addons:clear` 主动清理 |

## 内置命令

```bash
php think addons:config   # 发布默认配置到 config/addons.php
php think addons:clear    # 清理清单与配置缓存
```

## 文档

完整文档站：<https://initearth.github.io/think-addons/>

| 分层 | 内容 |
|------|------|
| [指南](docs/guide/index.md) | [安装与配置](docs/guide/installation.md)、[快速开始](docs/guide/quick-start.md) |
| [核心概念](docs/concepts/manifest.md) | [插件清单](docs/concepts/manifest.md)、[配置仓储](docs/concepts/config.md)、[钩子与事件](docs/concepts/hooks.md)、[路由与地址生成](docs/concepts/routing.md)、[控制器与统一响应](docs/concepts/controller.md) |
| [架构](docs/architecture/overview.md) | [架构概览](docs/architecture/overview.md)、[缓存与失效](docs/architecture/caching.md) |
| [参考](docs/reference/config-options.md) | [配置项参考](docs/reference/config-options.md)、[内置命令](docs/reference/commands.md)、[API 速查](docs/reference/api.md) |
| [开发](docs/development/testing.md) | [测试](docs/development/testing.md)、[文档站维护](docs/development/docs-site.md) |

本地预览文档站：

```bash
npm install
npm run docs:dev
```

## 示例与测试

`examples/test` 与 `examples/demo` 可直接复制到项目 `addons/` 目录，详见 [examples/README.md](examples/README.md)。

```bash
composer test
```

## License

Apache-2.0
