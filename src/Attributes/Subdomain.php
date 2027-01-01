<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Restricts route(s) to a specific subdomain (maps to CI4's `subdomain` option).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class Subdomain
{
    public string $subdomain;

    public function __construct(string $subdomain)
    {
        $this->subdomain = $subdomain;
    }
}
