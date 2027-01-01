<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 idiomatic alias for `#[Middleware(...)]`.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Filter extends Middleware
{
}
