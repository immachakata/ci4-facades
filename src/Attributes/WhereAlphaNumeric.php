<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Constrains route parameter(s) to alphanumeric characters (`[a-zA-Z0-9]+`).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class WhereAlphaNumeric extends Where
{
    /**
     * @param string|array<int, string> ...$params
     */
    public function __construct(...$params)
    {
        $constraints = [];
        foreach ($params as $param) {
            foreach ((array) $param as $name) {
                $constraints[(string) $name] = '[a-zA-Z0-9]+';
            }
        }

        parent::__construct($constraints);
    }
}
