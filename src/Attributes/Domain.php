<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Restricts route(s) to a specific hostname (maps to CI4's `hostname` option).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class Domain
{
    public string $domain;

    public function __construct(string $domain)
    {
        $this->domain = $domain;
    }
}
