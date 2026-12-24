---
layout: home

hero:
  name: initearth/think-addons
  text: 清单驱动的 ThinkPHP 8 插件系统
  tagline: 单一清单 · 显式钩子 · 单一路由表 · 统一响应
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/quick-start
    - theme: alt
      text: 查看插件清单
      link: /concepts/manifest

features:
  - title: 单一插件清单
    details: 一个 addon.json 声明元数据、钩子、路由、容器绑定、命令、菜单与配置 schema，启动期不做反射扫描与递归目录统计。
  - title: 显式钩子与单一路由表
    details: 事件监听显式声明；路由定义同时驱动注册与 Route::buildUrl() 反向生成，不再维护双份伪静态配置。
  - title: 统一配置与响应
    details: 配置以 addon_config 表为唯一运行时存储；响应委托 initearth/think-response，与宿主项目共用五字段结构。
---
