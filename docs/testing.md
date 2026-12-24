# 测试

测试套件位于 `tests/`，无外部依赖，自带 ThinkPHP 8 容器/门面/路由/缓存/数据库的接口替身，可直接运行：

```bash
composer test
# 或
php tests/run.php
```

## 覆盖范围

`tests/run.php` 共 55 项断言，覆盖：

- `Str`：插件名与标识符白名单、studly、路由名确定性
- `FileHelper`：原子写与覆盖、目录创建、路径穿越拦截、删除
- `ManifestRepository`：合法清单发现、非法 JSON/名称跳过、错误收集、启用过滤、缓存与失效
- `ConfigRepository`：schema 默认值、数据库覆盖、缓存命中、批量事务 upsert、未知字段拒绝
- `HookRegistrar`：显式 `Class@method` 映射、禁用插件跳过
- `RouteRegistry`：原生路由与中间件注册、命名路由反向生成、占位符优先级、可选占位符、查询串、域名 URL
- `Service` / `AddonsManager`：`register()` 单例绑定一致性、语言包路径、`boot()` 注册钩子与命令
- `Route::execute()`：方法白名单、非法插件名、非允许应用拦截
- `Jump` 委托：`success`/`redirect`/`error`/`fail`/`html` 均转发到 `Initearth\ThinkResponse\Response`

## 真实框架验证

在已安装 `topthink/framework` ^8.1 的项目中，可通过以下方式验证服务发现与启动：

```php
$app = new think\App($rootPath);
$app->register(think\addons\Service::class);
$app->boot();
$app->event->trigger(think\event\RouteLoaded::class);

$manager = $app->get('addons');
$manager->manifests()->all();          // 清单发现
$manager->url('demo/index/index');     // 命名路由反向生成
```

`$app->get('addons')` 与 `$app->get(think\AddonsManager::class)` 必须为同一实例。
