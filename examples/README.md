# 示例插件

`examples/test` 与 `examples/demo` 可直接复制到项目根 `addons/` 目录使用。

```bash
cp -r examples/test addons/test
cp -r examples/demo addons/demo
cp examples/config/addons.php config/addons.php
```

每个插件只需一个 `addon.json` 声明元数据、钩子、路由、服务、命令、菜单与配置 schema；目录名、`addon.json` 的 `name` 与命名空间 `addons\{name}` 必须一致。

## test

- `addon.json` 声明 `testhook` 钩子与两条清单路由
- `Plugin.php` 实现 `install()` / `uninstall()`，并提供 `testhook` 方法
- `controller/Index.php` 通过 `AddonsManager::config()` 读取 `welcome` 配置
- `view/info.html` 通过 `app('addons')->url(...)` 生成链接

访问：`/addons/test/index/index`、`/test`、`/test/link?id=1`；事件触发：`Event::trigger('testhook')`。

## demo

- `addon.json` 集中声明 `services`、`commands`、`menu`、`config` 与 `/demo/link/<id?>` 路由
- `support/DemoHello` 替代全局函数
- `command/Hello.php` 注册为 `demo:hello` 命令

访问：`/demo`、`/demo/link/1?x=2`；命令：`php think demo:hello`。

## 配置

`examples/config/addons.php` 是项目级配置示例，放在项目 `config/` 目录，不放进插件目录；其中开启了 `autoload => true`，以便示例插件的 `addon.json` 钩子自动注册（包内默认 `false`）。响应结构与业务码配置见 `initearth/think-response` 的 `config/think_response.php`。
