<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 web `$routes->presenter()` attribute.
 *
 * Example:
 * - `#[Presenter('articles')]`
 * - `#[Presenter('articles', except: ['remove', 'delete'], placeholder: '(:num)', filter: 'auth')]`
 * - `#[Presenter('articles', ['except' => ['remove', 'delete']])]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Presenter extends Resource
{
    /**
     * @param string                    $name
     * @param array<string, mixed>      $options
     * @param array<int, string>        $only
     * @param array<int, string>        $except
     * @param string|null               $placeholder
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
        ?string $controller = null,
        $filter = [],
        $middleware = [],
        ?string $hostname = null,
        ?string $subdomain = null,
        ?string $namespace = null,
        ?int $priority = null
    ) {
        parent::__construct(
            $name,
            $options,
            $only,
            $except,
            $placeholder,
            null,
            $controller,
            $filter,
            $middleware,
            $hostname,
            $subdomain,
            $namespace,
            $priority
        );
    }
}
