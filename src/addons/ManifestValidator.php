<?php

declare(strict_types=1);

namespace think\addons;

use think\addons\support\Str;

final class ManifestValidator
{
    /** @return list<string> */
    public static function validate(array $data, string $name): array
    {
        $errors = [];

        if (($data['name'] ?? null) !== $name) {
            $errors[] = sprintf('manifest name "%s" does not match directory "%s"', (string) ($data['name'] ?? ''), $name);
        }
        if (array_key_exists('status', $data) && !is_bool($data['status'])) {
            $errors[] = 'status must be a boolean';
        }
        foreach (['title', 'description', 'version'] as $field) {
            if (array_key_exists($field, $data) && !is_string($data[$field])) {
                $errors[] = sprintf('%s must be a string', $field);
            }
        }

        foreach (['hooks', 'routes', 'services', 'commands', 'menu', 'config'] as $field) {
            if (array_key_exists($field, $data) && !is_array($data[$field])) {
                $errors[] = sprintf('%s must be an array', $field);
            }
        }

        foreach ($data['hooks'] ?? [] as $event => $listeners) {
            if (!is_string($event) || $event === '') {
                $errors[] = 'hook event name must be a non-empty string';
                continue;
            }
            if (is_string($listeners)) {
                $listeners = [$listeners];
            }
            if (!is_array($listeners)) {
                $errors[] = sprintf('hook "%s" listeners must be a list', $event);
                continue;
            }
            foreach ($listeners as $listener) {
                if (!is_string($listener)
                    || preg_match('/^[A-Za-z_][A-Za-z0-9_\\\\]*(?:@[A-Za-z_][A-Za-z0-9_]*)?$/', $listener) !== 1) {
                    $errors[] = sprintf('hook "%s" contains invalid listener', $event);
                }
            }
        }

        foreach ($data['routes'] ?? [] as $rule => $target) {
            if (!is_string($rule) || $rule === '' || !is_string($target)) {
                $errors[] = 'each route must map a non-empty string rule to a target string';
                continue;
            }
            $parts = explode('/', trim($target, '/'));
            if (count($parts) !== 3 || $parts[0] !== $name
                || !Str::isValidController($parts[1]) || !Str::isValidIdentifier($parts[2])) {
                $errors[] = sprintf('route "%s" target "%s" must be "%s/controller/action"', $rule, $target, $name);
            }
        }

        foreach ($data['services'] ?? [] as $abstract => $class) {
            if (!is_string($abstract) || $abstract === '' || !is_string($class) || $class === '') {
                $errors[] = 'each service binding must map a non-empty string to a class name';
            }
        }

        foreach ($data['commands'] ?? [] as $command) {
            if (!is_string($command) || $command === '') {
                $errors[] = 'each command must be a class name string';
            }
        }

        foreach ($data['config'] ?? [] as $field => $definition) {
            if (!is_string($field) || !Str::isValidIdentifier($field) || !is_array($definition)) {
                $errors[] = 'each config field must have an identifier name and an array definition';
            }
        }

        return $errors;
    }
}
