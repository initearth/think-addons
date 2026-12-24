# 控制器与统一响应

## 控制器基类

`think\addons\Controller` 是插件控制器唯一基类（已合并旧版 `think\Addons`）：

- 构造时克隆 ThinkPHP 视图引擎并设置插件 `view_path`，不修改宿主共享视图实例
- 构造时通过容器解析 `Initearth\ThinkResponse\Response` 到 `$this->response`
- `initialize()`：子类可重写的初始化钩子
- `fetch(string $template = '', array $vars = []): string`
- `display(string $content = '', array $vars = []): string`
- `assign(string|array $name, mixed $value = null): static`
- `engine(string|array $engine): static`
- 属性：`$app`、`$request`、`$response`、`$name`、`$addonPath`、`$view`

```php
namespace addons\demo\controller;

use think\addons\Controller;

class Index extends Controller
{
    protected function initialize(): void
    {
        // 构造完成后执行
    }

    public function index(): string
    {
        return $this->fetch('index', ['title' => 'Demo']);
    }
}
```

## 统一响应

本包依赖 `initearth/think-response ^9.0`，所有响应统一使用其固定五字段结构：`status`、`code`、`message`、`data`、`error`。本包不再维护独立的响应格式或跳转模板。

`think\addons\traits\Jump` 是 `Initearth\ThinkResponse\Response` 的薄委托，签名与之一致：

| 方法 | 默认业务码 | 说明 |
|------|-----------|------|
| `success($data, $message, $code, $headers, $options)` | `200` | 成功响应 |
| `redirect($data, $message, $code, $headers, $options)` | `302` | 重定向意图响应 |
| `error($errors, $message, $code, $headers, $options)` | `400` | 客户端错误响应 |
| `fail($errors, $message, $code, $headers, $options)` | `500` | 服务端错误响应 |
| `html($template, $vars, $code, $headers, $options)` | `200` | 模板页面，不套用五字段结构 |

```php
public function index(): \Initearth\ThinkResponse\http\JsonResponse
{
    return $this->success(['id' => 1], '获取成功');
}

public function store(): \Initearth\ThinkResponse\http\JsonResponse
{
    return $this->error('参数缺失', '校验失败', 400);
}
```

也可直接注入响应服务，不经过控制器基类：

```php
use Initearth\ThinkResponse\Response;

final class DemoService
{
    public function __construct(private readonly Response $response)
    {
    }

    public function payload(): mixed
    {
        return $this->response->success(['ok' => true]);
    }
}
```

业务码策略、枚举消息、异常响应与 HTML 模板目录均由 `config/think_response.php` 配置，详见 `initearth/think-response` 文档。301 规范化属于 HTTP 层地址重定向，仍由 `CanonicalUrl` 中间件使用框架原生 `Response` 完成，不走统一业务响应结构。
