<?php

namespace IsaacMachakata\Ci4Facades\Attributes;

use Attribute;

/**
 * CodeIgniter 4 `$routes->view()` attribute.
 *
 * Maps a URI directly to a CodeIgniter view without a controller action:
 * - `#[View('about', 'pages/about')]`
 * - `#[View('about', 'pages/about', ['as' => 'pages.about', 'filter' => 'cache'])]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class View
{
    public string $from;
    public string $view;

    /**
     * @var string|null
     */
    public ?string $name;

    /**
     * @var array<int, string>
     */
    public array $filters;

    /**
     * @var string|null
     */
    public ?string $hostname;

    /**
     * @var string|null
     */
    public ?string $subdomain;

    /**
     * @var int|null
     */
    public ?int $priority;

    /**
     * @var array<string, mixed>
     */
    public array $options;

    /**
     * @param string                    $from
     * @param string                    $view
     * @param array<string, mixed>      $options
     * @param string|null               $as
     * @param string|null               $name
     * @param string|array<int, string> $filter
     * @param string|array<int, string> $middleware
     * @param string|null               $hostname
     * @param string|null               $subdomain
     * @param int|null                  $priority
     */
    public function __construct(
        string $from,
        string $view,
        array $options = [],
        ?string $as = null,
        ?string $name = null,
        $filter = [],
        $middleware = [],
        ?string $hostname = null,
        ?string $subdomain = null,
        ?int $priority = null
    ) {
        $optionAs        = isset($options['as']) ? (string) $options['as'] : null;
        $optionFilter    = $options['filter'] ?? [];
        $optionHostname  = isset($options['hostname']) ? (string) $options['hostname'] : null;
        $optionSubdomain = isset($options['subdomain']) ? (string) $options['subdomain'] : null;
        $optionPriority  = isset($options['priority']) ? (int) $options['priority'] : null;

        unset(
            $options['as'],
            $options['filter'],
            $options['hostname'],
            $options['subdomain'],
            $options['priority']
        );

        $items = array_merge(
            is_array($middleware) ? $middleware : ($middleware === '' ? [] : [$middleware]),
            is_array($filter) ? $filter : ($filter === '' ? [] : [$filter]),
            is_array($optionFilter) ? $optionFilter : ($optionFilter === '' ? [] : [$optionFilter])
        );

        $filters = [];
        foreach ($items as $item) {
            $value = trim((string) $item);
            if ($value !== '' && ! in_array($value, $filters, true)) {
                $filters[] = $value;
            }
        }

        $this->from      = $from;
        $this->view      = $view;
        $this->name      = $as ?? $name ?? $optionAs;
        $this->filters   = $filters;
        $this->hostname  = $hostname ?? $optionHostname;
        $this->subdomain = $subdomain ?? $optionSubdomain;
        $this->priority  = $priority ?? $optionPriority;
        $this->options   = $options;
    }
}
