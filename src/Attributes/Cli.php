<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 CLI-only route attribute (maps to CI4's cli()).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Cli extends Route
{
    /**
     * @param string                           $uri
     * @param string|array<string, mixed>|null $name      Route name or CI4 options array
     * @param string|array<int, string>        $middleware
     * @param string|array<int, string>        $filter
     * @param array<string, string>            $where
     * @param array<string, mixed>             $defaults
     * @param int|null                         $priority
     * @param array<string, mixed>             $options
     * @param string|null                      $as        CodeIgniter 4 alias for $name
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
        ?int $priority = null,
        array $options = [],
        ?string $as = null,
        ?int $offset = null,
        ?string $namespace = null
    ) {
        parent::__construct(
            $uri,
            $name,
            ['CLI'],
            $where,
            $defaults,
            null,
            null,
            $priority,
            $middleware,
            $filter,
            [],
            $options,
            $as,
            null,
            $offset,
            $namespace
        );
    }
}
