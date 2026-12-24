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
      { text: '指南', link: '/guide/', activeMatch: '^/guide/' },
      { text: '核心概念', link: '/concepts/manifest', activeMatch: '^/concepts/' },
      { text: '架构', link: '/architecture/overview', activeMatch: '^/architecture/' },
      { text: '参考', link: '/reference/config-options', activeMatch: '^/reference/' },
      { text: '开发', link: '/development/testing', activeMatch: '^/development/' },
    ],

    sidebar: [
      {
        text: '使用指南',
        items: [
          { text: '文档索引', link: '/guide/' },
          { text: '安装与配置', link: '/guide/installation' },
          { text: '快速开始', link: '/guide/quick-start' },
        ],
      },
      {
        text: '核心概念',
        base: '/concepts/',
        items: [
          { text: '插件清单 addon.json', link: 'manifest' },
          { text: '配置仓储', link: 'config' },
          { text: '钩子与事件', link: 'hooks' },
          { text: '路由与地址生成', link: 'routing' },
          { text: '控制器与统一响应', link: 'controller' },
        ],
      },
      {
        text: '架构',
        base: '/architecture/',
        items: [
          { text: '架构概览', link: 'overview' },
          { text: '缓存与失效', link: 'caching' },
        ],
      },
      {
        text: '参考',
        base: '/reference/',
        items: [
          { text: '配置项参考', link: 'config-options' },
          { text: '内置命令', link: 'commands' },
          { text: 'API 速查', link: 'api' },
        ],
      },
      {
        text: '开发',
        base: '/development/',
        items: [
          { text: '测试', link: 'testing' },
          { text: '文档站维护', link: 'docs-site' },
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
