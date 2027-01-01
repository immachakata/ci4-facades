<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 RESTful `$routes->resource()` attribute.
 *
 * Example:
 * - `#[Resource('photos')]`
 * - `#[Resource('photos', only: ['index', 'show'], websafe: true, placeholder: '(:num)', filter: 'auth')]`
 * - `#[Resource('photos', ['only' => ['index', 'show'], 'websafe' => 1])]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Resource
{
    public string $name;

    /**
     * @var array<int, string>
     */
    public array $only;

    /**
     * @var array<int, string>
     */
    public array $except;

    /**
     * @var string|null
     */
    public ?string $placeholder;

    /**
     * @var bool|null
     */
    public ?bool $websafe;

    /**
     * @var string|null
     */
    public ?string $controller;

    /**
     * @var array<int, string>
     */
    public array $filters;

    /**
     * @var string|null
     */
    public ?string $hostname;

    /**
     * @var string|null
     */
    public ?string $subdomain;

    /**
     * @var string|null
     */
    public ?string $namespace;

    /**
     * @var int|null
     */
    public ?int $priority;

    /**
     * @var array<string, mixed>
     */
    public array $options;

    /**
     * @param string                    $name
     * @param array<string, mixed>      $options
     * @param array<int, string>        $only
     * @param array<int, string>        $except
     * @param string|null               $placeholder
     * @param bool|null                 $websafe
     * @param string|null               $controller
     * @param string|array<int, string> $filter
     * @param string|array<int, string> $middleware
     * @param string|null               $hostname
     * @param string|null               $subdomain
     * @param string|null               $namespace
     * @param int|null                  $priority
     */
    public function __construct(
        string $name,
        array $options = [],
        array $only = [],
        array $except = [],
        ?string $placeholder = null,
        ?bool $websafe = null,
        ?string $controller = null,
        $filter = [],
        $middleware = [],
        ?string $hostname = null,
        ?string $subdomain = null,
        ?string $namespace = null,
        ?int $priority = null
    ) {
        $optionOnly        = isset($options['only']) ? (array) $options['only'] : [];
        $optionExcept      = isset($options['except']) ? (array) $options['except'] : [];
        $optionPlaceholder = isset($options['placeholder']) ? (string) $options['placeholder'] : null;
        $optionWebsafe     = array_key_exists('websafe', $options) ? (bool) $options['websafe'] : null;
        $optionController  = isset($options['controller']) ? (string) $options['controller'] : null;
        $optionFilter      = $options['filter'] ?? [];
        $optionHostname    = isset($options['hostname']) ? (string) $options['hostname'] : null;
        $optionSubdomain   = isset($options['subdomain']) ? (string) $options['subdomain'] : null;
        $optionNamespace   = isset($options['namespace']) ? (string) $options['namespace'] : null;
        $optionPriority    = isset($options['priority']) ? (int) $options['priority'] : null;

        unset(
            $options['only'],
            $options['except'],
            $options['placeholder'],
            $options['websafe'],
            $options['controller'],
            $options['filter'],
            $options['hostname'],
            $options['subdomain'],
            $options['namespace'],
            $options['priority']
        );

        $this->name        = $name;
        $this->only        = ! empty($only) ? $only : $optionOnly;
        $this->except      = ! empty($except) ? $except : $optionExcept;
        $this->placeholder = $placeholder ?? $optionPlaceholder;
        $this->websafe     = $websafe ?? $optionWebsafe;
        $this->controller  = $controller ?? $optionController;
        $this->filters     = self::normalizeFilters($middleware, $filter, $optionFilter);
        $this->hostname    = $hostname ?? $optionHostname;
        $this->subdomain   = $subdomain ?? $optionSubdomain;
        $this->namespace   = $namespace ?? $optionNamespace;
        $this->priority    = $priority ?? $optionPriority;
        $this->options     = $options;
    }

    /**
     * @param string|array<int, string> $middleware
     * @param string|array<int, string> $filter
     * @param string|array<int, string> $optionFilter
     * @return array<int, string>
     */
    protected static function normalizeFilters($middleware, $filter, $optionFilter): array
    {
        $items = array_merge(
            is_array($middleware) ? $middleware : ($middleware === '' ? [] : [$middleware]),
            is_array($filter) ? $filter : ($filter === '' ? [] : [$filter]),
            is_array($optionFilter) ? $optionFilter : ($optionFilter === '' ? [] : [$optionFilter])
        );

        $normalized = [];
        foreach ($items as $item) {
            $value = trim((string) $item);
            if ($value !== '' && ! in_array($value, $normalized, true)) {
                $normalized[] = $value;
            }
        }

        return $normalized;
    }
}
