<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * Laravel-style parameter regex constraint attribute.
 *
 * Accepts either a parameter name + pattern (`#[Where('id', '[0-9]+')]`)
 * or an associative array (`#[Where(['id' => '[0-9]+', 'slug' => '[a-z-]+'])]`).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Where
{
    /**
     * @var array<string, string>
     */
    public array $constraints = [];

    /**
     * @param string|array<string, string> $param
     * @param string|null                  $constraint
     */
    public function __construct($param, ?string $constraint = null)
    {
        if (is_array($param)) {
            foreach ($param as $key => $pattern) {
                $this->constraints[(string) $key] = (string) $pattern;
            }
        } elseif ($constraint !== null) {
            $this->constraints[(string) $param] = $constraint;
        }
    }
}
