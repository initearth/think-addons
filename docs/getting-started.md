# 快速开始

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

服务发现由 `composer.json` 的 `extra.think.services` 声明 `think\addons\Service`，`extra.think.config` 声明包内 `src/config.php`。安装后 `app('addons')` 与 `think\AddonsManager` 指向同一个单例。插件钩子默认不自动注册（`autoload => false`），如需按 `addon.json` 的 `hooks` 自动注册，请在 `config/addons.php` 中设置 `'autoload' => true`，或手动调用 `app('addons')->hooks()->register()`。

使用数据库配置前，需创建 `{前缀}addon_config` 表，结构见 [config.md](config.md)。

## 最小插件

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
    "routes": {
        "/demo": "demo/index/index"
    },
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

`view/index.html`：

```html
<h1>{$welcome}</h1>
<a href="{:app('addons')->url('demo/index/link')}">link</a>
```

## 访问

- 原生路由：`/addons/demo/index/index`
- 清单路由：`/demo`（受框架 `url_html_suffix` 影响，默认可能带 `.html` 后缀）
- 模板与业务中生成地址：`app('addons')->url('demo/index/index')`，详见 [routing.md](routing.md)

## 清单变更后

清单首次读取即缓存到 `addons.manifests`。新增、修改或删除插件后执行：

```php
app('addons')->manifests()->clearCache();
```
