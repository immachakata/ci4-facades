<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Symfony-style & Laravel-friendly Route attribute for CodeIgniter 4 controllers.
 *
 * Can be placed on a controller class (to define a shared prefix/group or an
 * invokable controller route) and/or on controller methods.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Route
{
    public string $path;

    /**
     * @var string|null
     */
    public ?string $name;

    /**
     * @var array<int, string>
     */
    public array $methods;

    /**
     * @var array<string, string>
     */
    public array $requirements;

    /**
     * @var array<string, mixed>
     */
    public array $defaults;

    /**
     * @var string|null
     */
    public ?string $host;

    /**
     * @var string|null
     */
    public ?string $subdomain;

    /**
     * @var int|null
     */
    public ?int $priority;

    /**
     * @var array<int, string>
     */
    public array $filters;

    /**
     * @var array<string, mixed>
     */
    public array $options;

    /**
     * @param string                    $path         Route URI path or class-level prefix
     * @param string|null               $name         Route name (or name prefix on a class)
     * @param string|array<int, string> $methods      HTTP verb(s), e.g. 'GET' or ['GET', 'POST']
     * @param array<string, string>     $requirements Parameter regex constraints (Symfony-style)
     * @param array<string, mixed>      $defaults     Default parameter values
     * @param string|null               $host         Hostname constraint (maps to CI4 'hostname')
     * @param string|null               $subdomain    Subdomain constraint (maps to CI4 'subdomain')
     * @param int|null                  $priority     Route priority (maps to CI4 'priority')
     * @param string|array<int, string> $middleware   Laravel-style middleware alias for CI4 'filter'
     * @param string|array<int, string> $filter       CodeIgniter 4 route filter(s)
     * @param array<string, string>     $where        Laravel-style alias for $requirements
     * @param array<string, mixed>      $options      Additional raw CodeIgniter 4 route options
     */
    public function __construct(
        string $path = '',
        ?string $name = null,
        $methods = [],
        array $requirements = [],
        array $defaults = [],
        ?string $host = null,
        ?string $subdomain = null,
        ?int $priority = null,
        $middleware = [],
        $filter = [],
        array $where = [],
        array $options = []
    ) {
        $this->path         = $path;
        $this->name         = $name;
        $this->methods      = self::normalizeMethods($methods);
        $this->requirements = array_merge($requirements, $where);
        $this->defaults     = $defaults;
        $this->host         = $host;
        $this->subdomain    = $subdomain;
        $this->priority     = $priority;
        $this->filters      = self::mergeFilters($middleware, $filter);
        $this->options      = $options;
    }

    /**
     * Normalize HTTP method definitions to uppercase strings.
     *
     * @param string|array<int, string> $methods
     * @return array<int, string>
     */
    protected static function normalizeMethods($methods): array
    {
        if (is_string($methods)) {
            $methods = $methods === '' ? [] : [$methods];
        }

        $normalized = [];
        foreach ((array) $methods as $method) {
            $verb = strtoupper(trim((string) $method));
            if ($verb !== '' && ! in_array($verb, $normalized, true)) {
                $normalized[] = $verb;
            }
        }

        return $normalized;
    }

    /**
     * Normalize and merge middleware/filter definitions.
     *
     * @param string|array<int, string> $middleware
     * @param string|array<int, string> $filter
     * @return array<int, string>
     */
    protected static function mergeFilters($middleware, $filter): array
    {
        $items = array_merge(
            is_array($middleware) ? $middleware : ($middleware === '' ? [] : [$middleware]),
            is_array($filter) ? $filter : ($filter === '' ? [] : [$filter])
        );

        $normalized = [];
        foreach ($items as $item) {
            $name = trim((string) $item);
            if ($name !== '' && ! in_array($name, $normalized, true)) {
                $normalized[] = $name;
            }
        }

        return $normalized;
    }
}
