<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Constrains a route parameter to a specific list of allowed values.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class WhereIn extends Where
{
    /**
     * @param string             $param
     * @param array<int, string> $values
     */
    public function __construct(string $param, array $values)
    {
        $escaped = array_map(static function ($value): string {
            return preg_quote((string) $value, '#');
        }, $values);

        parent::__construct($param, implode('|', $escaped));
    }
}
