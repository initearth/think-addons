<?php

declare(strict_types=1);

return [
    // 允许加载插件路由的应用名（空字符串表示单应用模式）
    'allowed_apps'       => ['', 'index'],

    // 是否将原生 /addons/... 地址 301 规范化到清单路由
    'canonical_redirect' => true,
];
