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
     * @param string|array<int, string> $methods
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
        $methods,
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
            $methods,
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
