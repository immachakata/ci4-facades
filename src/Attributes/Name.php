<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Sets a route name prefix (on a class) or route name (on a method).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class Name
{
    public string $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }
}
