<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Class-level grouping attribute combining prefix, name, filters/middleware,
 * host/subdomain, constraints, and defaults in a single attribute.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class Group
{
    public string $prefix;

    /**
     * @var string|null
     */
    public ?string $name;

    /**
     * @var array<int, string>
     */
    public array $filters;

    /**
     * @var string|null
     */
    public ?string $host;

    /**
     * @var string|null
     */
    public ?string $subdomain;

    /**
     * @var array<string, string>
     */
    public array $where;

    /**
     * @var array<string, mixed>
     */
    public array $defaults;

    /**
     * @var int|null
     */
    public ?int $priority;

    /**
     * @var int|null
     */
    public ?int $offset;

    /**
     * @var string|null
     */
    public ?string $namespace;

    /**
     * @var array<string, mixed>
     */
    public array $options;

    /**
     * @param string                           $prefix
     * @param string|array<string, mixed>|null $name      Route name prefix or CI4 group options array
     * @param string|array<int, string>        $middleware
     * @param string|array<int, string>        $filter
     * @param string|null                      $host
     * @param string|null                      $subdomain
     * @param array<string, string>            $where
     * @param array<string, mixed>             $defaults
     * @param int|null                         $priority
     * @param array<string, mixed>             $options
     * @param string|null                      $as        CodeIgniter 4 alias for $name
     * @param string|null                      $hostname  CodeIgniter 4 alias for $host
     * @param int|null                         $offset    CodeIgniter 4 'offset' route option
     * @param string|null                      $namespace CodeIgniter 4 'namespace' route option
     */
    public function __construct(
        string $prefix = '',
        $name = null,
        $middleware = [],
        $filter = [],
        ?string $host = null,
        ?string $subdomain = null,
        array $where = [],
        array $defaults = [],
        ?int $priority = null,
        array $options = [],
        ?string $as = null,
        ?string $hostname = null,
        ?int $offset = null,
        ?string $namespace = null
    ) {
        if (is_array($name)) {
            $options = array_merge($name, $options);
            $name    = null;
        }

        $optionAs        = isset($options['as']) ? (string) $options['as'] : null;
        $optionFilter    = $options['filter'] ?? [];
        $optionHostname  = isset($options['hostname']) ? (string) $options['hostname'] : null;
        $optionSubdomain = isset($options['subdomain']) ? (string) $options['subdomain'] : null;
        $optionPriority  = isset($options['priority']) ? (int) $options['priority'] : null;
        $optionOffset    = isset($options['offset']) ? (int) $options['offset'] : null;
        $optionNamespace = isset($options['namespace']) ? (string) $options['namespace'] : null;

        unset(
            $options['as'],
            $options['filter'],
            $options['hostname'],
            $options['subdomain'],
            $options['priority'],
            $options['offset'],
            $options['namespace']
        );

        $this->prefix    = $prefix;
        $this->name      = $as ?? $name ?? $optionAs;
        $this->filters   = self::mergeFilters($middleware, self::mergeFilters($filter, $optionFilter));
        $this->host      = $hostname ?? $host ?? $optionHostname;
        $this->subdomain = $subdomain ?? $optionSubdomain;
        $this->where     = $where;
        $this->defaults  = $defaults;
        $this->priority  = $priority ?? $optionPriority;
        $this->offset    = $offset ?? $optionOffset;
        $this->namespace = $namespace ?? $optionNamespace;
        $this->options   = $options;
    }

    /**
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
