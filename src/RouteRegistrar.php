<?php

namespace IsaacMachakata\Ci4Facades;

use InvalidArgumentException;
use IsaacMachakata\Ci4Facades\Attributes\Defaults;
use IsaacMachakata\Ci4Facades\Attributes\Domain;
use IsaacMachakata\Ci4Facades\Attributes\Environment;
use IsaacMachakata\Ci4Facades\Attributes\Group;
use IsaacMachakata\Ci4Facades\Attributes\Middleware;
use IsaacMachakata\Ci4Facades\Attributes\Name;
use IsaacMachakata\Ci4Facades\Attributes\Placeholder;
use IsaacMachakata\Ci4Facades\Attributes\Prefix;
use IsaacMachakata\Ci4Facades\Attributes\Presenter;
use IsaacMachakata\Ci4Facades\Attributes\Redirect;
use IsaacMachakata\Ci4Facades\Attributes\Resource;
use IsaacMachakata\Ci4Facades\Attributes\Route as RouteAttribute;
use IsaacMachakata\Ci4Facades\Attributes\Subdomain;
use IsaacMachakata\Ci4Facades\Attributes\View;
use IsaacMachakata\Ci4Facades\Attributes\Where;
use IsaacMachakata\Ci4Facades\Attributes\WithoutMiddleware;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;

/**
 * Discovers controller classes and registers PHP 8 attribute routes onto
 * CodeIgniter 4's RouteCollection.
 *
 * Supports CodeIgniter 4-style (`#[Get('users/(:num)', ['as' => ...])]`,
 * `#[Group]`, `#[Resource]`, `#[Presenter]`, `#[Redirect]`, `#[Environment]`,
 * `#[Placeholder]`, `#[View]`, `#[Add]`, `#[Cli]`), Symfony-style (`#[Route]`),
 * and Laravel-style (`#[Get]`, `#[Post]`, `#[Prefix]`, `#[Middleware]`, `#[Where*]`)
 * attributes.
 */
class RouteRegistrar
{
    /**
     * CodeIgniter RouteCollection instance.
     *
     * @var object
     */
    protected $routes;

    protected string $prefix = '';
    protected string $namePrefix = '';

    /**
     * @var array<int, string>
     */
    protected array $filters = [];

    /**
     * @var string|null
     */
    protected ?string $host = null;

    /**
     * @var string|null
     */
    protected ?string $subdomain = null;

    /**
     * @var string|null
     */
    protected ?string $namespace = null;

    /**
     * @var array<string, string>
     */
    protected array $where = [];

    /**
     * @var array<int, string>
     */
    protected array $environments = [];

    /**
     * @var array<int, string>
     */
    protected array $excludedClasses = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $registeredRoutes = [];

    /**
     * @param object $routes CodeIgniter RouteCollection instance
     */
    public function __construct($routes)
    {
        $this->routes = $routes;
    }

    /**
     * Create a new RouteRegistrar for the given CodeIgniter RouteCollection.
     *
     * @param object $routes
     */
    public static function for($routes): self
    {
        return new self($routes);
    }

    /**
     * Apply a URI prefix to all routes registered by this registrar.
     */
    public function prefix(string $prefix): self
    {
        $this->prefix = self::joinPaths([$this->prefix, $prefix], false);

        return $this;
    }

    /**
     * Apply a route name prefix to all named routes registered by this registrar.
     */
    public function name(string $namePrefix): self
    {
        $this->namePrefix .= $namePrefix;

        return $this;
    }

    /**
     * CodeIgniter 4 alias for `name()`.
     */
    public function as(string $namePrefix): self
    {
        return $this->name($namePrefix);
    }

    /**
     * Apply middleware (CodeIgniter 4 route filters) to all registered routes.
     *
     * @param string|array<int, string> $middleware
     */
    public function middleware($middleware): self
    {
        foreach ((array) $middleware as $item) {
            $name = trim((string) $item);
            if ($name !== '' && ! in_array($name, $this->filters, true)) {
                $this->filters[] = $name;
            }
        }

        return $this;
    }

    /**
     * CodeIgniter 4 alias for `middleware()`.
     *
     * @param string|array<int, string> $filter
     */
    public function filter($filter): self
    {
        return $this->middleware($filter);
    }

    /**
     * Apply a default hostname constraint to all registered routes.
     */
    public function domain(?string $host): self
    {
        $this->host = $host;

        return $this;
    }

    /**
     * Alias for `domain()`.
     */
    public function host(?string $host): self
    {
        return $this->domain($host);
    }

    /**
     * CodeIgniter 4 alias for `domain()`.
     */
    public function hostname(?string $hostname): self
    {
        return $this->domain($hostname);
    }

    /**
     * Apply a default subdomain constraint to all registered routes.
     */
    public function subdomain(?string $subdomain): self
    {
        $this->subdomain = $subdomain;

        return $this;
    }

    /**
     * Apply a default CodeIgniter 4 `namespace` option to all registered routes.
     */
    public function namespace(?string $namespace): self
    {
        $this->namespace = $namespace;

        return $this;
    }

    /**
     * Register CodeIgniter 4 custom route placeholder(s) via `$routes->addPlaceholder()`.
     *
     * @param string|array<string, string> $placeholder
     */
    public function placeholder($placeholder, ?string $pattern = null): self
    {
        $placeholders = is_array($placeholder)
            ? $placeholder
            : ($pattern !== null ? [$placeholder => $pattern] : []);

        $this->registerPlaceholders($placeholders);

        return $this;
    }

    /**
     * Restrict all routes registered by this registrar to specific CI4 environment(s).
     *
     * @param string|array<int, string> ...$environments
     */
    public function environment(...$environments): self
    {
        foreach ($environments as $item) {
            foreach ((array) $item as $env) {
                $name = trim((string) $env);
                if ($name !== '' && ! in_array($name, $this->environments, true)) {
                    $this->environments[] = $name;
                }
            }
        }

        return $this;
    }

    /**
     * Apply default parameter regex constraint(s) to all registered routes.
     *
     * @param string|array<string, string> $param
     */
    public function where($param, ?string $constraint = null): self
    {
        if (is_array($param)) {
            foreach ($param as $key => $pattern) {
                $this->where[(string) $key] = (string) $pattern;
            }
        } elseif ($constraint !== null) {
            $this->where[(string) $param] = $constraint;
        }

        return $this;
    }

    /**
     * Exclude one or more controller class names from registration.
     *
     * @param string|array<int, string> $classes
     */
    public function except($classes): self
    {
        foreach ((array) $classes as $class) {
            $normalized = ltrim((string) $class, '\\');
            if ($normalized !== '' && ! in_array($normalized, $this->excludedClasses, true)) {
                $this->excludedClasses[] = $normalized;
            }
        }

        return $this;
    }

