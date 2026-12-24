# API 速查

所有入口均通过容器单例 `app('addons')`（即 `think\AddonsManager`）获取。

## `AddonsManager`

| 方法 | 返回 | 说明 |
|------|------|------|
| `manifests()` | `ManifestRepository` | 清单仓储 |
| `config()` | `ConfigRepository` | 配置仓储 |
| `routes()` | `RouteRegistry` | 路由注册与地址生成 |
| `hooks()` | `HookRegistrar` | 钩子注册器 |
| `getAddonsPath()` | `string` | 项目根 `addons/` 路径 |
| `isEnabled()` | `bool` | `addons.enable` 总开关状态 |
| `isAutoload()` | `bool` | `addons.autoload` 钩子自动注册状态 |
| `isAllowedApp()` | `bool` | 当前应用是否在 `allowed_apps` 中 |
| `getAddon(string $name)` | `?Plugin` | 解析启用插件的生命周期类实例；关闭或不存在返回 `null` |
| `url(string $target, array $params = [], bool $domain = false)` | `string` | `插件/控制器/操作` 转地址，优先清单路由，未命中回退原生地址 |
| `trigger(string $event, mixed $params = null)` | `string` | 触发事件并拼接标量/`Stringable` 返回值 |
| `clearCache()` | `void` | 清理全部配置缓存与清单缓存 |
| `uninstall(string $name)` | `bool` | 执行插件 `uninstall()`，成功后清理配置与清单缓存 |
| `boot()` | `void` | 启动逻辑，由 `Service::boot()` 委托 |

## `ManifestRepository`

| 方法 | 返回 | 说明 |
|------|------|------|
| `all()` | `array<string, Manifest>` | 全部通过校验的清单 |
| `find(string $name)` | `?Manifest` | 按插件名查找 |
| `enabled()` | `array<string, Manifest>` | 仅 `status === true` 的清单 |
| `errors()` | `list<string>` | 解析与校验错误 |
| `clearCache()` | `void` | 失效 `addons.manifests` |
| `getAddonsPath()` | `string` | 项目根 `addons/` 路径 |

## `ConfigRepository`

| 方法 | 返回 | 说明 |
|------|------|------|
| `all(string $addon)` | `array<string, mixed>` | 默认值 + 数据库覆盖 |
| `get(string $addon, string $field, mixed $default = null)` | `mixed` | 单个配置项 |
| `save(string $addon, array $values)` | `void` | 批量校验并事务 upsert，自动清缓存 |
| `set(string $addon, string $field, mixed $value)` | `void` | 保存单个字段 |
| `purge(string $addon)` | `void` | 删除插件全部配置行并清缓存 |
| `clearCache(string $addon)` | `void` | 仅失效该插件配置缓存 |

## `HookRegistrar` / `RouteRegistry`

| 方法 | 返回 | 说明 |
|------|------|------|
| `hooks()->register()` | `void` | 按启用插件清单注册显式事件监听 |
| `routes()->register()` | `void` | 注册原生与清单路由，检测冲突 |
| `routes()->conflicts()` | `list<string>` | 路由冲突告警列表 |
| `routes()->url($addon, $controller, $action, $params = [], $domain = false)` | `?string` | 清单路由反向生成，未命中返回 `null` |
| `routes()->nativeUrl($addon, $controller, $action, $params = [], $domain = false)` | `string` | 强制生成原生地址 |

## 基类与静态工具

- `think\addons\Plugin`：`__construct(App $app, Manifest $manifest)`、抽象方法 `install(): bool` / `uninstall(): bool`
- `think\addons\Controller`：属性 `$app`、`$request`、`$response`、`$name`、`$addonPath`、`$view`；方法 `initialize()`、`fetch()`、`display()`、`assign()`、`engine()`；`Jump` trait 提供 `success()`、`redirect()`、`error()`、`fail()`、`html()`
- `think\addons\ManifestValidator::validate(array $data, string $name): array`：返回 `list<string>` 错误
- `think\addons\Route::execute(): mixed`：原生路由分发入口
- `think\addons\support\Str`：`isValidAddonName()`、`isValidIdentifier()`、`isValidController()`、`studly()`、`routeName()`、`controllerClass()`
- `think\addons\support\FileHelper`：`mkDir()`、`readFile()`、`writeFile()`、`delFile()`、`delDir()`、`getFileExt()`、`safePath()`
