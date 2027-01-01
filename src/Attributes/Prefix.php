<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Laravel-style route URI prefix attribute (optionally also sets a name prefix).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class Prefix
{
    public string $prefix;

    /**
     * @var string|null
     */
    public ?string $name;

    public function __construct(string $prefix, ?string $name = null, ?string $as = null)
    {
        $this->prefix = $prefix;
        $this->name   = $as ?? $name;
    }
}
