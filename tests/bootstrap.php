<?php

declare(strict_types=1);

namespace think {
    if (!class_exists(Container::class, false)) {
        class Container
        {
            protected array $instances = [];
            protected array $bindings = [];

            public function instance(string $abstract, mixed $instance): static
            {
                $this->instances[$abstract] = $instance;
                return $this;
            }

            public function bind(string|array $abstract, mixed $concrete = null): static
            {
                if (is_array($abstract)) {
                    $this->bindings = array_merge($this->bindings, $abstract);
                } else {
                    $this->bindings[$abstract] = $concrete ?? $abstract;
                }
                return $this;
            }

            public function make(string $abstract, array $vars = []): mixed
            {
                if (isset($this->instances[$abstract])) {
                    return $this->instances[$abstract];
                }
                $class = $this->bindings[$abstract] ?? $abstract;
                if (is_string($class) && class_exists($class)) {
                    return $this->instances[$abstract] = $vars === [] ? new $class($this) : new $class(...$vars);
                }
                return null;
            }

            public function get(string $abstract): mixed
            {
                return $this->make($abstract);
            }

            public function invokeMethod(array $call): mixed
            {
                return $call[0]->{$call[1]}();
            }
        }
    }

    if (!class_exists(App::class, false)) {
        class App extends Container
        {
            public Request $request;
            public Config $config;
            public Http $http;
            public Route $route;

            public function __construct(public string $rootPath = '')
            {
                $this->request = new Request();
                $this->config  = new Config();
                $this->http    = new Http();
                $this->route   = new Route();
                $this->instance('app', $this);
                $this->instance(App::class, $this);
            }

            public function getRootPath(): string
            {
                return $this->rootPath;
            }
        }
    }

    if (!class_exists(Config::class, false)) {
        class Config
        {
            public array $data = [];

            public function get(string $key, mixed $default = null): mixed
            {
                if (array_key_exists($key, $this->data)) {
                    return $this->data[$key];
                }
                $value = $this->data;
                foreach (explode('.', $key) as $segment) {
                    if (!is_array($value) || !array_key_exists($segment, $value)) {
                        return $default;
                    }
                    $value = $value[$segment];
                }
                return $value;
            }

            public function set(string $key, mixed $value): void
            {
                $this->data[$key] = $value;
            }
        }
    }

    if (!class_exists(Http::class, false)) {
        class Http
        {
            public string $name = '';

            public function getName(): string
            {
                return $this->name;
            }
        }
    }

    if (!class_exists(Request::class, false)) {
        class Request
        {
            public array $routeData = [];
            public array $getData = [];
            public array $headers = [];
            public string $pathinfo = '';
            public mixed $addon = null;
            public string $controller = '';
            public string $action = '';

            public function route(?string $key = null): mixed
            {
                return $key === null ? $this->routeData : ($this->routeData[$key] ?? null);
            }

            public function get(?string $key = null): mixed
            {
                return $key === null ? $this->getData : ($this->getData[$key] ?? null);
            }

            public function pathinfo(): string
            {
                return $this->pathinfo;
            }

            public function isGet(): bool
            {
                return true;
            }

            public function isHead(): bool
            {
                return false;
            }

            public function isAjax(): bool
            {
                return false;
            }

            public function isJson(): bool
            {
                return false;
            }

            public function header(string $key, mixed $default = null): mixed
            {
                return $this->headers[strtolower($key)] ?? $default;
            }

            public function host(bool $strict = false): string
            {
                return 'example.com';
            }

            public function setController(string $controller): static
            {
                $this->controller = $controller;
                return $this;
            }

            public function setAction(string $action): static
            {
                $this->action = $action;
                return $this;
            }
        }
    }

    if (!class_exists(Route::class, false)) {
        class Route
        {
            public array $rules = [];
            public array $names = [];

            public function rule(string $rule, mixed $handler): route\RuleStub
            {
                $item = new route\RuleStub($this, $rule);
                $this->rules[$rule] = $item;
                return $item;
            }

            public function name(string $name): void
            {
                $this->names[$name] = true;
            }

            public function getName(?string $name = null): array
            {
                return $name !== null ? (isset($this->names[$name]) ? [$name] : []) : array_keys($this->names);
            }

            public function buildUrl(string $url, array $vars = []): route\UrlStub
            {
                return new route\UrlStub($url, $vars, $this);
            }
        }
    }

    if (!class_exists(Service::class, false)) {
        abstract class Service
        {
            public function __construct(protected App $app)
            {
            }

            protected function commands(mixed $commands): void
            {
                $commands = is_array($commands) ? $commands : func_get_args();
                Console::starting(static function (Console $console) use ($commands): void {
                    $console->addCommands($commands);
                });
            }
        }
    }

