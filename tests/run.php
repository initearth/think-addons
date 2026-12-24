<?php

declare(strict_types=1);

namespace {
    require __DIR__ . '/bootstrap.php';

    spl_autoload_register(static function (string $class): void {
        if (!str_starts_with($class, 'think\\')) {
            return;
        }
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, 6)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

namespace addons\demo\controller {
    class Index extends \think\addons\Controller
    {
        public function index(): string
        {
            return 'ok:' . $this->name;
        }

        protected function hidden(): string
        {
            return 'hidden';
        }

        public function respondSuccess(): \Initearth\ThinkResponse\http\JsonResponse
        {
            return $this->success(['a' => 1], 'ok', 200);
        }

        public function respondError(): \Initearth\ThinkResponse\http\JsonResponse
        {
            return $this->error('bad', 'err', 400);
        }

        public function respondFail(): \Initearth\ThinkResponse\http\JsonResponse
        {
            return $this->fail('boom', 'failed', 500);
        }

        public function respondRedirect(): \Initearth\ThinkResponse\http\JsonResponse
        {
            return $this->redirect(['url' => '/demo'], 'go', 302);
        }

        public function respondHtml(): \think\response\View
        {
            return $this->html('jump', ['title' => 'Hi']);
        }
    }
}

namespace {

    use think\AddonsManager;
    use think\App;
    use think\addons\ConfigRepository;
    use think\addons\HookRegistrar;
    use think\addons\ManifestRepository;
    use think\addons\Route;
    use think\addons\RouteRegistry;
    use think\addons\Service;
    use think\addons\support\FileHelper;
    use think\addons\support\Str;
    use think\exception\HttpException;
    use think\facade\Cache;
    use think\facade\Db;
    use think\facade\Event;
    use think\facade\Lang;
    use think\facade\RouteStubRegistry;

    $passed = 0;
    $failed = 0;

    function check(bool $condition, string $label): void
    {
        global $passed, $failed;
        if ($condition) {
            $passed++;
        } else {
            $failed++;
            echo "FAIL: {$label}\n";
        }
    }

    function same(mixed $expected, mixed $actual, string $label): void
    {
        check($expected === $actual, $label . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
    }

    function throws(callable $callback, string $class, string $label): void
    {
        try {
            $callback();
            check(false, $label . ' (no exception thrown)');
        } catch (\Throwable $e) {
            check($e instanceof $class, $label . ' (got ' . $e::class . ')');
        }
    }

    $root = sys_get_temp_dir() . '/think-addons-test-' . bin2hex(random_bytes(4));
    FileHelper::mkDir($root . '/addons/demo');
    FileHelper::mkDir($root . '/addons/test');
    FileHelper::mkDir($root . '/addons/Bad-Name');
    FileHelper::mkDir($root . '/addons/broken');

    file_put_contents($root . '/addons/demo/addon.json', json_encode([
        'name'     => 'demo',
        'title'    => 'Demo',
        'status'   => true,
        'hooks'    => ['demo_content' => ['addons\\demo\\Plugin@demoContent']],
        'routes'   => [
            '/demo'             => 'demo/index/index',
            '/demo/link'        => 'demo/index/link',
            '/demo/link/<id?>'  => 'demo/index/link',
        ],
        'services' => ['foo' => 'bar'],
        'commands' => ['demo:hello'],
        'config'   => [
            'welcome' => ['title' => 'Welcome', 'type' => 'string', 'default' => 'Hello Demo'],
            'options' => ['type' => 'array', 'default' => ['a' => 1]],
        ],
    ], JSON_THROW_ON_ERROR));

    file_put_contents($root . '/addons/test/addon.json', json_encode([
        'name'   => 'test',
        'status' => false,
        'config' => ['welcome' => ['default' => 'Hello Test']],
    ], JSON_THROW_ON_ERROR));

    file_put_contents($root . '/addons/broken/addon.json', '{ invalid json');
    file_put_contents($root . '/addons/Bad-Name/addon.json', '{"name":"Bad-Name"}');

    $app = new App($root);
    $GLOBALS['test_app'] = $app;

    // 1. Str
    same(true, Str::isValidAddonName('demo_1'), 'valid addon name');
    same(false, Str::isValidAddonName('Demo'), 'uppercase addon name rejected');
    same(false, Str::isValidAddonName('1demo'), 'leading digit rejected');
    same(false, Str::isValidAddonName('../etc'), 'traversal rejected');
    same('IndexController', Str::studly('index_controller'), 'studly');
    same(Str::routeName('demo', '/demo'), Str::routeName('demo', '/demo'), 'deterministic route name');

    // 2. FileHelper
    $atomic = $root . '/nested/file.txt';
    FileHelper::writeFile($atomic, 'first');
    same('first', FileHelper::readFile($atomic), 'atomic write/read');
    FileHelper::writeFile($atomic, 'second');
    same('second', FileHelper::readFile($atomic), 'atomic overwrite');
    same('txt', FileHelper::getFileExt($atomic), 'extension');
    same(realpath($root . '/nested/file.txt'), FileHelper::safePath($root, 'nested/file.txt'), 'safe path');
    throws(fn () => FileHelper::safePath($root, '../outside'), \RuntimeException::class, 'path traversal blocked');
    check(FileHelper::delFile($atomic), 'delete file');
    same('', FileHelper::readFile($atomic), 'deleted file reads empty');

    // 3. ManifestRepository
    $manifests = new ManifestRepository($app);
    same(['demo', 'test'], array_keys($manifests->all()), 'only valid manifests loaded');
    same(1, count($manifests->errors()), 'invalid manifests recorded');
    same(['demo'], array_keys($manifests->enabled()), 'disabled plugin excluded');
    same('Demo', $manifests->find('demo')->title, 'manifest title');
    same(null, $manifests->find('../demo'), 'invalid name lookup rejected');
    check(isset(Cache::$store['addons.manifests']), 'manifests cached');
    $manifests->clearCache();
    check(!isset(Cache::$store['addons.manifests']), 'manifests cache cleared');

    // 4. ConfigRepository
    $config = new ConfigRepository($manifests);
    same(['welcome' => 'Hello Demo', 'options' => ['a' => 1]], $config->all('demo'), 'schema defaults');
    same('fallback', $config->get('demo', 'missing', 'fallback'), 'default for missing field');
    Db::$rows[] = [
        'id' => 1, 'addon' => 'demo', 'field' => 'welcome',
        'value' => json_encode('Custom', JSON_THROW_ON_ERROR),
        'create_time' => 1, 'update_time' => 1,
    ];
    $config->clearCache('demo');
    same('Custom', $config->get('demo', 'welcome'), 'db overrides default');
    same(0, Db::$transactions, 'no transaction on read');
    $config->save('demo', ['welcome' => 'Saved', 'options' => ['a' => 2, 'b' => '中文']]);
    same(1, Db::$transactions, 'single transaction for batch save');
    same(['welcome' => 'Saved', 'options' => ['a' => 2, 'b' => '中文']], $config->all('demo'), 'batch save result');
    same(2, count(Db::$rows), 'upsert does not duplicate rows');
    throws(fn () => $config->save('demo', ['unknown' => 1]), \InvalidArgumentException::class, 'unknown field rejected');
    throws(fn () => $config->save('nope', ['welcome' => 'x']), \InvalidArgumentException::class, 'unknown addon rejected');

    // 5. HookRegistrar
    Event::clear();
    (new HookRegistrar($manifests))->register();
    same([['addons\\demo\\Plugin', 'demoContent']], Event::$listeners['demo_content'] ?? null, 'explicit hook registered');
    check(!isset(Event::$listeners['testhook']), 'disabled plugin hook skipped');

    // 6. RouteRegistry
    Cache::clear();
    $manifests = new ManifestRepository($app);
    $routes = new RouteRegistry($app, $manifests);
    $routes->register();
    check(isset($app->route->rules['addons/:addon/[:controller]/[:action]']), 'native route registered');
    check($app->route->rules['addons/:addon/[:controller]/[:action]']->middlewares !== [], 'canonical middleware attached');
    same('/demo/link/7?x=1', $routes->url('demo', 'index', 'link', ['id' => 7, 'x' => 1]), 'named route with param and query');
    same('/demo/link?x=1', $routes->url('demo', 'index', 'link', ['x' => 1]), 'optional placeholder omitted');
    same('/demo', $routes->url('demo', 'index', 'index'), 'static route');
    same('/addons/demo/index/link?id=1&x=2', $routes->nativeUrl('demo', 'index', 'link', ['id' => 1, 'x' => 2]), 'native url uses query string');
    same('https://example.com/demo', (string) $app->route->buildUrl('[' . Str::routeName('demo', '/demo') . ']', [])->domain(true), 'domain url');

    // 7. Service + AddonsManager singleton
    Cache::clear();
    Db::clear();
    RouteStubRegistry::$templates = [];
    $app = new App($root);
    $GLOBALS['test_app'] = $app;
    $app->config->data['addons'] = require dirname(__DIR__) . '/src/config.php';
    $service = new Service($app);
    $service->register();
    check($app->get(AddonsManager::class) === $app->get('addons'), 'singleton bound to both keys');
    check(count(Lang::$loaded) === 1 && str_ends_with(Lang::$loaded[0], 'src/lang/zh-cn.php'), 'lang loaded relative to package');
    $service->boot();
    check(Event::$listeners !== [], 'boot registers hooks');
    check(\think\Console::$listeners !== [], 'boot registers commands');
    check($app->config->get('addons.allowed_apps') === ['', 'index'], 'default allowed apps from config');

    // 8. Dispatcher whitelist
    $app->request->routeData = ['addon' => 'demo', 'controller' => 'index', 'action' => 'index'];
    same('ok:demo', Route::execute(), 'declared public action invoked');
    same('demo', $app->request->addon, 'request addon set');
    $app->request->routeData['action'] = 'hidden';
    throws(fn () => Route::execute(), HttpException::class, 'protected base method rejected');
    $app->request->routeData['action'] = 'install';
    throws(fn () => Route::execute(), HttpException::class, 'undeclared method rejected');
    $app->request->routeData['addon'] = '../demo';
    throws(fn () => Route::execute(), HttpException::class, 'invalid addon name rejected');
    $app->http->name = 'admin';
    $app->request->routeData = ['addon' => 'demo', 'controller' => 'index', 'action' => 'index'];
    throws(fn () => Route::execute(), HttpException::class, 'non-allowed app rejected');
    $app->http->name = '';

    // 9. Unified response delegation
    $unified = new \Initearth\ThinkResponse\Response();
    $app->instance(\Initearth\ThinkResponse\Response::class, $unified);
    $controller = $app->make(\addons\demo\controller\Index::class);
    same('success', $controller->respondSuccess()->intent, 'success delegates to think-response');
    same('error', $controller->respondError()->intent, 'error delegates to think-response');
    same('fail', $controller->respondFail()->intent, 'fail delegates to think-response');
    same('redirect', $controller->respondRedirect()->intent, 'redirect delegates to think-response');
    same('jump', $controller->respondHtml()->template, 'html delegates to think-response');
    same(5, count($unified->calls), 'all response intents recorded');

    FileHelper::delDir($root);

    echo "\n{$passed} passed, {$failed} failed\n";
    exit($failed === 0 ? 0 : 1);
}
