<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 `add()` route attribute (matches any HTTP verb).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Add extends Any
{
}
