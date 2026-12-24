# 插件清单 `addon.json`

每个插件目录只需一个 `addon.json`，集中声明元数据与全部扩展点，取代分散的 `info.json`、`config.php`、`route.php`、`service.json`、`command.php`、`fun.php`、`menu.php`。

## 示例

```json
{
    "name": "demo",
    "title": "进阶示例插件",
    "description": "展示清单的全部能力",
    "version": "1.0.0",
    "status": true,
    "hooks": {
        "demo_content": ["addons\\demo\\Plugin@demoContent"]
    },
    "routes": {
        "/demo": "demo/index/index",
        "/demo/link/<id?>": "demo/index/link"
    },
    "services": {
        "addons\\demo\\contract\\GreeterContract": "addons\\demo\\service\\Greeter"
    },
    "commands": [
        "addons\\demo\\command\\Hello"
    ],
    "menu": [
        { "name": "demo", "title": "示例插件", "url": "demo/index/index" }
    ],
    "config": {
        "welcome": {
            "title": "欢迎语",
            "type": "string",
            "default": "Hello Demo",
            "rule": "required"
        }
    }
}
```

## 字段说明

| 字段 | 类型 | 说明 |
|------|------|------|
| `name` | string | 必填，须与目录名一致；仅允许小写字母、数字、下划线且以字母开头，最长 50 字符 |
| `title` | string | 展示名称，默认取 `name` |
| `description` | string | 描述，默认空字符串 |
| `version` | string | 版本号，默认 `0.0.0` |
| `status` | bool | 是否启用；`false` 时不注册路由、钩子、服务与命令，默认 `true` |
| `hooks` | object | `事件名 => ["完整类名@方法", ...]` 或类名数组，见 [hooks.md](hooks.md) |
| `routes` | object | `ThinkPHP 路由规则 => 插件/控制器/操作`，见 [routing.md](routing.md) |
| `services` | object | 容器绑定 `abstract => class`，由 `AddonsManager::boot()` 合并后调用 `$app->bind()` |
| `commands` | array | 控制台命令类名列表，通过 `Console::starting()` 注册 |
| `menu` | array | 菜单数据，由宿主应用消费 |
| `config` | object | 配置 schema，字段的 `default` 提供默认值，见 [config.md](config.md) |

## 加载与校验

`ManifestRepository` 读取 `addons/*/addon.json`：

- 仅扫描一层目录，忽略非法目录名与缺少 `addon.json` 的目录；不做递归目录大小统计
- JSON 解码使用 `JSON_THROW_ON_ERROR`，再由 `ManifestValidator` 逐字段校验结构（`status` 布尔、`hooks` 监听格式、`routes` 目标三段且控制器/操作合法、`services`/`commands`/`config` 类型等）
- 解析或校验失败时跳过该插件，并将具体错误写入 `errors()`，不影响其他插件
- 解析结果转换为只读 `think\addons\Manifest` 对象，缓存于 `addons.manifests`
- 缓存键 `addons.manifests.hash` 记录 `addons/` 目录及每个 `addon.json` 的 `mtime` 指纹；部署新版清单时自动失效，无需手动清缓存。也可执行 `php think addons:clear` 主动清理

```php
$manifests = app('addons')->manifests();
$manifests->all();                 // array<string, Manifest>
$manifests->find('demo');          // ?Manifest
$manifests->enabled();             // 仅 status === true
$manifests->errors();              // list<string> 解析错误
$manifests->clearCache();          // 失效 addons.manifests 缓存
$manifests->getAddonsPath();       // 项目根 addons/ 路径
```

## 命名空间约定

插件代码位于 `addons/{name}/`，命名空间为 `addons\{name}`，控制器位于 `addons\{name}\controller`，插件入口类为 `addons\{name}\Plugin`（继承 `think\addons\Plugin`）。本包不注册自定义 autoloader，交给 Composer PSR-4 或宿主自动加载处理。
