# 路由与地址生成

路由定义只有一份来源：`addon.json` 的 `routes`。同一份定义同时用于框架路由注册和 URL 反向生成，不再需要同步到 `config/addons.php` 或运行时回查一致性。

## 原生路由

```text
/addons/:addon/[:controller]/[:action]
```

由 `RouteRegistry` 注册，处理入口为 `think\addons\Route::execute()`，附加 `CanonicalUrl` 中间件。参数统一走标准查询串，例如 `/addons/demo/index/link?id=1&x=2`，由 `Request::param()` 读取。

## 清单路由

```json
"routes": {
    "/demo": "demo/index/index",
    "/demo/link": "demo/index/link",
    "/demo/link/<id?>": "demo/index/link"
}
```

- 键为 ThinkPHP 原生路由规则，支持 `<id>` 必填占位符与 `<id?>` 可选占位符
- 值为 `插件/控制器/操作` 三段，插件名须与清单 `name` 一致；控制器可用点号表示多级目录，如 `admin.index` 对应 `addons\{name}\controller\Admin\Index`
- 注册时以 `addons.{插件名}.{规则哈希}` 命名，并 `completeMatch(true)`、`append(['addon'=>..., 'controller'=>..., 'action'=>...])`
- 仅 `status: true` 的插件路由被注册
- 不同插件声明相同路径规则时，先注册者生效，冲突记录到 `Log::warning()` 并可通过 `app('addons')->routes()->conflicts()` 查询

## 生成地址

```php
app('addons')->url('demo/index/link', ['id' => 1]);          // 优先清单路由
app('addons')->url('demo/index/link', ['x' => 1], true);     // 带域名绝对地址
app('addons')->routes()->url('demo', 'index', 'link');       // ?string，未命中返回 null
app('addons')->routes()->nativeUrl('demo', 'index', 'link'); // 强制原生地址
```

`AddonsManager::url()` 先查清单路由，未命中时回退原生地址；`RouteRegistry::url()` 在有匹配规则时直接调用 `Route::buildUrl('[name]', $params)`：

- 同一目标有多条规则时，占位符多的规则优先
- 占位符参数填入路径，剩余参数由框架转为查询串
- 生成结果受框架 `url_html_suffix` 配置影响（默认 `.html`）

## 301 规范化

访问原生 `/addons/...` 地址时，若存在可用的清单路由，`CanonicalUrl` 中间件会对 GET/HEAD 请求返回 301 到规范地址；目标与当前路径相同则不跳转，避免循环。可在 `config/addons.php` 中关闭：

```php
return ['canonical_redirect' => false];
```

## 多应用隔离

`config/addons.php` 的 `enable` 是插件系统总开关（默认 `true`）；设为 `false` 时不注册任何插件路由，访问插件地址返回 404。

`allowed_apps` 决定哪些应用注册和执行插件路由，默认为 `['', 'index']`（单应用与 `index` 应用）。路由注册在 `RouteLoaded` 事件中执行（此时多应用名已确定），`Route::execute()` 在进入分发前再次校验 `enable` 与应用名。其他应用返回 404。

`config/addons.php` 的 `middleware` 数组可声明公共中间件类名，由 `RouteRegistry` 统一附加到原生路由与全部清单路由。

## 分发安全

`Route::execute()` 仅允许调用控制器类自身声明的 public、非下划线开头方法，通过容器 `invokeMethod()` 执行以支持依赖注入；插件名、控制器名、操作名均做格式白名单校验。
