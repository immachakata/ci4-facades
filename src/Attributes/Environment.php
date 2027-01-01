<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 `$routes->environment()` attribute.
 *
 * Restricts route registration to one or more CI4 `ENVIRONMENT` values:
 * - `#[Environment('development')]`
 * - `#[Environment('development', 'testing')]`
 * - `#[Environment(['development', 'testing'])]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Environment
{
    /**
     * @var array<int, string>
     */
    public array $environments = [];

    /**
     * @param string|array<int, string> ...$environments
     */
    public function __construct(...$environments)
    {
        foreach ($environments as $item) {
            foreach ((array) $item as $env) {
                $name = trim((string) $env);
                if ($name !== '' && ! in_array($name, $this->environments, true)) {
                    $this->environments[] = $name;
                }
            }
        }
    }
}
