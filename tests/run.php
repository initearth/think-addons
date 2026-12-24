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

namespace addons\demo {
    class Plugin extends \think\addons\Plugin
    {
        public function install(): bool
        {
            return true;
        }

        public function uninstall(): bool
        {
            return true;
        }
    }
}

namespace addons\demo\controller\Admin {
    class Index extends \think\addons\Controller
    {
        public function index(): string
        {
            return 'admin:index';
        }
    }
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
    Event::clear();
    RouteStubRegistry::$templates = [];
    $app = new App($root);
    $GLOBALS['test_app'] = $app;
    $app->config->data['addons'] = require dirname(__DIR__) . '/src/config.php';
    $service = new Service($app);
    $service->register();
    check($app->get(AddonsManager::class) === $app->get('addons'), 'singleton bound to both keys');
    same(false, $app->get(AddonsManager::class)->isAutoload(), 'autoload defaults to false');
    $service->boot();
    check(count(Lang::$loaded) === 1 && str_ends_with(Lang::$loaded[0], 'src/lang/zh-cn.php'), 'lang loaded relative to package');
    check(!isset(Event::$listeners['demo_content']), 'boot skips hooks when autoload=false');
    check(\think\Console::$listeners !== [], 'boot registers commands');
    check($app->config->get('addons.allowed_apps') === ['', 'index'], 'default allowed apps from config');
    $app->get(AddonsManager::class)->hooks()->register();
    same([['addons\\demo\\Plugin', 'demoContent']], Event::$listeners['demo_content'] ?? null, 'manual hook registration works');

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

    // 10. Global enable switch
    $app->config->data['addons']['enable'] = false;
    $manager = $app->get(AddonsManager::class);
    same(false, $manager->isEnabled(), 'enable=false reflected');
    same('', $manager->url('demo/index/index'), 'url empty when disabled');
    same(null, $manager->getAddon('demo'), 'getAddon null when disabled');
    $app->request->routeData = ['addon' => 'demo', 'controller' => 'index', 'action' => 'index'];
    throws(fn () => Route::execute(), HttpException::class, 'dispatch rejected when disabled');

    Event::clear();
    Lang::$loaded = [];
    \think\Console::$listeners = [];
    \think\Console::$commands = [];
    $disabledApp = new App($root);
    $GLOBALS['test_app'] = $disabledApp;
    $disabledApp->config->data['addons'] = ['enable' => false, 'allowed_apps' => ['', 'index']];
    $disabledService = new Service($disabledApp);
    $disabledService->register();
    $disabledService->boot();
    same([], Event::$listeners, 'boot registers no hooks when disabled');
    same([], Lang::$loaded, 'boot skips language load when disabled');
    foreach (\think\Console::$listeners as $listener) {
        $listener(new \think\Console());
    }
    same([\think\addons\command\ConfigPublish::class, \think\addons\command\ClearCache::class], \think\Console::$commands, 'boot registers only built-in commands when disabled');

    // 11. autoload=true registers hooks at boot
    $autoApp = new App($root);
    $GLOBALS['test_app'] = $autoApp;
    $autoApp->config->data['addons'] = ['enable' => true, 'autoload' => true, 'allowed_apps' => ['', 'index']];
    $autoService = new Service($autoApp);
    $autoService->register();
    $autoService->boot();
    check(isset(Event::$listeners['demo_content']), 'boot auto-registers hooks when autoload=true');

    // 12. ManifestValidator
    $bad = [
        'name'     => 'demo',
        'status'   => 'yes',
        'routes'   => ['/x' => 'other/index/index'],
        'hooks'    => ['e' => ['bad listener!']],
        'config'   => ['1bad' => ['default' => 1]],
    ];
    check(count(\think\addons\ManifestValidator::validate($bad, 'demo')) >= 4, 'validator reports structural errors');
    same([], \think\addons\ManifestValidator::validate(['name' => 'demo', 'routes' => ['/demo/admin/<id?>' => 'demo/admin.index/index']], 'demo'), 'validator accepts multi-level controller target');

    // 13. Manifest mtime fingerprint invalidation
    $fresh = new ManifestRepository($autoApp);
    same('Demo', $fresh->find('demo')->title, 'manifest read before modification');
    $manifestData = json_decode((string) file_get_contents($root . '/addons/demo/addon.json'), true);
    $manifestData['title'] = 'Demo v2';
    file_put_contents($root . '/addons/demo/addon.json', json_encode($manifestData, JSON_THROW_ON_ERROR));
    touch($root . '/addons/demo/addon.json', time() + 10);
    $fresh2 = new ManifestRepository($autoApp);
    same('Demo v2', $fresh2->find('demo')->title, 'mtime fingerprint invalidates stale manifest cache');

    // 14. Route conflict detection and common middleware
    $testData = json_decode((string) file_get_contents($root . '/addons/test/addon.json'), true);
    $testData['status'] = true;
    $testData['routes'] = ['/demo' => 'test/index/index'];
    file_put_contents($root . '/addons/test/addon.json', json_encode($testData, JSON_THROW_ON_ERROR));
    touch($root . '/addons/test/addon.json', time() + 11);
    \think\facade\Log::$warnings = [];
    $reg = new RouteRegistry($autoApp, new ManifestRepository($autoApp));
    $reg->register();
    same(1, count($reg->conflicts()), 'route conflict detected');
    check(\think\facade\Log::$warnings !== [], 'route conflict logged');
    $autoApp->config->data['addons']['middleware'] = ['App\\Http\\Middleware\\Auth'];
    $reg2 = new RouteRegistry($autoApp, new ManifestRepository($autoApp));
    $reg2->register();
    check(in_array('App\\Http\\Middleware\\Auth', $autoApp->route->rules['addons/:addon/[:controller]/[:action]']->middlewares, true), 'common middleware applied to native route');

    // 15. Multi-level controller dispatch
    same('\\addons\\demo\\controller\\Admin\\Index', Str::controllerClass('demo', 'admin.index'), 'controllerClass maps dot segments');
    $autoApp->request->routeData = ['addon' => 'demo', 'controller' => 'admin.index', 'action' => 'index'];
    same('admin:index', Route::execute(), 'multi-level controller dispatched');

    // 16. Purge, uninstall, trigger, clearCache and addons:clear command
    $mgr = $autoApp->get(AddonsManager::class);
    $mgr->config()->save('demo', ['welcome' => 'Saved']);
    $mgr->config()->all('demo');
    check(Cache::get('addons.config.demo') !== null, 'config cached before purge');
    $mgr->config()->purge('demo');
    check(Cache::get('addons.config.demo') === null, 'purge clears config cache');
    same(0, count(Db::$rows), 'purge deletes config rows');
    same(true, $mgr->uninstall('demo'), 'uninstall succeeds');
    Event::clear();
    Event::listen('demo_content', static fn () => '<b>A</b>');
    Event::listen('demo_content', static fn () => '<i>B</i>');
    same('<b>A</b><i>B</i>', $mgr->trigger('demo_content'), 'trigger aggregates hook output');
    Cache::set('addons.config.demo', ['welcome' => 'x']);
    $clear = new \think\addons\command\ClearCache();
    $method = new \ReflectionMethod($clear, 'execute');
    $method->setAccessible(true);
    $method->invoke($clear, new \think\console\Input(), new \think\console\Output());
    check(Cache::get('addons.config.demo') === null && !isset(Cache::$store['addons.manifests']), 'addons:clear clears all addon caches');

    FileHelper::delDir($root);

    echo "\n{$passed} passed, {$failed} failed\n";
    exit($failed === 0 ? 0 : 1);
}
