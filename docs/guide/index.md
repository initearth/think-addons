# 使用指南

`initearth/think-addons` 是面向 ThinkPHP 8 的清单驱动插件系统：一个 `addon.json` 声明插件的全部扩展点，没有多文件约定、启动期反射扫描或全局函数。

## 阅读路径

| 顺序 | 文档 | 内容 |
|------|------|------|
| 1 | [安装与配置](installation.md) | 环境要求、Composer 安装、服务发现、`enable` 与 `autoload` 开关 |
| 2 | [快速开始](quick-start.md) | 创建最小插件、访问地址、清单变更后失效缓存 |
| 3 | [插件清单](../concepts/manifest.md) | `addon.json` 字段、校验规则与加载机制 |
| 4 | [配置仓储](../concepts/config.md) | 配置表结构、默认值合并与读写 API |
| 5 | [钩子与事件](../concepts/hooks.md) | 显式监听声明、事件触发与分发器事件 |
| 6 | [路由与地址生成](../concepts/routing.md) | 原生路由、清单路由、反向生成与 301 规范化 |
| 7 | [控制器与统一响应](../concepts/controller.md) | 控制器基类、视图与 `initearth/think-response` |

需要了解内部实现时，继续阅读 [架构概览](../architecture/overview.md) 与 [缓存与失效](../architecture/caching.md)；配置项、命令与 API 速查见 [参考](../reference/config-options.md)。

## 站点结构

```text
docs/
├─ index.md                 首页
├─ guide/                   使用指南：安装、快速开始、文档索引
├─ concepts/                核心概念：清单、配置、钩子、路由、控制器
├─ architecture/            架构：服务发现、启动流程、缓存与失效
├─ reference/               参考：配置项、内置命令、API 速查
├─ development/             开发：测试、文档站维护
└─ .vitepress/              站点配置与主题
```

仓库根目录的 `README.md` 提供概览；`examples/` 提供可直接复制的 `test` 与 `demo` 两个示例插件。
