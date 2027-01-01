<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Constrains route parameter(s) to valid UUID strings.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class WhereUuid extends Where
{
    /**
     * @param string|array<int, string> ...$params
     */
    public function __construct(...$params)
    {
        $constraints = [];
        foreach ($params as $param) {
            foreach ((array) $param as $name) {
                $constraints[(string) $name] = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';
            }
        }

        parent::__construct($constraints);
    }
}