    if (!class_exists(Response::class, false)) {
        class Response
        {
            public int $statusCode = 200;
            public array $data = [];

            public function __construct(public mixed $content = null, public string $type = 'html')
            {
            }

            public static function create(mixed $content, string $type = 'html'): static
            {
                return new static($content, $type);
            }

            public function code(int $code): static
            {
                $this->statusCode = $code;
                return $this;
            }

            public function assign(array $data): static
            {
                $this->data = $data;
                return $this;
            }

            public function header(array $header): static
            {
                return $this;
            }

            public function with(array $with): static
            {
                return $this;
            }
        }
    }

    if (!class_exists(Console::class, false)) {
    class Console
    {
        public static array $listeners = [];
        public static array $commands = [];

        public static function starting(\Closure $callback): void
        {
            self::$listeners[] = $callback;
        }

        public function addCommands(array $commands): void
        {
            self::$commands = array_merge(self::$commands, $commands);
        }
    }
    }
}

namespace think\route {
    use think\Route;

    class RuleStub
    {
        public array $appends = [];
        public array $middlewares = [];

        public function __construct(private Route $route, private string $template)
        {
        }

        public function name(string $name): static
        {
            $this->route->name($name);
            \think\facade\RouteStubRegistry::$templates[$name] = $this->template;
            return $this;
        }

        public function completeMatch(bool $value = true): static
        {
            return $this;
        }

        public function append(array $params): static
        {
            $this->appends = $params;
            return $this;
        }

        public function middleware(mixed $middleware): static
        {
            $this->middlewares[] = $middleware;
            return $this;
        }
    }

    class UrlStub
    {
        public bool $withDomain = false;

        public function __construct(private string $url, private array $vars, private Route $route)
        {
        }

        public function domain(bool $value): static
        {
            $this->withDomain = $value;
            return $this;
        }

        public function build(): string
        {
            if (str_starts_with($this->url, '[') && str_ends_with($this->url, ']')) {
                $name = substr($this->url, 1, -1);
                $template = \think\facade\RouteStubRegistry::template($name);
                if ($template === null) {
                    return '';
                }
            } else {
                $template = ltrim($this->url, '/');
            }

            $vars = $this->vars;
            preg_match_all('/<(\w+)\??>/', $template, $matches);
            foreach ($matches[1] as $index => $key) {
                $token = $matches[0][$index];
                if (array_key_exists($key, $vars)) {
                    $template = str_replace($token, (string) $vars[$key], $template);
                    unset($vars[$key]);
                } elseif (str_ends_with($token, '?>')) {
                    $template = preg_replace('#/?' . preg_quote($token, '#') . '#', '', $template);
                } else {
                    return '';
                }
            }
            $template = '/' . trim($template, '/');
            if ($vars !== []) {
                $template .= '?' . http_build_query($vars);
            }
            return $this->withDomain ? 'https://example.com' . $template : $template;
        }

        public function __toString(): string
        {
            return $this->build();
        }
    }
}

namespace think\facade {
    class RouteStubRegistry
    {
        public static array $templates = [];

        public static function template(string $name): ?string
        {
            return self::$templates[$name] ?? null;
        }
    }

    class Cache
    {
        public static array $store = [];

        public static function get(string $key, mixed $default = null): mixed
        {
            return self::$store[$key] ?? $default;
        }

        public static function set(string $key, mixed $value): void
        {
            self::$store[$key] = $value;
        }

        public static function delete(string $key): void
        {
            unset(self::$store[$key]);
        }

        public static function clear(): void
        {
            self::$store = [];
        }
    }

    class QueryStub
    {
        public array $wheres = [];

        public function __construct(private string $table)
        {
        }

        public function where(string $field, mixed $value): static
        {
            $this->wheres[$field] = $value;
            return $this;
        }

        public function column(string $column, ?string $index = null): array
        {
            $result = [];
            foreach (Db::$rows as $row) {
                if (!$this->matches($row)) {
                    continue;
                }
                if ($index !== null) {
                    $result[$row[$index]] = $row[$column];
                } else {
                    $result[] = $row[$column];
                }
            }
            return $result;
        }

        public function update(array $data): int
        {
            foreach (Db::$rows as &$row) {
                if ($this->matches($row)) {
                    $row = array_merge($row, $data);
                    return 1;
                }
            }
            return 0;
        }

        public function insert(array $data): int
        {
            $data['id'] = count(Db::$rows) + 1;
            Db::$rows[] = $data;
            return 1;
        }

        public function delete(): int
        {
            $before = count(Db::$rows);
            Db::$rows = array_values(array_filter(Db::$rows, fn (array $row): bool => !$this->matches($row)));
            return $before - count(Db::$rows);
        }

