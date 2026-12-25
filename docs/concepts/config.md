# 配置仓储

插件配置只有一份权威运行时存储：`{前缀}addon_config` 表（`Db::name('addon_config')` 自动套用宿主数据库的 `prefix`）。`addon.json` 的 `config` 只声明字段结构与默认值，不回写插件目录文件。

## 数据表

```sql
CREATE TABLE IF NOT EXISTS `{前缀}addon_config` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `addon`       VARCHAR(64)     NOT NULL DEFAULT '' COMMENT '插件标识，对应 addon.json 的 name',
  `field`       VARCHAR(100)    NOT NULL DEFAULT '' COMMENT '配置项键，对应 addon.json::config 的键',
  `value`       MEDIUMTEXT      NOT NULL COMMENT 'JSON 序列化值，如 "Hello"、{"a":1}、true、null',
  `create_time` INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '创建时间，Unix 时间戳',
  `update_time` INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '更新时间，Unix 时间戳',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_addon_field` (`addon`, `field`),
  KEY `idx_addon` (`addon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='插件配置表';
```

| 字段 | 说明 |
|------|------|
| `addon` + `field` | 联合唯一键，定位一个插件的单个配置项；`save()` 按此判断更新或插入 |
| `value` | 经 `json_encode()` 写入（启用 `JSON_THROW_ON_ERROR` 与 `JSON_UNESCAPED_UNICODE`），读取时 `json_decode(..., true)` 还原原始类型 |
| `create_time` / `update_time` | 首次插入写入两者，后续更新只刷新 `update_time` |

示例数据：

```sql
INSERT INTO `{前缀}addon_config` (`addon`, `field`, `value`, `create_time`, `update_time`) VALUES
('demo', 'welcome', '"Hi Demo"', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('demo', 'options', '{"a":1,"enabled":true}', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
```

表不存在时数据库异常会直接抛出，不做静默降级，以便尽早发现部署问题。

## 读取合并规则

1. 从 `addon.json` 的 `config` 取每个字段的 `default`
2. 读取 `addon_config` 表中该插件的记录，JSON 反序列化
3. 只覆盖 schema 中已声明的字段；数据库残留的孤儿字段被忽略
4. 结果缓存到 `addons.config.{插件名}`

## API

```php
$config = app('addons')->config();       // think\addons\ConfigRepository

$config->all('demo');                    // array<string, mixed> 全部配置项
$config->get('demo', 'welcome');         // 单个配置项，不存在返回 null
$config->get('demo', 'missing', 'N/A');  // 指定默认值

$config->save('demo', [                  // 批量保存（单事务、批量 upsert）
    'welcome' => 'Hi',
    'options' => ['a' => 1],
]);
$config->set('demo', 'welcome', 'Hi');   // 保存单个字段
$config->purge('demo');                  // 删除该插件全部配置行并清缓存
$config->clearCache('demo');             // 仅失效该插件配置缓存
```

`save()` 会校验所有字段是否在 `addon.json` 的 `config` 中声明，未知字段或未知插件抛出 `InvalidArgumentException`。保存成功后自动清除 `addons.config.{插件名}` 缓存。卸载插件时应调用 `app('addons')->uninstall('demo')`，它会先执行插件类的 `uninstall()`，成功后再调用 `purge()` 与清单缓存失效。

## 配置 schema 字段

`config` 中每个键值可包含 `title`、`type`、`default`、`rule` 等元数据，供宿主后台生成表单；本包只消费 `default` 并使用其余字段做透传。
