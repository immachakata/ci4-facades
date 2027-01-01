<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 `$routes->addPlaceholder()` attribute.
 *
 * Registers custom route placeholders such as `(:uuid)` on CodeIgniter's RouteCollection:
 * - `#[Placeholder('uuid', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}')]`
 * - `#[Placeholder(['uuid' => '[0-9a-f-]+', 'slug' => '[a-z0-9-]+'])]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Placeholder
{
    /**
     * @var array<string, string>
     */
    public array $placeholders = [];

    /**
     * @param string|array<string, string> $placeholder
     * @param string|null                  $pattern
     */
    public function __construct($placeholder, ?string $pattern = null)
    {
        if (is_array($placeholder)) {
            foreach ($placeholder as $name => $regex) {
                $this->placeholders[(string) $name] = (string) $regex;
            }
        } elseif ($pattern !== null) {
            $this->placeholders[(string) $placeholder] = $pattern;
        }
    }
}
