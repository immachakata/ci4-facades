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
     * @param string                    $uri
     * @param string|null               $name
     * @param string|array<int, string> $middleware
     * @param string|array<int, string> $filter
     * @param array<string, string>     $where
     * @param array<string, mixed>      $defaults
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
        ?int $priority = null,
        array $options = []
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
            $options
        );
    }
}
