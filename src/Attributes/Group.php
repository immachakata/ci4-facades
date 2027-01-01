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
     * @var array<string, mixed>
     */
    public array $options;

    /**
     * @param string                    $prefix
     * @param string|null               $name
     * @param string|array<int, string> $middleware
     * @param string|array<int, string> $filter
     * @param string|null               $host
     * @param string|null               $subdomain
     * @param array<string, string>     $where
     * @param array<string, mixed>      $defaults
     * @param int|null                  $priority
     * @param array<string, mixed>      $options
     */
    public function __construct(
        string $prefix = '',
        ?string $name = null,
        $middleware = [],
        $filter = [],
        ?string $host = null,
        ?string $subdomain = null,
        array $where = [],
        array $defaults = [],
        ?int $priority = null,
        array $options = []
    ) {
        $this->prefix    = $prefix;
        $this->name      = $name;
        $this->filters   = self::mergeFilters($middleware, $filter);
        $this->host      = $host;
        $this->subdomain = $subdomain;
        $this->where     = $where;
        $this->defaults  = $defaults;
        $this->priority  = $priority;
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
