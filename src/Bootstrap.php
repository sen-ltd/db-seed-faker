<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker;

/**
 * Tiny PSR-4 autoloader so the CLI runs without a `composer install`
 * when copied standalone into a container or sandbox.
 */
final class Bootstrap
{
    public static function registerAutoloader(string $srcDir): void
    {
        $prefix = 'SenLtd\\DbSeedFaker\\';
        $prefixLen = strlen($prefix);
        spl_autoload_register(static function (string $class) use ($srcDir, $prefix, $prefixLen): void {
            if (!str_starts_with($class, $prefix)) {
                return;
            }
            $relative = substr($class, $prefixLen);
            $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
            $file = $srcDir . DIRECTORY_SEPARATOR . $relativePath;
            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
