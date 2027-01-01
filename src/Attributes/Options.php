<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Laravel-style OPTIONS route attribute.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Options extends Route
{
    /**
     * @param string                    $uri
     * @param string|null               $name
     * @param string|array<int, string> $middleware
     * @param string|array<int, string> $filter
     * @param array<string, string>     $where
     * @param array<string, mixed>      $defaults
     * @param string|null               $host
     * @param string|null               $subdomain
     * @param int|null                  $priority
     * @param array<string, mixed>      $options
     */
    public function __construct(
        string $uri = '',
        ?string $name = null,
        $middleware = [],
        $filter = [],
        array $where = [],
        array $defaults = [],
        ?string $host = null,
        ?string $subdomain = null,
        ?int $priority = null,
        array $options = []
    ) {
        parent::__construct(
            $uri,
            $name,
            ['OPTIONS'],
            $where,
            $defaults,
            $host,
            $subdomain,
            $priority,
            $middleware,
            $filter,
            [],
            $options
        );
    }
}
