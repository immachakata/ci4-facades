<?php

namespace IsaacMachakata\Ci4Facades;

use RuntimeException;

/**
 * Laravel-like Route Facade for registering PHP 8 attribute routes
 * onto CodeIgniter 4's RouteCollection.
 *
 * Typical usage in `app/Config/Routes.php`:
 *
 * ```php
 * use IsaacMachakata\Ci4Facades\Route;
 *
 * Route::registerDirectory(APPPATH . 'Controllers', $routes);
 * ```
 */
class Route
{
    /**
     * Optional custom RouteCollection instance.
     *
     * @var object|null
     */
    protected static $routesInstance = null;

    /**
     * Set the underlying CodeIgniter RouteCollection instance.
     *
     * @param object|null $routes
     */
    public static function setRoutes($routes): void
    {
        self::$routesInstance = $routes;
    }

    /**
     * Create a fluent RouteRegistrar for configuring and registering attribute routes.
     *
     * @param object|null $routes
     */
    public static function registrar($routes = null): RouteRegistrar
    {
        return RouteRegistrar::for($routes ?? self::routes());
    }

    /**
     * Recursively scan a directory of controllers and register their attribute routes.
     *
     * @param string      $directory
     * @param object|null $routes
     */
    public static function registerDirectory(string $directory, $routes = null): RouteRegistrar
    {
        return self::registrar($routes)->registerDirectory($directory);
    }

    /**
     * Recursively scan multiple directories and register their attribute routes.
     *
     * @param array<int, string> $directories
     * @param object|null        $routes
     */
    public static function registerDirectories(array $directories, $routes = null): RouteRegistrar
    {
        return self::registrar($routes)->registerDirectories($directories);
    }

    /**
     * Register attribute routes declared on a single controller class.
     *
     * @param string      $className
     * @param object|null $routes
     */
    public static function registerClass(string $className, $routes = null): RouteRegistrar
    {
        return self::registrar($routes)->registerClass($className);
    }

    /**
     * Register attribute routes declared on a list of controller classes.
     *
     * @param array<int, string> $classes
     * @param object|null        $routes
     */
    public static function registerClasses(array $classes, $routes = null): RouteRegistrar
    {
        return self::registrar($routes)->registerClasses($classes);
    }

    /**
     * Resolve the CodeIgniter RouteCollection instance.
     *
     * @return object
     */
    protected static function routes()
    {
        if (self::$routesInstance !== null) {
            return self::$routesInstance;
        }

        if (class_exists('\Config\Services')) {
            return \Config\Services::routes();
        }

        throw new RuntimeException('CodeIgniter RouteCollection could not be resolved.');
    }
}
