# 快速开始

在应用根目录创建 `addons/demo/`：

```text
addons/demo/
├─ addon.json
├─ Plugin.php
├─ controller/Index.php
└─ view/index.html
```

## 插件清单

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

## 生命周期类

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

## 控制器与视图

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
- 模板与业务中生成地址：`app('addons')->url('demo/index/index')`，详见 [路由与地址生成](../concepts/routing.md)

## 清单变更后

清单首次读取即缓存到 `addons.manifests`，并按 `mtime` 指纹自动失效。如需主动清理：

```bash
php think addons:clear
```

```php
app('addons')->manifests()->clearCache();
```
