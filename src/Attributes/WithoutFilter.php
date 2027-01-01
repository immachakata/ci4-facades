<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 idiomatic alias for `#[WithoutMiddleware(...)]`.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class WithoutFilter extends WithoutMiddleware
{
}
