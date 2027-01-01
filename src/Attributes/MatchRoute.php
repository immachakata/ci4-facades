<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Laravel-style multi-verb route attribute (maps to CI4's match()).
 *
 * Named `MatchRoute` because `match` is a reserved keyword in PHP 8.0+.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class MatchRoute extends Route
{
    /**
     * @param string|array<int, string>        $methods
     * @param string                           $uri
     * @param string|array<string, mixed>|null $name      Route name or CI4 options array
     * @param string|array<int, string>        $middleware
     * @param string|array<int, string>        $filter
     * @param array<string, string>            $where
     * @param array<string, mixed>             $defaults
     * @param string|null                      $host
     * @param string|null                      $subdomain
     * @param int|null                         $priority
     * @param array<string, mixed>             $options
     * @param string|null                      $as        CodeIgniter 4 alias for $name
     * @param string|null                      $hostname  CodeIgniter 4 alias for $host
     * @param int|null                         $offset    CodeIgniter 4 'offset' route option
     * @param string|null                      $namespace CodeIgniter 4 'namespace' route option
     */
    public function __construct(
        $methods,
        string $uri = '',
        $name = null,
        $middleware = [],
        $filter = [],
        array $where = [],
        array $defaults = [],
        ?string $host = null,
        ?string $subdomain = null,
        ?int $priority = null,
        array $options = [],
        ?string $as = null,
        ?string $hostname = null,
        ?int $offset = null,
        ?string $namespace = null
    ) {
        parent::__construct(
            $uri,
            $name,
            $methods,
            $where,
            $defaults,
            $host,
            $subdomain,
            $priority,
            $middleware,
            $filter,
            [],
            $options,
            $as,
            $hostname,
            $offset,
            $namespace
        );
    }
}
