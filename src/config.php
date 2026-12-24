<?php

declare(strict_types=1);

return [
    // 插件系统总开关；false 时不注册钩子、服务、命令与路由，插件访问返回 404
    'enable'             => true,

    // 是否自动读取并注册 addon.json 中声明的插件钩子；false 时需宿主手动注册
    'autoload'           => false,

    // 允许加载插件路由的应用名（空字符串表示单应用模式）
    'allowed_apps'       => ['', 'index'],

    // 是否将原生 /addons/... 地址 301 规范化到清单路由
    'canonical_redirect' => true,

    // 应用到全部插件路由的公共中间件类名
    'middleware'         => [],
];