    /**
     * Recursively scan a directory of PHP files and register attribute routes.
     */
    public function registerDirectory(string $directory): self
    {
        $this->assertPhp8();

        if (! is_dir($directory)) {
            throw new InvalidArgumentException("Route directory does not exist: {$directory}");
        }

        $files    = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isFile() && strtolower($fileInfo->getExtension()) === 'php') {
                $files[] = $fileInfo->getPathname();
            }
        }

        sort($files, SORT_STRING);

        foreach ($files as $filePath) {
            $classes = self::extractClassesFromFile($filePath);
            foreach ($classes as $className) {
                if (in_array(ltrim($className, '\\'), $this->excludedClasses, true)) {
                    continue;
                }

                if (! class_exists($className, true)) {
                    require_once $filePath;
                }

                if (class_exists($className, false)) {
                    $this->registerClass($className);
                }
            }
        }

        return $this;
    }

    /**
     * Recursively scan multiple directories and register attribute routes.
     *
     * @param array<int, string> $directories
     */
    public function registerDirectories(array $directories): self
    {
        foreach ($directories as $directory) {
            $this->registerDirectory($directory);
        }

        return $this;
    }

    /**
     * Register attribute routes declared on a list of controller classes.
     *
     * @param array<int, string> $classes
     */
    public function registerClasses(array $classes): self
    {
        foreach ($classes as $className) {
            $this->registerClass($className);
        }

        return $this;
    }

    /**
     * Register attribute routes declared on a single controller class.
     */
    public function registerClass(string $className): self
    {
        $this->assertPhp8();

        $normalized = ltrim($className, '\\');
        if (in_array($normalized, $this->excludedClasses, true)) {
            return $this;
        }

        if (! class_exists($className)) {
            throw new InvalidArgumentException("Controller class does not exist: {$className}");
        }

        $reflection = new ReflectionClass($className);
        if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait()) {
            return $this;
        }

        $classMeta   = $this->readClassMetadata($reflection);
        $classRoutes = $this->instantiateAttributes($reflection, RouteAttribute::class);

        if (! empty($classMeta['placeholders'])) {
            $this->registerPlaceholders($classMeta['placeholders']);
        }

        // Register CI4 class-level #[Resource] / #[Presenter] attributes.
        /** @var Resource $resource */
        foreach ($this->instantiateAttributes($reflection, Resource::class) as $resource) {
            $this->registerResourceOrPresenter($reflection->getName(), $classMeta, $resource);
        }

        // Register CI4 class-level #[View] attributes.
        /** @var View $view */
        foreach ($this->instantiateAttributes($reflection, View::class) as $view) {
            $this->registerView($reflection->getName(), $classMeta, $view);
        }

        // Register CI4 class-level #[Redirect] attributes.
        /** @var Redirect $redirect */
        foreach ($this->instantiateAttributes($reflection, Redirect::class) as $redirect) {
            if ($redirect->to !== null && $redirect->to !== '') {
                $this->registerRedirect($reflection->getName(), null, $classMeta, [], $redirect, $redirect->to);
            }
        }

        $routedMethods = [];
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isAbstract()) {
                continue;
            }

            $methodName = $method->getName();
            if (strpos($methodName, '__') === 0 && $methodName !== '__invoke') {
                continue;
            }

            $methodRoutes = $this->instantiateAttributes($method, RouteAttribute::class);
            if (! empty($methodRoutes)) {
                $routedMethods[] = [
                    'method' => $method,
                    'routes' => $methodRoutes,
                ];
            }
        }

        // Invokable controller with class-level route attribute(s) and no method-level routes.
        if (empty($routedMethods) && ! empty($classRoutes) && $reflection->hasMethod('__invoke')) {
            $invokeMethod = $reflection->getMethod('__invoke');
            if ($invokeMethod->isPublic() && ! $invokeMethod->isAbstract()) {
                $methodMeta = $this->readMethodMetadata($invokeMethod);
                if (! empty($methodMeta['placeholders'])) {
                    $this->registerPlaceholders($methodMeta['placeholders']);
                }

                $firstTarget = null;
                foreach ($classRoutes as $routeAttr) {
                    $target = $this->compileAndRegister(
                        $reflection->getName(),
                        $invokeMethod,
                        $classMeta,
                        null,
                        $methodMeta,
                        $routeAttr,
                        true
                    );
                    if ($firstTarget === null) {
                        $firstTarget = $target;
                    }
                }

                $this->registerMethodRedirects($reflection->getName(), '__invoke', $classMeta, $methodMeta, $firstTarget);

                return $this;
            }
        }

        if (empty($routedMethods)) {
            return $this;
        }

        $classRouteContexts = empty($classRoutes) ? [null] : $classRoutes;

        foreach ($classRouteContexts as $classRoute) {
            foreach ($routedMethods as $entry) {
                /** @var ReflectionMethod $method */
                $method     = $entry['method'];
                $methodMeta = $this->readMethodMetadata($method);

                if (! empty($methodMeta['placeholders'])) {
                    $this->registerPlaceholders($methodMeta['placeholders']);
                }

                $firstTarget = null;
                foreach ($entry['routes'] as $routeAttr) {
                    $target = $this->compileAndRegister(
                        $reflection->getName(),
                        $method,
                        $classMeta,
                        $classRoute,
                        $methodMeta,
                        $routeAttr,
                        false
                    );
                    if ($firstTarget === null) {
                        $firstTarget = $target;
                    }
                }

                $this->registerMethodRedirects(
                    $reflection->getName(),
                    $method->getName(),
                    $classMeta,
                    $methodMeta,
                    $firstTarget
                );
            }
        }

        return $this;
    }

    /**
     * Get the list of routes registered by this registrar instance.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRegisteredRoutes(): array
    {
        return $this->registeredRoutes;
    }

    /**
     * Ensure PHP 8.0+ is running before reflecting attributes.
     */
    protected function assertPhp8(): void
    {
        if (PHP_VERSION_ID < 80000) {
            throw new RuntimeException('Attribute routing requires PHP 8.0 or higher.');
        }
    }

    /**
     * Instantiate all attributes matching a class (including subclasses).
     *
     * @param ReflectionClass|ReflectionMethod $reflector
     * @param string                           $attributeClass
     * @return array<int, object>
     */
    protected function instantiateAttributes($reflector, string $attributeClass): array
    {
        $instances = [];
        foreach ($reflector->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF) as $attr) {
            $instances[] = $attr->newInstance();
        }

        return $instances;
    }

    /**
     * Read class-level modifier attributes.
     *
     * @param ReflectionClass $reflection
     * @return array<string, mixed>
     */
    protected function readClassMetadata(ReflectionClass $reflection): array
    {
        $meta = [
            'prefix'       => '',
            'name'         => '',
            'filters'      => [],
            'host'         => null,
            'subdomain'    => null,
            'where'        => [],
            'defaults'     => [],
            'priority'     => null,
            'offset'       => null,
            'namespace'    => null,
            'options'      => [],
            'environments' => [],
            'placeholders' => [],
        ];

        /** @var Group $group */
        foreach ($this->instantiateAttributes($reflection, Group::class) as $group) {
            $meta['prefix']    = self::joinPaths([$meta['prefix'], $group->prefix], false);
            $meta['name']     .= (string) ($group->name ?? '');
            $meta['filters']   = self::appendUnique($meta['filters'], $group->filters);
            $meta['where']     = array_merge($meta['where'], $group->where);
            $meta['defaults']  = array_merge($meta['defaults'], $group->defaults);
            $meta['options']   = array_merge($meta['options'], $group->options);

            if ($group->host !== null) {
                $meta['host'] = $group->host;
            }
            if ($group->subdomain !== null) {
                $meta['subdomain'] = $group->subdomain;
            }
            if ($group->priority !== null) {
                $meta['priority'] = $group->priority;
            }
            if ($group->offset !== null) {
                $meta['offset'] = $group->offset;
            }
            if ($group->namespace !== null) {
                $meta['namespace'] = $group->namespace;
            }
        }

        /** @var Prefix $prefix */
        foreach ($this->instantiateAttributes($reflection, Prefix::class) as $prefix) {
            $meta['prefix'] = self::joinPaths([$meta['prefix'], $prefix->prefix], false);
            if ($prefix->name !== null) {
                $meta['name'] .= $prefix->name;
            }
        }

        /** @var Name $name */
        foreach ($this->instantiateAttributes($reflection, Name::class) as $name) {
            $meta['name'] .= $name->name;
        }

        /** @var Middleware $middleware */
        foreach ($this->instantiateAttributes($reflection, Middleware::class) as $middleware) {
            $meta['filters'] = self::appendUnique($meta['filters'], $middleware->middleware);
        }

        /** @var Domain $domain */
        foreach ($this->instantiateAttributes($reflection, Domain::class) as $domain) {
            $meta['host'] = $domain->domain;
        }

        /** @var Subdomain $subdomain */
        foreach ($this->instantiateAttributes($reflection, Subdomain::class) as $subdomain) {
            $meta['subdomain'] = $subdomain->subdomain;
        }

        /** @var Where $where */
        foreach ($this->instantiateAttributes($reflection, Where::class) as $where) {
            $meta['where'] = array_merge($meta['where'], $where->constraints);
        }

        /** @var Defaults $defaults */
        foreach ($this->instantiateAttributes($reflection, Defaults::class) as $defaults) {
            $meta['defaults'] = array_merge($meta['defaults'], $defaults->defaults);
        }

        /** @var Environment $env */
        foreach ($this->instantiateAttributes($reflection, Environment::class) as $env) {
            $meta['environments'] = self::appendUnique($meta['environments'], $env->environments);
        }

        /** @var Placeholder $placeholder */
        foreach ($this->instantiateAttributes($reflection, Placeholder::class) as $placeholder) {
            $meta['placeholders'] = array_merge($meta['placeholders'], $placeholder->placeholders);
        }

        return $meta;
    }

    /**
     * Read method-level modifier attributes.
     *
     * @param ReflectionMethod $method
     * @return array<string, mixed>
     */
    protected function readMethodMetadata(ReflectionMethod $method): array
    {
        $meta = [
            'prefix'           => '',
            'name'             => null,
            'filters'          => [],
            'excludedFilters'  => [],
            'clearInherited'   => false,
            'host'             => null,
            'subdomain'        => null,
            'where'            => [],
            'defaults'         => [],
            'environments'     => [],
            'placeholders'     => [],
            'redirects'        => [],
        ];

        /** @var Prefix $prefix */
        foreach ($this->instantiateAttributes($method, Prefix::class) as $prefix) {
            $meta['prefix'] = self::joinPaths([$meta['prefix'], $prefix->prefix], false);
            if ($prefix->name !== null) {
                $meta['name'] = ($meta['name'] ?? '') . $prefix->name;
            }
        }

        /** @var Name $name */
        foreach ($this->instantiateAttributes($method, Name::class) as $name) {
            $meta['name'] = ($meta['name'] ?? '') . $name->name;
        }

        /** @var Middleware $middleware */
        foreach ($this->instantiateAttributes($method, Middleware::class) as $middleware) {
            $meta['filters'] = self::appendUnique($meta['filters'], $middleware->middleware);
        }

        /** @var WithoutMiddleware $without */
        foreach ($this->instantiateAttributes($method, WithoutMiddleware::class) as $without) {
            if ($without->clearsAll()) {
                $meta['clearInherited'] = true;
            } else {
                $meta['excludedFilters'] = self::appendUnique($meta['excludedFilters'], $without->middleware);
            }
        }

        /** @var Domain $domain */
        foreach ($this->instantiateAttributes($method, Domain::class) as $domain) {
            $meta['host'] = $domain->domain;
        }

        /** @var Subdomain $subdomain */
        foreach ($this->instantiateAttributes($method, Subdomain::class) as $subdomain) {
            $meta['subdomain'] = $subdomain->subdomain;
        }

        /** @var Where $where */
        foreach ($this->instantiateAttributes($method, Where::class) as $where) {
            $meta['where'] = array_merge($meta['where'], $where->constraints);
        }

        /** @var Defaults $defaults */
        foreach ($this->instantiateAttributes($method, Defaults::class) as $defaults) {
            $meta['defaults'] = array_merge($meta['defaults'], $defaults->defaults);
        }

        /** @var Environment $env */
        foreach ($this->instantiateAttributes($method, Environment::class) as $env) {
            $meta['environments'] = self::appendUnique($meta['environments'], $env->environments);
        }

        /** @var Placeholder $placeholder */
        foreach ($this->instantiateAttributes($method, Placeholder::class) as $placeholder) {
            $meta['placeholders'] = array_merge($meta['placeholders'], $placeholder->placeholders);
        }

        /** @var Redirect $redirect */
        foreach ($this->instantiateAttributes($method, Redirect::class) as $redirect) {
            $meta['redirects'][] = $redirect;
        }

        return $meta;
    }

    /**
     * Merge class, method, and route attribute metadata, compile URI variants,
     * and register them on CodeIgniter's RouteCollection.
     *
     * Returns the route name (if set) or the first compiled URI path, which
     * method-level `#[Redirect]` attributes can reference as their target.
     *
     * @param string               $controllerClass
     * @param ReflectionMethod     $method
     * @param array<string, mixed> $classMeta
     * @param RouteAttribute|null  $classRoute
     * @param array<string, mixed> $methodMeta
     * @param RouteAttribute       $routeAttr
     * @param bool                 $isInvokable
     * @return string|null
     */
    protected function compileAndRegister(
        string $controllerClass,
        ReflectionMethod $method,
        array $classMeta,
        ?RouteAttribute $classRoute,
        array $methodMeta,
        RouteAttribute $routeAttr,
        bool $isInvokable
    ): ?string {
        $methodName = $method->getName();

        // 1. Path
        $fullPath = self::joinPaths([
            $this->prefix,
            $classMeta['prefix'],
            $classRoute !== null ? $classRoute->path : '',
            $methodMeta['prefix'],
            $routeAttr->path,
        ], true);

        // 2. HTTP verbs
        $verbs = $routeAttr->methods;
        if (empty($verbs) && $classRoute !== null && ! empty($classRoute->methods)) {
            $verbs = $classRoute->methods;
        }
        if (empty($verbs)) {
            $verbs = ['ANY'];
        }

        // 3. Name
        $classNamePrefix = $this->namePrefix
            . $classMeta['name']
            . ($classRoute !== null && $classRoute->name !== null ? $classRoute->name : '');

        $leafName = ($methodMeta['name'] ?? '') . ($routeAttr->name ?? '');
        $fullName = null;
        if ($leafName !== '') {
            $fullName = $classNamePrefix . $leafName;
        } elseif ($isInvokable && $classNamePrefix !== '') {
            $fullName = $classNamePrefix;
        }

        // 4. Filters / Middleware
        $inheritedFilters = $this->filters;
        $inheritedFilters = self::appendUnique($inheritedFilters, $classMeta['filters']);
        if ($classRoute !== null) {
            $inheritedFilters = self::appendUnique($inheritedFilters, $classRoute->filters);
        }

        if ($methodMeta['clearInherited']) {
            $inheritedFilters = [];
        } elseif (! empty($methodMeta['excludedFilters'])) {
            $inheritedFilters = array_values(array_diff($inheritedFilters, $methodMeta['excludedFilters']));
        }

        $filters = self::appendUnique($inheritedFilters, $methodMeta['filters']);
        $filters = self::appendUnique($filters, $routeAttr->filters);

        // 5. Host, Subdomain, Priority, Offset, Namespace
        $host = $routeAttr->host
            ?? $methodMeta['host']
            ?? ($classRoute !== null ? $classRoute->host : null)
            ?? $classMeta['host']
            ?? $this->host;

        $subdomain = $routeAttr->subdomain
            ?? $methodMeta['subdomain']
            ?? ($classRoute !== null ? $classRoute->subdomain : null)
            ?? $classMeta['subdomain']
            ?? $this->subdomain;

        $priority = $routeAttr->priority
            ?? ($classRoute !== null ? $classRoute->priority : null)
            ?? $classMeta['priority'];

        $offset = $routeAttr->offset
            ?? ($classRoute !== null ? $classRoute->offset : null)
            ?? $classMeta['offset'];

        $namespace = $routeAttr->namespace
            ?? ($classRoute !== null ? $classRoute->namespace : null)
            ?? $classMeta['namespace']
            ?? $this->namespace;

        // 6. Where / Requirements & Defaults
        $constraints = array_merge(
            $this->where,
            $classMeta['where'],
            $classRoute !== null ? $classRoute->requirements : [],
            $methodMeta['where'],
            $routeAttr->requirements
        );

        $defaults = array_merge(
            $classMeta['defaults'],
            $classRoute !== null ? $classRoute->defaults : [],
            $methodMeta['defaults'],
            $routeAttr->defaults
        );

        // 7. CI4 Options
        $options = array_merge(
            $classMeta['options'],
            $classRoute !== null ? $classRoute->options : [],
            $routeAttr->options
        );

        if ($fullName !== null) {
            $options['as'] = $fullName;
        }

        if (count($filters) === 1) {
            $options['filter'] = $filters[0];
        } elseif (count($filters) > 1) {
            $options['filter'] = $filters;
        }

        if ($host !== null && $host !== '') {
            $options['hostname'] = $host;
        }

        if ($subdomain !== null && $subdomain !== '') {
            $options['subdomain'] = $subdomain;
        }

        if ($priority !== null) {
            $options['priority'] = $priority;
        }

        if ($offset !== null) {
            $options['offset'] = $offset;
        }

        if ($namespace !== null && $namespace !== '') {
            $options['namespace'] = $namespace;
        }

        // 8. Environments
        $environments = $this->resolveEnvironments($classMeta['environments'], $methodMeta['environments']);

        // 9. Compile URI placeholders and optional variants
        $preserveNativeLocale = ! self::methodHasParameter($method, 'locale');
        $variants             = $this->compilePathVariants($fullPath, $constraints, $defaults, $preserveNativeLocale);
        $baseHandler          = '\\' . ltrim($controllerClass, '\\') . '::' . $methodName;

        foreach ($variants as $variant) {
            $handler = $baseHandler;
            if (! empty($variant['args'])) {
                $handler .= '/' . implode('/', $variant['args']);
            }

            $this->runInEnvironments($environments, function () use ($verbs, $variant, $handler, $options, $controllerClass, $methodName): void {
                $this->dispatchToRoutes($verbs, $variant['path'], $handler, $options, $controllerClass, $methodName);
            });
        }

        if ($fullName !== null) {
            return $fullName;
        }

        return $variants[0]['path'] ?? null;
    }

    /**
     * Register a CodeIgniter 4 `#[Resource]` or `#[Presenter]` attribute.
     *
     * @param string               $controllerClass
     * @param array<string, mixed> $classMeta
     * @param Resource             $resource
     */
    protected function registerResourceOrPresenter(string $controllerClass, array $classMeta, Resource $resource): void
    {
        $isPresenter  = $resource instanceof Presenter;
        $ciMethod     = $isPresenter ? 'presenter' : 'resource';
        $resourceName = self::joinPaths([$this->prefix, $classMeta['prefix'], $resource->name], false);

        $filters = self::appendUnique(
            self::appendUnique($this->filters, $classMeta['filters']),
            $resource->filters
        );

        $options = array_merge($classMeta['options'], $resource->options);
        $options['controller'] = $resource->controller ?? ('\\' . ltrim($controllerClass, '\\'));

        if ($resource->placeholder !== null && $resource->placeholder !== '') {
            $options['placeholder'] = $resource->placeholder;
        }
        if (! empty($resource->only)) {
            $options['only'] = $resource->only;
        }
        if (! empty($resource->except)) {
            $options['except'] = $resource->except;
        }
        if (! $isPresenter && $resource->websafe !== null) {
            $options['websafe'] = $resource->websafe;
        }

        if (count($filters) === 1) {
            $options['filter'] = $filters[0];
        } elseif (count($filters) > 1) {
            $options['filter'] = $filters;
        }

        $host = $resource->hostname ?? $classMeta['host'] ?? $this->host;
        if ($host !== null && $host !== '') {
            $options['hostname'] = $host;
        }

        $subdomain = $resource->subdomain ?? $classMeta['subdomain'] ?? $this->subdomain;
        if ($subdomain !== null && $subdomain !== '') {
            $options['subdomain'] = $subdomain;
        }

        $namespace = $resource->namespace ?? $classMeta['namespace'] ?? $this->namespace;
        if ($namespace !== null && $namespace !== '') {
            $options['namespace'] = $namespace;
        }

        $priority = $resource->priority ?? $classMeta['priority'];
        if ($priority !== null) {
            $options['priority'] = $priority;
        }

        $environments = $this->resolveEnvironments($classMeta['environments'], []);

        $this->runInEnvironments($environments, function () use ($ciMethod, $resourceName, $options, $controllerClass): void {
            $this->invokeRouteMethod($ciMethod, [$resourceName, $options]);
            $this->recordRoute([strtoupper($ciMethod)], $resourceName, $options['controller'], $options, $controllerClass, $ciMethod);
        });
    }

    /**
     * Register a CodeIgniter 4 `#[View]` attribute.
     *
     * @param string               $controllerClass
     * @param array<string, mixed> $classMeta
     * @param View                 $view
     */
    protected function registerView(string $controllerClass, array $classMeta, View $view): void
    {
        $path = self::joinPaths([$this->prefix, $classMeta['prefix'], $view->from], true);

        $filters = self::appendUnique(
            self::appendUnique($this->filters, $classMeta['filters']),
            $view->filters
        );

        $options = array_merge($classMeta['options'], $view->options);

        if ($view->name !== null && $view->name !== '') {
            $options['as'] = $this->namePrefix . $classMeta['name'] . $view->name;
        }

        if (count($filters) === 1) {
            $options['filter'] = $filters[0];
        } elseif (count($filters) > 1) {
            $options['filter'] = $filters;
        }

        $host = $view->hostname ?? $classMeta['host'] ?? $this->host;
        if ($host !== null && $host !== '') {
            $options['hostname'] = $host;
        }

        $subdomain = $view->subdomain ?? $classMeta['subdomain'] ?? $this->subdomain;
        if ($subdomain !== null && $subdomain !== '') {
            $options['subdomain'] = $subdomain;
        }

        $priority = $view->priority ?? $classMeta['priority'];
        if ($priority !== null) {
            $options['priority'] = $priority;
        }

        $environments = $this->resolveEnvironments($classMeta['environments'], []);

        $this->runInEnvironments($environments, function () use ($path, $view, $options, $controllerClass): void {
            $this->invokeRouteMethod('view', [$path, $view->view, $options]);
            $this->recordRoute(['VIEW'], $path, $view->view, $options, $controllerClass, 'view');
        });
    }

    /**
     * Register method-level `#[Redirect]` attributes.
     *
     * @param string               $controllerClass
     * @param string               $methodName
     * @param array<string, mixed> $classMeta
     * @param array<string, mixed> $methodMeta
     * @param string|null          $defaultTarget
     */
    protected function registerMethodRedirects(
        string $controllerClass,
        string $methodName,
        array $classMeta,
        array $methodMeta,
        ?string $defaultTarget
    ): void {
        /** @var Redirect $redirect */
        foreach ($methodMeta['redirects'] as $redirect) {
            $target = ($redirect->to !== null && $redirect->to !== '') ? $redirect->to : $defaultTarget;
            if ($target !== null && $target !== '') {
                $this->registerRedirect($controllerClass, $methodName, $classMeta, $methodMeta['environments'], $redirect, $target);
            }
        }
    }

    /**
     * Register a CodeIgniter 4 `addRedirect()` route.
     *
     * @param string               $controllerClass
     * @param string|null          $methodName
     * @param array<string, mixed> $classMeta
     * @param array<int, string>   $methodEnvironments
     * @param Redirect             $redirect
     * @param string               $target
     */
    protected function registerRedirect(
        string $controllerClass,
        ?string $methodName,
        array $classMeta,
        array $methodEnvironments,
        Redirect $redirect,
        string $target
    ): void {
        $from         = self::joinPaths([$this->prefix, $classMeta['prefix'], $redirect->from], true);
        $environments = $this->resolveEnvironments($classMeta['environments'], $methodEnvironments);

        $this->runInEnvironments($environments, function () use ($from, $target, $redirect, $controllerClass, $methodName): void {
            $this->routes->addRedirect($from, $target, $redirect->status);
            $this->recordRoute(
                ['REDIRECT'],
                $from,
                $target,
                ['status' => $redirect->status],
                $controllerClass,
                $methodName ?? 'redirect'
            );
        });
    }

    /**
     * Register custom CodeIgniter 4 route placeholders on RouteCollection.
     *
     * @param array<string, string> $placeholders
     */
    protected function registerPlaceholders(array $placeholders): void
    {
        if (empty($placeholders) || ! method_exists($this->routes, 'addPlaceholder')) {
            return;
        }

        foreach ($placeholders as $name => $pattern) {
            $this->routes->addPlaceholder((string) $name, (string) $pattern);
        }
    }

    /**
     * Resolve effective CI4 environments (method overrides class, which overrides registrar).
     *
     * @param array<int, string> $classEnvs
     * @param array<int, string> $methodEnvs
     * @return array<int, string>
     */
    protected function resolveEnvironments(array $classEnvs, array $methodEnvs): array
    {
        if (! empty($methodEnvs)) {
            return $methodEnvs;
        }

        if (! empty($classEnvs)) {
            return $classEnvs;
        }

        return $this->environments;
    }

    /**
     * Execute a route registration callback directly or within CI4 `$routes->environment()`.
     *
     * @param array<int, string> $environments
     * @param callable           $callback
     */
    protected function runInEnvironments(array $environments, callable $callback): void
    {
        if (empty($environments)) {
            $callback();
            return;
        }

        foreach ($environments as $env) {
            if (method_exists($this->routes, 'environment')) {
                $this->routes->environment($env, static function () use ($callback): void {
                    $callback();
                });
            } elseif (defined('ENVIRONMENT') && constant('ENVIRONMENT') === $env) {
                $callback();
            }
        }
    }

    /**
     * Check whether a controller method declares a parameter with the given name.
     */
    protected static function methodHasParameter(ReflectionMethod $method, string $parameterName): bool
    {
        foreach ($method->getParameters() as $parameter) {
            if ($parameter->getName() === $parameterName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Dispatch a single compiled route definition to CodeIgniter's RouteCollection.
     *
     * @param array<int, string>   $verbs
     * @param string               $path
     * @param string               $handler
     * @param array<string, mixed> $options
     * @param string               $controllerClass
     * @param string               $methodName
     */
    protected function dispatchToRoutes(
        array $verbs,
        string $path,
        string $handler,
        array $options,
        string $controllerClass,
        string $methodName
    ): void {
        $standardMap = [
            'GET'     => 'get',
            'POST'    => 'post',
            'PUT'     => 'put',
            'PATCH'   => 'patch',
            'DELETE'  => 'delete',
            'OPTIONS' => 'options',
            'HEAD'    => 'head',
        ];

        $hasCli    = in_array('CLI', $verbs, true);
        $httpVerbs = array_values(array_filter($verbs, static function (string $verb): bool {
            return $verb !== 'CLI';
        }));

        if ($hasCli) {
            $this->invokeRouteMethod('cli', [$path, $handler, $options]);
            $this->recordRoute(['CLI'], $path, $handler, $options, $controllerClass, $methodName);
        }

        if (empty($httpVerbs)) {
            return;
        }

        if (in_array('ANY', $httpVerbs, true) || in_array('*', $httpVerbs, true)) {
            $this->invokeRouteMethod('add', [$path, $handler, $options]);
            $this->recordRoute(['ANY'], $path, $handler, $options, $controllerClass, $methodName);
            return;
        }

        if (count($httpVerbs) === 1 && isset($standardMap[$httpVerbs[0]])) {
            $ciMethod = $standardMap[$httpVerbs[0]];
            $this->invokeRouteMethod($ciMethod, [$path, $handler, $options]);
            $this->recordRoute($httpVerbs, $path, $handler, $options, $controllerClass, $methodName);
            return;
        }

        $lowerVerbs = array_map('strtolower', $httpVerbs);
        $this->invokeRouteMethod('match', [$lowerVerbs, $path, $handler, $options]);
        $this->recordRoute($httpVerbs, $path, $handler, $options, $controllerClass, $methodName);
    }

    /**
     * Invoke a method on CodeIgniter's RouteCollection, omitting empty options
     * only if needed (CI4 accepts `$options` array across ^4.0).
     *
     * @param string             $method
     * @param array<int, mixed>  $arguments
     */
    protected function invokeRouteMethod(string $method, array $arguments): void
    {
        $lastIndex = count($arguments) - 1;
        if (isset($arguments[$lastIndex]) && $arguments[$lastIndex] === []) {
            array_pop($arguments);
        }

        $this->routes->{$method}(...$arguments);
    }

    /**
     * Record a registered route for inspection/debugging.
     *
     * @param array<int, string>   $verbs
     * @param string               $path
     * @param string               $handler
     * @param array<string, mixed> $options
     * @param string               $controllerClass
     * @param string               $methodName
     */
    protected function recordRoute(
        array $verbs,
        string $path,
        string $handler,
        array $options,
        string $controllerClass,
        string $methodName
    ): void {
        $this->registeredRoutes[] = [
            'verbs'      => $verbs,
            'path'       => $path,
            'handler'    => $handler,
            'options'    => $options,
            'controller' => $controllerClass,
            'method'     => $methodName,
        ];
    }

    /**
     * Compile a route path with Symfony/Laravel `{param}` and/or CI4 `(:placeholder)`
     * syntax into one or more CodeIgniter 4 route path + handler argument variants.
     *
     * @param string                 $path
     * @param array<string, string>  $constraints
     * @param array<string, mixed>   $defaults
     * @param bool                   $preserveNativeLocale
     * @return array<int, array{path: string, args: array<int, string>}>
     */
    protected function compilePathVariants(
        string $path,
        array $constraints,
        array $defaults,
        bool $preserveNativeLocale = false
    ): array {
        if ($path === '/') {
            $extraArgs = $this->formatStaticDefaults($defaults, []);
            return [
                ['path' => '/', 'args' => $extraArgs],
            ];
        }

        $rawSegments   = self::splitPathSegments($path);
        $parsedSegments = [];
        $usedParams    = [];

        foreach ($rawSegments as $segment) {
            $parsed          = $this->parseSegment($segment, $constraints, $defaults, $preserveNativeLocale);
            $parsedSegments[] = $parsed;
            foreach ($parsed['paramNames'] as $paramName) {
                $usedParams[$paramName] = true;
            }
        }

        $staticDefaults = $this->formatStaticDefaults($defaults, array_keys($usedParams));

        // Determine how many trailing segments are standalone optional parameters.
        $optionalCount = 0;
        for ($i = count($parsedSegments) - 1; $i >= 0; $i--) {
            if ($parsedSegments[$i]['standaloneOptional']) {
                $optionalCount++;
            } else {
                break;
            }
        }

        $variants   = [];
        $totalSegs  = count($parsedSegments);
        $minSegs    = $totalSegs - $optionalCount;

        // Generate variants from shortest (all trailing optionals omitted) to full path.
        for ($len = $minSegs; $len <= $totalSegs; $len++) {
            $activeSegments = array_slice($parsedSegments, 0, $len);
            $omittedSegments = array_slice($parsedSegments, $len);

            $compiledPath = $len === 0
                ? '/'
                : implode('/', array_map(static function (array $seg): string {
                    return $seg['compiled'];
                }, $activeSegments));

            $captureCount = self::countCaptureGroups($compiledPath);
            $args         = [];
            for ($c = 1; $c <= $captureCount; $c++) {
                $args[] = '$' . $c;
            }

            // Append explicit non-null default values for omitted optional segments.
            foreach ($omittedSegments as $omitted) {
                if ($omitted['hasDefault'] && $omitted['default'] !== null) {
                    $args[] = self::stringifyDefault($omitted['default']);
                }
            }

            foreach ($staticDefaults as $extra) {
                $args[] = $extra;
            }

            $variants[] = [
                'path' => $compiledPath,
                'args' => $args,
            ];
        }

        return $variants;
    }

    /**
     * Parse a single URI path segment and translate `{...}` parameters to CI4 syntax.
     *
     * @param string                 $segment
     * @param array<string, string>  $constraints
     * @param array<string, mixed>   $defaults
     * @param bool                   $preserveNativeLocale
     * @return array{compiled: string, standaloneOptional: bool, hasDefault: bool, default: mixed, paramNames: array<int, string>}
     */
    protected function parseSegment(
        string $segment,
        array $constraints,
        array $defaults,
        bool $preserveNativeLocale = false
    ): array {
        $length = strlen($segment);
        $result = '';
        $paramNames = [];
        $tokensFound = 0;
        $singleToken = null;
        $hasStaticText = false;

        $i = 0;
        while ($i < $length) {
            if ($segment[$i] === '{') {
                $closing = self::findMatchingBrace($segment, $i);
                if ($closing !== null) {
                    $inner = substr($segment, $i + 1, $closing - $i - 1);

                    // Preserve CodeIgniter 4's native `{locale}` token when not constrained or bound to a `$locale` method param.
                    if (
                        $inner === 'locale'
                        && $preserveNativeLocale
                        && ! array_key_exists('locale', $constraints)
                        && ! array_key_exists('locale', $defaults)
                    ) {
                        $hasStaticText = true;
                        $result       .= '{locale}';
                        $i             = $closing + 1;
                        continue;
                    }

                    $token = $this->parseParameterExpression($inner, $constraints, $defaults);

                    if ($token !== null) {
                        $result       .= $token['placeholder'];
                        $paramNames[]  = $token['name'];
                        $tokensFound++;
                        $singleToken   = $token;
                        $i             = $closing + 1;
                        continue;
                    }
                }
            }

            $hasStaticText = true;
            $result       .= $segment[$i];
            $i++;
        }

        $standaloneOptional = ! $hasStaticText && $tokensFound === 1 && $singleToken !== null && $singleToken['optional'];

        return [
            'compiled'           => $result,
            'standaloneOptional' => $standaloneOptional,
            'hasDefault'         => $standaloneOptional ? $singleToken['hasDefault'] : false,
            'default'            => $standaloneOptional ? $singleToken['default'] : null,
            'paramNames'         => $paramNames,
        ];
    }

    /**
     * Parse the interior of a `{...}` route parameter expression.
     *
     * Supported forms:
     * - `{id}`
     * - `{id?}` (Laravel optional)
     * - `{page?1}` (Symfony inline default)
     * - `{id<\d+>}` (Symfony inline requirement)
     * - `{page<\d+>?1}` (Symfony inline requirement + default)
     * - `{id:\d+}` (FastRoute/Laravel inline regex)
     *
     * @param string                 $expression
     * @param array<string, string>  $constraints
     * @param array<string, mixed>   $defaults
     * @return array{name: string, placeholder: string, optional: bool, hasDefault: bool, default: mixed}|null
     */
    protected function parseParameterExpression(string $expression, array $constraints, array $defaults): ?array
    {
        if (! preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*)(.*)$/s', $expression, $matches)) {
            return null;
        }

        $name      = $matches[1];
        $remainder = $matches[2];

        $inlinePattern = null;
        $optional      = false;
        $hasDefault    = false;
        $defaultValue  = null;

        if ($remainder !== '') {
            if ($remainder[0] === '<') {
                $endAngle = strrpos($remainder, '>');
                if ($endAngle !== false) {
                    $inlinePattern = substr($remainder, 1, $endAngle - 1);
                    $afterAngle    = substr($remainder, $endAngle + 1);
                    if ($afterAngle !== '' && $afterAngle[0] === '?') {
                        $optional = true;
                        $defStr   = substr($afterAngle, 1);
                        if ($defStr !== '') {
                            $hasDefault   = true;
                            $defaultValue = $defStr;
                        }
                    }
                }
            } elseif ($remainder[0] === ':') {
                $inlinePattern = substr($remainder, 1);
            } elseif ($remainder[0] === '?') {
                $optional = true;
                $defStr   = substr($remainder, 1);
                if ($defStr !== '') {
                    $hasDefault   = true;
                    $defaultValue = $defStr;
                }
            }
        }

        if (! $hasDefault && array_key_exists($name, $defaults)) {
            $optional     = true;
            $hasDefault   = true;
            $defaultValue = $defaults[$name];
        }

        $pattern = $inlinePattern !== null && $inlinePattern !== ''
            ? $inlinePattern
            : ($constraints[$name] ?? null);

        $placeholder = self::formatConstraintPlaceholder($pattern);

        return [
            'name'        => $name,
            'placeholder' => $placeholder,
            'optional'    => $optional,
            'hasDefault'  => $hasDefault,
            'default'     => $defaultValue,
        ];
    }

    /**
     * Convert an optional regex constraint into a CodeIgniter 4 route placeholder.
     */
    protected static function formatConstraintPlaceholder(?string $pattern): string
    {
        if ($pattern === null || $pattern === '') {
            return '(:segment)';
        }

        // Preserve native CodeIgniter 4 placeholders such as (:num), (:any), (:alphanum).
        if (preg_match('/^\(:[a-zA-Z0-9_]+\)$/', $pattern) === 1) {
            return $pattern;
        }

        if (self::isWrappedInSingleGroup($pattern)) {
            return $pattern;
        }

        return '(' . $pattern . ')';
    }

    /**
     * Check whether a regex pattern is already wrapped in a single matching outer `(...)`.
     */
    protected static function isWrappedInSingleGroup(string $pattern): bool
    {
        $len = strlen($pattern);
        if ($len < 2 || $pattern[0] !== '(' || $pattern[$len - 1] !== ')') {
            return false;
        }

        if (strpos($pattern, '(?') === 0) {
            return false;
        }

        $depth   = 0;
        $inClass = false;
        for ($i = 0; $i < $len; $i++) {
            $ch = $pattern[$i];
            if ($ch === '\\') {
                $i++;
                continue;
            }
            if ($ch === '[' && ! $inClass) {
                $inClass = true;
                continue;
            }
            if ($ch === ']' && $inClass) {
                $inClass = false;
                continue;
            }
            if ($inClass) {
                continue;
            }
            if ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
                if ($depth === 0 && $i < $len - 1) {
                    return false;
                }
            }
        }

        return $depth === 0;
    }

    /**
     * Count capturing groups (including CI4 `(:placeholder)` tokens) in a compiled route path.
     */
    protected static function countCaptureGroups(string $compiledPath): int
    {
        $count   = 0;
        $len     = strlen($compiledPath);
        $inClass = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $compiledPath[$i];
            if ($ch === '\\') {
                $i++;
                continue;
            }
            if ($ch === '[' && ! $inClass) {
                $inClass = true;
                continue;
            }
            if ($ch === ']' && $inClass) {
                $inClass = false;
                continue;
            }
            if ($inClass) {
                continue;
            }
            if ($ch === '(') {
                // Non-capturing / lookaround / flag groups start with `(?` (except named groups `(?P<name>` or `(?<name>`).
                if ($i + 1 < $len && $compiledPath[$i + 1] === '?') {
                    if (
                        preg_match('/^\(\?(?:P?<[a-zA-Z_][a-zA-Z0-9_]*>|\'[a-zA-Z_][a-zA-Z0-9_]*\')/', substr($compiledPath, $i)) === 1
                    ) {
                        $count++;
                    }
                    continue;
                }

                $count++;
            }
        }

        return $count;
    }

    /**
     * Find the closing `}` matching the `{` at `$openPos`, respecting nested braces.
     */
    protected static function findMatchingBrace(string $text, int $openPos): ?int
    {
        $depth = 0;
        $len   = strlen($text);

        for ($i = $openPos; $i < $len; $i++) {
            if ($text[$i] === '\\') {
                $i++;
                continue;
            }
            if ($text[$i] === '{') {
                $depth++;
            } elseif ($text[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return null;
    }

    /**
     * Split a path by `/` without splitting inside `{...}` expressions.
     *
     * @return array<int, string>
     */
    protected static function splitPathSegments(string $path): array
    {
        $segments = [];
        $current  = '';
        $depth    = 0;
        $len      = strlen($path);

        for ($i = 0; $i < $len; $i++) {
            $ch = $path[$i];
            if ($ch === '{') {
                $depth++;
            } elseif ($ch === '}' && $depth > 0) {
                $depth--;
            }

            if ($ch === '/' && $depth === 0) {
                if ($current !== '') {
                    $segments[] = $current;
                    $current    = '';
                }
                continue;
            }

            $current .= $ch;
        }

        if ($current !== '') {
            $segments[] = $current;
        }

        return $segments;
    }

    /**
     * Join URI path segments cleanly.
     *
     * @param array<int, string> $parts
     */
    protected static function joinPaths(array $parts, bool $defaultToRoot): string
    {
        $segments = [];
        foreach ($parts as $part) {
            $cleaned = trim((string) preg_replace('#/+#', '/', $part), '/');
            if ($cleaned !== '') {
                $segments[] = $cleaned;
            }
        }

        if (empty($segments)) {
            return $defaultToRoot ? '/' : '';
        }

        return implode('/', $segments);
    }

    /**
     * Append unique non-empty string values while preserving order.
     *
     * @param array<int, string> $base
     * @param array<int, string> $extra
     * @return array<int, string>
     */
    protected static function appendUnique(array $base, array $extra): array
    {
        foreach ($extra as $item) {
            $value = trim((string) $item);
            if ($value !== '' && ! in_array($value, $base, true)) {
                $base[] = $value;
            }
        }

        return $base;
    }

    /**
     * Format static defaults that are not tied to URI parameters.
     *
     * @param array<string, mixed> $defaults
     * @param array<int, string>   $usedParams
     * @return array<int, string>
     */
    protected function formatStaticDefaults(array $defaults, array $usedParams): array
    {
        $args = [];
        foreach ($defaults as $key => $value) {
            if (! in_array((string) $key, $usedParams, true) && $value !== null) {
                $args[] = self::stringifyDefault($value);
            }
        }

        return $args;
    }

    /**
     * Convert a default parameter value into a CI4 handler argument string.
     *
     * @param mixed $value
     */
    protected static function stringifyDefault($value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return (string) $value;
    }

    /**
     * Extract concrete fully-qualified class names declared in a PHP file using PHP's tokenizer.
     *
     * @return array<int, string>
     */
    public static function extractClassesFromFile(string $filePath): array
    {
        $contents = @file_get_contents($filePath);
        if ($contents === false || stripos($contents, 'class') === false) {
            return [];
        }

        $tokens    = token_get_all($contents);
        $count     = count($tokens);
        $namespace = '';
        $classes   = [];

        $prevSignificant = null;

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (is_array($token)) {
                $id = $token[0];

                if ($id === T_WHITESPACE || $id === T_COMMENT || $id === T_DOC_COMMENT) {
                    continue;
                }

                if ($id === T_NAMESPACE) {
                    // Check if this is a relative namespace operator (`namespace\Foo`).
                    $next = self::nextSignificantToken($tokens, $i + 1);
                    if ($next !== null && is_array($next) && $next[0] === T_NS_SEPARATOR) {
                        $prevSignificant = $id;
                        continue;
                    }

                    $ns = '';
                    for ($j = $i + 1; $j < $count; $j++) {
                        $t = $tokens[$j];
                        if ($t === ';' || $t === '{') {
                            $i = $j;
                            break;
                        }
                        if (is_array($t) && in_array($t[0], self::namespaceTokenIds(), true)) {
                            $ns .= $t[1];
                        }
                    }

                    $namespace       = trim($ns, '\\');
                    $prevSignificant = $tokens[$i];
                    continue;
                }

                if ($id === T_CLASS) {
                    if ($prevSignificant !== T_DOUBLE_COLON && $prevSignificant !== T_NEW && $prevSignificant !== T_ABSTRACT) {
                        $next = self::nextSignificantToken($tokens, $i + 1);
                        if ($next !== null && is_array($next) && $next[0] === T_STRING) {
                            $fqcn      = $namespace !== '' ? $namespace . '\\' . $next[1] : $next[1];
                            $classes[] = $fqcn;
                        }
                    }
                }

                $prevSignificant = $id;
            } else {
                $prevSignificant = $token;
            }
        }

        return $classes;
    }

    /**
     * Return the token IDs that can appear inside a PHP namespace name across PHP 7.4 and 8.x.
     *
     * @return array<int, int>
     */
    protected static function namespaceTokenIds(): array
    {
        $ids = [T_STRING, T_NS_SEPARATOR];
        if (defined('T_NAME_QUALIFIED')) {
            $ids[] = T_NAME_QUALIFIED;
        }
        if (defined('T_NAME_FULLY_QUALIFIED')) {
            $ids[] = T_NAME_FULLY_QUALIFIED;
        }

        return $ids;
    }

    /**
     * Find the next non-whitespace, non-comment token starting at `$start`.
     *
     * @param array<int, mixed> $tokens
     * @param int               $start
     * @return mixed
     */
    protected static function nextSignificantToken(array $tokens, int $start)
    {
        $count = count($tokens);
        for ($i = $start; $i < $count; $i++) {
            $token = $tokens[$i];
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return $token;
        }

        return null;
    }
}
