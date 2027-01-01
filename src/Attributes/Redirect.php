<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 `$routes->addRedirect()` attribute.
 *
 * On a class: `#[Redirect('old-users', 'users', 301)]`
 * On a method: `#[Redirect('old-profile/(:num)', status: 301)]` automatically
 * targets the method's route name (or compiled route path) when `$to` is omitted.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Redirect
{
    public string $from;

    /**
     * @var string|null
     */
    public ?string $to;

    public int $status;

    public function __construct(string $from, ?string $to = null, int $status = 302)
    {
        $this->from   = $from;
        $this->to     = $to;
        $this->status = $status;
    }
}
