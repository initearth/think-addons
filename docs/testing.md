# 测试

测试套件位于 `tests/`，无外部依赖，自带 ThinkPHP 8 容器/门面/路由/缓存/数据库的接口替身，可直接运行：

```bash
composer test
# 或
php tests/run.php
```

## 覆盖范围

`tests/run.php` 共 80 项断言，覆盖：

- `Str`：插件名与标识符白名单、studly、路由名确定性
- `FileHelper`：原子写与覆盖、目录创建、路径穿越拦截、删除
- `ManifestRepository`：合法清单发现、非法 JSON/名称跳过、错误收集、启用过滤、缓存与失效
- `ConfigRepository`：schema 默认值、数据库覆盖、缓存命中、批量事务 upsert、未知字段拒绝
- `HookRegistrar`：显式 `Class@method` 映射、禁用插件跳过
- `RouteRegistry`：原生路由与中间件注册、命名路由反向生成、占位符优先级、可选占位符、查询串、域名 URL
- `Service` / `AddonsManager`：`register()` 单例绑定一致性、语言包路径、`boot()` 注册钩子与命令
- `Route::execute()`：方法白名单、非法插件名、非允许应用拦截
- `Jump` 委托：`success`/`redirect`/`error`/`fail`/`html` 均转发到 `Initearth\ThinkResponse\Response`
- `addons.enable` 总开关：关闭后不注册钩子/命令/路由，分发被拒绝，`url()` 与 `getAddon()` 返回空
- `addons.autoload` 钩子开关：默认 `false` 时手动注册生效，`true` 时启动时自动注册
- `ManifestValidator`：字段结构校验与错误收集
- 清单缓存 `mtime` 指纹自动失效、路由冲突检测与告警、公共中间件附加
- 多级控制器分发、`ConfigRepository::purge()`、`AddonsManager::uninstall()`、`trigger()` 结果聚合与 `addons:clear` 命令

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
