## ThinkPHP-PanGu - 盘古ThinkPHP开源索引!
面向 ThinkPHP 的开源工程索引：组件、框架、服务与发布工具，按能力组织，持续整理。
仓库地址：**<https://github.com/initearth/ThinkPHP-PanGu/>**
在线站点：**<https://initearth.github.io/ThinkPHP-PanGu/>**

# initearth/think-addons

面向 ThinkPHP 8 的清单驱动插件系统：插件发现、显式钩子、单一路由表、配置仓储、控制器基类与地址生成。

## 环境要求

- PHP >= 8.4
- `topthink/framework` ^8.1
- `topthink/think-view` ^2.0
- `initearth/think-response` ^9.0

## 安装

```bash
composer require initearth/think-addons
php think addons:config   # 可选：发布配置到 config/addons.php
php think service:discover
```

`think\addons\Service` 由 `composer.json` 的 `extra.think.services` 自动发现；`register()` 仅把 `AddonsManager` 单例绑定到容器（`app('addons')` 与 `think\AddonsManager`），`boot()` 委托启动逻辑。

## 快速开始

在应用根目录创建 `addons/demo/`：

```text
addons/demo/
├─ addon.json            # 唯一插件清单（必需）
├─ Plugin.php            # 插件生命周期与钩子方法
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
    "hooks": {
        "demo_content": ["addons\\demo\\Plugin@demoContent"]
    },
    "routes": {
        "/demo": "demo/index/index",
        "/demo/link/<id?>": "demo/index/link"
    },
    "services": {},
    "commands": [],
    "menu": [],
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
    public function install(): bool { return true; }
    public function uninstall(): bool { return true; }

    public function demoContent(mixed $params = null): string
    {
        return '<div class="demo-hook">demo hook</div>';
    }
}
```

控制器：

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

模板中生成地址：

```html
<a href="{:app('addons')->url('demo/index/link', ['id' => 1])}">link</a>
```

## 清单字段

| 字段 | 说明 |
|------|------|
| `name` | 插件标识，须与目录名一致，仅允许小写字母、数字、下划线，且以字母开头 |
| `title` / `description` / `version` | 展示信息 |
| `status` | 是否启用；`false` 时不注册路由、钩子、服务与命令 |
| `hooks` | `事件名 => ["完整类名@方法", ...]`，显式声明，不反射扫描 |
| `routes` | `ThinkPHP 路由规则 => 插件/控制器/操作`，同时用于注册与反向生成 |
| `services` | 容器绑定映射 |
| `commands` | 控制台命令类名列表 |
| `menu` | 菜单数据数组，由宿主决定消费方式 |
| `config` | 配置 schema，字段定义中的 `default` 提供默认值 |

清单在首次读取时解析并缓存到 `addons.manifests`，插件安装/卸载/变更后调用 `app('addons')->manifests()->clearCache()` 失效。

## 配置

`config` 字段只声明结构与默认值，运行时值统一存于 `{前缀}addon_config` 表，由 `ConfigRepository` 读取并缓存到 `addons.config.{插件名}`；写入时批量 upsert、事务提交并清除缓存，不回写插件目录文件。

