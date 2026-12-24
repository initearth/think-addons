<?php

declare(strict_types=1);

namespace think\addons\traits;

use BackedEnum;
use Initearth\ThinkResponse\http\JsonResponse;
use think\response\View;

trait Jump
{
    protected function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse
    {
        return $this->response->success($data, $message, $code, $headers, $options);
    }

    protected function redirect(mixed $data = null, string $message = '', BackedEnum|int $code = 302, array $headers = [], array $options = []): JsonResponse
    {
        return $this->response->redirect($data, $message, $code, $headers, $options);
    }

    protected function error(mixed $errors = null, string $message = '', BackedEnum|int $code = 400, array $headers = [], array $options = []): JsonResponse
    {
        return $this->response->error($errors, $message, $code, $headers, $options);
    }

    protected function fail(mixed $errors = null, string $message = '', BackedEnum|int $code = 500, array $headers = [], array $options = []): JsonResponse
    {
        return $this->response->fail($errors, $message, $code, $headers, $options);
    }

    protected function html(string $template = '', array $vars = [], BackedEnum|int $code = 200, array $headers = [], array $options = []): View
    {
        return $this->response->html($template, $vars, $code, $headers, $options);
    }
}
