<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Excludes inherited class/global middleware (CI4 filters) from a method.
 *
 * Pass specific filter names (e.g. `#[WithoutMiddleware('auth')]`) or omit
 * arguments / pass `'*'` to remove all inherited filters for the method.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class WithoutMiddleware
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

    /**
     * Whether this attribute clears all inherited filters.
     */
    public function clearsAll(): bool
    {
        return empty($this->middleware) || in_array('*', $this->middleware, true);
    }
}
