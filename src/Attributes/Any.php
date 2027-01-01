<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Laravel-style ANY route attribute (matches any HTTP verb via CI4's add()).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Any extends Route
{
    /**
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
            ['ANY'],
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
