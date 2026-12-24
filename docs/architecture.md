# 架构与启动流程

## 服务发现

`composer.json` 的 `extra.think.services` 声明 `think\addons\Service`，由 ThinkPHP 的 `service:discover` 汇总到 `vendor/services.php`。入口类保持极薄：

```php
final class Service extends \think\Service
{
    public function register(): void
    {
        $manager = new AddonsManager($this->app);
        $this->app->instance(AddonsManager::class, $manager);
        $this->app->instance('addons', $manager);
        Lang::load([dirname(__DIR__) . '/lang/zh-cn.php']);
    }

    public function boot(): void
    {
        $this->app->get(AddonsManager::class)->boot();
    }
}
```

`register()` 只做容器绑定与语言包加载；启动逻辑全部在 `boot()` 中委托给 `AddonsManager`。

## 启动顺序

1. `App::initialize()` 加载服务并调用 `Service::register()`，绑定 `AddonsManager` 单例
2. `BootService` 调用 `Service::boot()` → `AddonsManager::boot()`：
   - `HookRegistrar::register()`：按清单注册事件监听
   - 合并 `services` 并调用 `$app->bind()`
   - 收集 `commands` 并通过 `Console::starting()` 注册命令
   - 监听 `RouteLoaded` 事件，回调中判断 `isAllowedApp()` 后调用 `RouteRegistry::register()`
3. `HttpRun` 之后触发 `RouteLoaded`，路由表按清单注册
4. 请求进入 `think\addons\Route::execute()`，完成校验、事件触发与控制器调用

## 类职责

| 类 | 职责 |
|----|------|
| `think\AddonsManager` | 容器单例与统一门面，协调各仓库、提供 `url()`、`getAddon()`、`isAllowedApp()` |
| `think\addons\Manifest` | 只读清单值对象 |
| `think\addons\ManifestRepository` | 扫描/校验/缓存 `addon.json` |
| `think\addons\ConfigRepository` | 配置 schema 合并、数据库读写、事务与缓存 |
| `think\addons\HookRegistrar` | 显式钩子到事件系统的映射 |
| `think\addons\RouteRegistry` | 原生与清单路由注册、URL 反向生成 |
| `think\addons\Route` | 插件请求分发器（静态方法 `execute`） |
| `think\addons\Controller` / `Plugin` | 控制器基类（注入 `Initearth\ThinkResponse\Response`）/ 插件生命周期基类 |
| `think\addons\traits\Jump` | 统一响应方法的薄委托层 |
| `think\addons\middleware\CanonicalUrl` | 301 规范化中间件 |
| `think\addons\support\FileHelper` / `Str` | 原子文件写入、路径安全、标识符与路由名工具 |

## 缓存键

| 键 | 内容 | 失效方式 |
|----|------|----------|
| `addons.manifests` | `array<string, Manifest>` | `manifests()->clearCache()` |
| `addons.config.{插件名}` | 合并后的配置数组 | `config()->clearCache($addon)` 或 `save()`/`set()` 自动失效 |

## 配置选项 `src/config.php`

```php
return [
    'allowed_apps'       => ['', 'index'],
    'canonical_redirect' => true,
];
```

项目可在 `config/addons.php` 覆盖；也可通过 `php think addons:config` 发布默认配置（`src/addons/command/ConfigPublish.php`）。响应结构与业务码配置属于 `initearth/think-response`，位于 `config/think_response.php`。