```sql
CREATE TABLE IF NOT EXISTS `addon_config` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `addon` varchar(50) NOT NULL DEFAULT '',
  `field` varchar(100) NOT NULL DEFAULT '',
  `value` text COMMENT 'JSON 值',
  `create_time` int(11) NOT NULL DEFAULT 0,
  `update_time` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_addon_field` (`addon`, `field`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

```php
$config = app('addons')->config();
$config->all('demo');                 // 全部配置项（默认值 + 数据库覆盖）
$config->get('demo', 'welcome');      // 单个配置项
$config->save('demo', ['welcome' => 'Hi']);
$config->set('demo', 'welcome', 'Hi');
```

## 路由与地址生成

- 原生路由：`/addons/{插件}/{控制器}/{方法}`，参数以标准查询串传递
- 清单路由：由 `RouteRegistry` 按 `name` 注册到框架路由表，反向生成直接调用 `Route::buildUrl('[name]', $params)`，占位符按 ThinkPHP 原生 `<id>` / `<id?>` 语法填充，剩余参数自动转为查询串
- 同一目标有多条规则时，占位符多的规则优先
- `app('addons')->url('demo/index/link', ['id' => 1])` 优先返回清单路由地址，未命中时回退原生地址；`url(..., [], true)` 返回带域名的绝对地址
- 访问原生地址且存在可用清单路由时，`CanonicalUrl` 中间件对 GET/HEAD 请求做 301 规范化；可由 `config/addons.php` 的 `canonical_redirect` 关闭
- `addons.enable` 为插件系统总开关（默认 `true`）；设为 `false` 时停用全部钩子、服务、命令与路由，插件访问返回 404
- 路由仅在 `allowed_apps` 配置的应用中注册（默认 `['', 'index']`，即单应用与 `index` 应用）；`middleware` 可声明附加到全部插件路由的公共中间件
- 控制器支持点号多级写法（如 `admin.index` 对应 `controller/Admin/Index.php`）；重复路径规则会记录告警并保留先注册者

## 钩子与事件

在 `addon.json` 中显式声明监听：

```json
"hooks": { "OrderPaid": ["addons\\demo\\Plugin@onOrderPaid"] }
```

`addons.autoload` 默认 `false`，不自动注册钩子；设为 `true` 时由 `HookRegistrar` 在启动时注册，或手动调用 `app('addons')->hooks()->register()`。业务代码直接触发标准事件：`Event::trigger('OrderPaid', $order)`；模板中需要拼接字符串结果时可用 `app('addons')->trigger('OrderPaid', $order)`。分发器另外触发 `addons_begin`（参数为 `Request`）与 `addons_action_begin`（参数为 `[$instance, $action]`）。

清单缓存按 `addon.json` 的 `mtime` 自动失效，也可运行 `php think addons:clear` 主动清理；卸载插件调用 `app('addons')->uninstall('demo')` 清理配置与缓存。

## 控制器与响应

`think\addons\Controller` 克隆视图引擎并独立设置插件 `view_path`，不污染宿主视图配置；提供 `fetch()`、`display()`、`assign()`、`engine()` 与 `initialize()`。分发器通过容器 `invokeMethod()` 调用方法，仅允许控制器自身声明的 public 非下划线方法。

`Jump` trait 直接委托 `Initearth\ThinkResponse\Response`，提供 `success()`、`redirect()`、`error()`、`fail()`、`html()`，与宿主项目共用同一套五字段响应结构（`status`/`code`/`message`/`data`/`error`）。控制器中既可直接注入 `Initearth\ThinkResponse\Response`，也可使用 `$this->success(...)` 等方法；HTML 模板走 `html()`（留空使用 think-response 内置模板，可由 `config/think_response.php` 的 `template_path` 覆盖）。

## 目录结构

```text
src/
├─ AddonsManager.php                # 容器单例与统一门面
├─ config.php
├─ lang/zh-cn.php
└─ addons/
   ├─ Service.php                   # 服务发现薄入口
   ├─ Manifest.php / ManifestRepository.php / ManifestValidator.php
   ├─ ConfigRepository.php
   ├─ HookRegistrar.php
   ├─ RouteRegistry.php / Route.php
   ├─ Controller.php / Plugin.php
   ├─ traits/Jump.php
   ├─ middleware/CanonicalUrl.php
   ├─ command/ConfigPublish.php / ClearCache.php
   └─ support/FileHelper.php / Str.php
```

## 文档

`docs/` 是基于 VitePress 的文档站点，按「指南 / 核心概念 / 架构 / 参考 / 开发」分层：

```text
docs/
├─ guide/          安装与配置、快速开始、文档索引
├─ concepts/       插件清单、配置仓储、钩子与事件、路由与地址生成、控制器与统一响应
├─ architecture/   架构概览、缓存与失效
├─ reference/      配置项参考、内置命令、API 速查
└─ development/    测试、文档站维护
```

```bash
npm install
npm run docs:dev       # 本地预览
npm run docs:build     # 生成静态站点到 docs/.vitepress/dist
npm run docs:preview   # 预览构建产物
```

GitHub Pages 部署时可通过 `VITEPRESS_BASE=/think-addons/ npm run docs:build` 设置站点基础路径。

## 示例

`examples/test` 与 `examples/demo` 可直接复制到项目 `addons/` 目录，详见 `examples/README.md`。

## 测试

```bash
composer test
```

## License

Apache-2.0
