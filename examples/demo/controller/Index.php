<?php

declare(strict_types=1);

namespace addons\demo\controller;

use addons\demo\contract\GreeterContract;
use addons\demo\support\DemoHello;
use think\AddonsManager;
use think\addons\Controller;

class Index extends Controller
{
    public function index(): string
    {
        $manager  = $this->app->get(AddonsManager::class);
        $welcome  = $manager->config()->get('demo', 'welcome', 'Hello Demo');
        $greeting = $this->app->make(GreeterContract::class)->greet('Demo');

        return $this->fetch('index', [
            'welcome'  => $welcome,
            'greeting' => $greeting,
            'hello'    => DemoHello::greet('Demo'),
        ]);
    }

    public function link(): string
    {
        $id = $this->request->param('id', 0, 'int');
        return $this->fetch('link', ['id' => $id]);
    }
}
