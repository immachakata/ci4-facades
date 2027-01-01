<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Sets default parameter values for route(s).
 *
 * Accepts either `#[Defaults('page', 1)]` or `#[Defaults(['page' => 1])]`.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Defaults
{
    /**
     * @var array<string, mixed>
     */
    public array $defaults = [];

    /**
     * @param string|array<string, mixed> $key
     * @param mixed                       $value
     */
    public function __construct($key, $value = null)
    {
        if (is_array($key)) {
            $this->defaults = $key;
        } else {
            $this->defaults[(string) $key] = $value;
        }
    }
}
