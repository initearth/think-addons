<?php

declare(strict_types=1);

namespace think\addons;

use Initearth\ThinkResponse\Response as UnifiedResponse;
use think\AddonsManager;
use think\App;
use think\Request;
use think\addons\traits\Jump;
use think\facade\View;

abstract class Controller
{
    use Jump;

    protected readonly Request $request;
    protected readonly UnifiedResponse $response;
    protected readonly string $name;
    protected readonly string $addonPath;
    protected readonly mixed $view;

    public function __construct(protected readonly App $app)
    {
        $this->request  = $app->request;
        $this->response = $app->make(UnifiedResponse::class);
        $this->name    = is_string($this->request->addon) ? $this->request->addon : explode('\\', static::class)[1];

        $manager        = $app->get(AddonsManager::class);
        $manifest       = $manager->manifests()->find($this->name);
        $this->addonPath = $manifest?->path ?? $manager->getAddonsPath() . $this->name . DIRECTORY_SEPARATOR;

        $this->view = clone View::engine('Think');
        $this->view->config(['view_path' => $this->addonPath . 'view' . DIRECTORY_SEPARATOR]);

        $this->initialize();
    }

    protected function initialize(): void
    {
    }

    protected function fetch(string $template = '', array $vars = []): string
    {
        return $this->view->fetch($template, $vars);
    }

    protected function display(string $content = '', array $vars = []): string
    {
        return $this->view->display($content, $vars);
    }

    protected function assign(string|array $name, mixed $value = null): static
    {
        $this->view->assign(is_array($name) ? $name : [$name => $value]);
        return $this;
    }

    protected function engine(string|array $engine): static
    {
        $this->view->engine($engine);
        return $this;
    }
}