        private function matches(array $row): bool
        {
            foreach ($this->wheres as $field => $value) {
                if (($row[$field] ?? null) !== $value) {
                    return false;
                }
            }
            return true;
        }
    }

    class Db
    {
        public static array $rows = [];
        public static int $transactions = 0;

        public static function name(string $table): QueryStub
        {
            return new QueryStub($table);
        }

        public static function transaction(callable $callback): mixed
        {
            self::$transactions++;
            return $callback();
        }

        public static function clear(): void
        {
            self::$rows = [];
            self::$transactions = 0;
        }
    }

    class Event
    {
        public static array $listeners = [];
        public static array $triggered = [];

        public static function listenEvents(array $events): void
        {
            foreach ($events as $event => $listeners) {
                self::$listeners[$event] = array_merge(self::$listeners[$event] ?? [], $listeners);
            }
        }

        public static function listen(string $event, mixed $listener): void
        {
            self::$listeners[$event][] = $listener;
        }

        public static function trigger(string $event, mixed $params = null): array
        {
            self::$triggered[] = $event;
            $results = [];
            foreach (self::$listeners[$event] ?? [] as $listener) {
                if (is_callable($listener)) {
                    $results[] = $listener($params);
                }
            }
            return $results;
        }

        public static function clear(): void
        {
            self::$listeners = [];
            self::$triggered = [];
        }
    }

    class Log
    {
        public static array $warnings = [];

        public static function warning(string $message): void
        {
            self::$warnings[] = $message;
        }
    }

    class Lang
    {
        public static array $loaded = [];

        public static function load(array $files): void
        {
            self::$loaded = array_merge(self::$loaded, $files);
        }
    }

    class View
    {
        public static function engine(?string $type = null): object
        {
            return new class {
                public array $config = [];
                public function config(array $config): void { $this->config = $config; }
                public function engine(mixed $engine): void {}
            };
        }
    }
}

namespace think\event {
    class RouteLoaded {}
}

namespace think\exception {
    class HttpException extends \RuntimeException
    {
        public function __construct(public int $statusCode, string $message = '')
        {
            parent::__construct($message);
        }
    }

    class HttpResponseException extends \RuntimeException
    {
        public function __construct(public mixed $response)
        {
            parent::__construct('http response');
        }
    }
}

namespace think\console {
    class Command
    {
        public function setName(string $name): static { return $this; }
        public function setDescription(string $description): static { return $this; }
    }
    class Input {}
    class Output
    {
        public array $lines = [];
        public function writeln(string $line): void { $this->lines[] = $line; }
    }
}

namespace {
    if (!function_exists('app')) {
        function app(?string $abstract = null): mixed
        {
            return $abstract === null ? $GLOBALS['test_app'] : $GLOBALS['test_app']->get($abstract);
        }
    }
    if (!function_exists('lang')) {
        function lang(string $key, array $vars = []): string
        {
            return strtr($key, ['%s' => $vars[0] ?? '']);
        }
    }
    if (!function_exists('config_path')) {
        function config_path(): string
        {
            return $GLOBALS['test_app']->getRootPath() . 'config' . DIRECTORY_SEPARATOR;
        }
    }
}

namespace think\response {
    class View
    {
        public function __construct(public string $template = '', public array $vars = [])
        {
        }
    }
}

namespace Initearth\ThinkResponse\http {
    class JsonResponse
    {
        public function __construct(
            public string $intent,
            public mixed $payload = null,
            public string $message = '',
            public int $code = 200
        ) {
        }
    }
}

namespace Initearth\ThinkResponse {
    use Initearth\ThinkResponse\http\JsonResponse;
    use think\response\View;

    final class Response
    {
        public array $calls = [];

        public function success(mixed $data = null, string $message = '', int $code = 200, array $headers = [], array $options = []): JsonResponse
        {
            return $this->record('success', $data, $message, $code);
        }

        public function redirect(mixed $data = null, string $message = '', int $code = 302, array $headers = [], array $options = []): JsonResponse
        {
            return $this->record('redirect', $data, $message, $code);
        }

        public function error(mixed $errors = null, string $message = '', int $code = 400, array $headers = [], array $options = []): JsonResponse
        {
            return $this->record('error', $errors, $message, $code);
        }

        public function fail(mixed $errors = null, string $message = '', int $code = 500, array $headers = [], array $options = []): JsonResponse
        {
            return $this->record('fail', $errors, $message, $code);
        }

        public function html(string $template = '', array $vars = [], int $code = 200, array $headers = [], array $options = []): View
        {
            $this->calls[] = ['html', $template, $vars, $code];
            return new View($template, $vars);
        }

        private function record(string $intent, mixed $payload, string $message, int $code): JsonResponse
        {
            $this->calls[] = [$intent, $payload, $message, $code];
            return new JsonResponse($intent, $payload, $message, $code);
        }
    }
}
