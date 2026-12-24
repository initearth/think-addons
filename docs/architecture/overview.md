# 架构概览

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
    }

    public function boot(): void
    {
        $this->commands([ConfigPublish::class, ClearCache::class]);

        $manager = $this->app->get(AddonsManager::class);
        if (!$manager->isEnabled()) {
            return;
        }
        Lang::load([dirname(__DIR__) . '/lang/zh-cn.php']);
        $manager->boot();
    }
}
```

`register()` 只做容器单例绑定；`boot()` 始终注册内置命令，仅在 `enable => true` 时加载语言包并委托 `AddonsManager::boot()`。

## 启动顺序

1. `App::initialize()` 加载服务并调用 `Service::register()`，绑定 `AddonsManager` 单例
2. `BootService` 调用 `Service::boot()` → `AddonsManager::boot()`：
   - `enable => false` 时直接返回
   - `autoload => true` 时调用 `HookRegistrar::register()` 按清单注册事件监听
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
| `think\addons\ManifestValidator` | `addon.json` 逐字段结构校验 |
| `think\addons\ManifestRepository` | 扫描/校验/缓存 `addon.json` 并按 mtime 指纹自动失效 |
| `think\addons\ConfigRepository` | 配置 schema 合并、数据库读写、事务与缓存 |
| `think\addons\HookRegistrar` | 显式钩子到事件系统的映射 |
| `think\addons\RouteRegistry` | 原生与清单路由注册、URL 反向生成、冲突检测 |
| `think\addons\Route` | 插件请求分发器（静态方法 `execute`） |
| `think\addons\Controller` / `Plugin` | 控制器基类（注入 `Initearth\ThinkResponse\Response`）/ 插件生命周期基类 |
| `think\addons\traits\Jump` | 统一响应方法的薄委托层 |
| `think\addons\middleware\CanonicalUrl` | 301 规范化中间件 |
| `think\addons\support\FileHelper` / `Str` | 原子文件写入、路径安全、标识符与路由名工具 |

缓存键与失效策略见 [缓存与失效](caching.md)，配置项见 [配置项参考](../reference/config-options.md)，公共 API 见 [API 速查](../reference/api.md)。
