<?php

declare(strict_types=1);

namespace addons\demo\support;

final class DemoHello
{
    public static function greet(string $name = 'Demo'): string
    {
        return 'Hello ' . $name;
    }
}
