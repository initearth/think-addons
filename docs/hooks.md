# 钩子与事件

钩子全部显式声明在 `addon.json` 中，由 `HookRegistrar` 直接注册到 ThinkPHP 事件系统；启动期不反射扫描 `Plugin.php`、不加载插件类。

默认不自动注册（`addons.autoload => false`），宿主需二选一启用：

```php
// 方式一：config/addons.php 中开启自动读取
return ['autoload' => true];
```

```php
// 方式二：保持 autoload=false，在宿主启动流程中按需手动注册
app('addons')->hooks()->register();
```

`enable => false` 时两种方式都不生效。

## 声明监听

```json
"hooks": {
    "OrderPaid": [
        "addons\\demo\\Plugin@onOrderPaid"
    ],
    "addons_begin": [
        "addons\\demo\\Plugin@onBegin"
    ]
}
```

支持两种写法：

- `"完整类名@方法"`：解析为 `[$class, $method]` 数组监听器
- `"完整类名"`：作为类监听器交给 ThinkPHP 事件系统

只有 `status: true` 的插件钩子会被注册；是否自动注册取决于 `addons.autoload` 配置。

## 触发事件

业务代码使用 ThinkPHP 原生事件 API，无需调用全局 `hook()` 函数：

```php
use think\facade\Event;

Event::trigger('OrderPaid', $order);
```

多个插件监听同一事件时都会按注册顺序执行，返回值由 `Event::trigger()` 返回数组。若需要在模板中直接拼接字符串结果，可使用 `app('addons')->trigger('OrderPaid', $order)`，它只拼接标量或 `Stringable` 返回值。

## 分发器内置事件

| 事件 | 参数 | 触发时机 |
|------|------|----------|
| `addons_begin` | `Request` | 应用上下文与插件/控制器/操作参数校验通过后 |
| `addons_action_begin` | `[$instance, $action]` | 控制器实例创建、方法白名单校验通过后，调用方法前 |

## 插件类

`Plugin` 基类只提供构造注入（`App $app`、`Manifest $manifest`）与两个抽象方法 `install(): bool`、`uninstall(): bool`，不持有视图引擎或配置缓存。钩子方法可写在 `Plugin` 中，也可指向插件命名空间下的任意类。
