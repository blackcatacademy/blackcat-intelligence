<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'BlackCat\\Intelligence\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    }
});
