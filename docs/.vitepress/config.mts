import { defineConfig } from 'vitepress'

export default defineConfig({
  title: 'initearth/think-addons',
  description: '面向 ThinkPHP 8 的清单驱动插件系统',
  lang: 'zh-CN',
  base: process.env.VITEPRESS_BASE || '/',
  cleanUrls: true,
  lastUpdated: true,

  themeConfig: {
    nav: [
      { text: '首页', link: '/' },
      { text: '快速开始', link: '/getting-started' },
      { text: '插件清单', link: '/manifest' },
      { text: '架构', link: '/architecture' },
    ],

    sidebar: [
      {
        text: '开始',
        items: [
          { text: '文档索引', link: '/README' },
          { text: '快速开始', link: '/getting-started' },
          { text: '架构与启动流程', link: '/architecture' },
        ],
      },
      {
        text: '核心概念',
        items: [
          { text: '插件清单 addon.json', link: '/manifest' },
          { text: '配置仓储', link: '/config' },
          { text: '钩子与事件', link: '/hooks' },
          { text: '路由与地址生成', link: '/routing' },
          { text: '控制器与统一响应', link: '/controller' },
        ],
      },
      {
        text: '开发',
        items: [
          { text: '测试', link: '/testing' },
        ],
      },
    ],

    search: {
      provider: 'local',
    },

    socialLinks: [
      { icon: 'github', link: 'https://github.com/initearth/think-addons' },
    ],

    outline: {
      label: '本页目录',
      level: 'deep',
    },

    docFooter: {
      prev: '上一篇',
      next: '下一篇',
    },

    lastUpdated: {
      text: '最后更新于',
    },

    footer: {
      message: 'Released under the Apache-2.0 License.',
      copyright: 'Copyright © initearth',
    },
  },
})
