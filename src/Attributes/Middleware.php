<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Laravel-style Middleware attribute (maps to CodeIgniter 4 route `filter`).
 *
 * Accepts a single string, multiple string arguments, or an array of filter names:
 * - `#[Middleware('auth')]`
 * - `#[Middleware('auth', 'verified')]`
 * - `#[Middleware(['auth', 'throttle:60,1'])]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Middleware
{
    /**
     * @var array<int, string>
     */
    public array $middleware = [];

    /**
     * @param string|array<int, string> ...$middleware
     */
    public function __construct(...$middleware)
    {
        foreach ($middleware as $item) {
            if (is_array($item)) {
                foreach ($item as $nested) {
                    $name = trim((string) $nested);
                    if ($name !== '' && ! in_array($name, $this->middleware, true)) {
                        $this->middleware[] = $name;
                    }
                }
            } else {
                $name = trim((string) $item);
                if ($name !== '' && ! in_array($name, $this->middleware, true)) {
                    $this->middleware[] = $name;
                }
            }
        }
    }
}
