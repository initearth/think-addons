# 文档站维护

`docs/` 是基于 [VitePress](https://vitepress.dev/) 的文档站点，源码与站点目录共用同一路径。

## 本地运行

```bash
npm install
npm run docs:dev       # 本地热更新预览
npm run docs:build     # 生成静态站点到 docs/.vitepress/dist
npm run docs:preview   # 预览构建产物
```

## 部署

静态站点发布在独立的 `gh-pages` 分支（GitHub Pages 来源为该分支根目录）。`.github/workflows/docs.yml` 在推送 `main` 时以 `VITEPRESS_BASE=/think-addons/` 构建，并将 `docs/.vitepress/dist` 连同 `.nojekyll` 强制推送到 `gh-pages`；`.github/workflows/ci.yml` 也会运行文档构建检查死链。

本地手动构建带 Pages 基础路径的产物：

```bash
VITEPRESS_BASE=/think-addons/ npm run docs:build
```

## 目录约定

| 目录 | 用途 |
|------|------|
| `guide/` | 面向使用者的任务型指南：安装、快速开始、文档索引 |
| `concepts/` | 核心概念与机制：清单、配置、钩子、路由、控制器 |
| `architecture/` | 内部实现：服务发现、启动流程、类职责、缓存与失效 |
| `reference/` | 速查型资料：配置项、内置命令、公共 API |
| `development/` | 贡献者资料：测试、文档站维护 |

## 写作约定

- 页面放在对应分层目录内，导航与侧边栏在 `docs/.vitepress/config.mts` 中维护，按分组设置 `base`
- 文档间链接使用相对 `.md` 路径（如 `../concepts/manifest.md`），由 VitePress 在构建时转换为目标地址，并纳入死链检查
- 新增分层时同步更新 `docs/guide/index.md` 的目录树与阅读路径
- 代码示例须与当前 `src/` 实现一致；构建产物 `docs/.vitepress/dist/` 与 `docs/.vitepress/cache/` 已由 `.gitignore` 忽略
