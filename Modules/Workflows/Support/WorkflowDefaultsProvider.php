<?php

declare(strict_types=1);

namespace Modules\Workflows\Support;

/**
 * Contract implemented by modules that ship default workflows.
 *
 * A provider is a pure data source: it must not touch the database. The
 * Workflows module owns persistence (creation, sync and reset) through
 * {@see \Modules\Workflows\Services\WorkflowDefinitionManager}.
 */
interface WorkflowDefaultsProvider
{
    /**
     * Return the default workflow definitions of the module.
     *
     * Every definition has the following shape:
     *
     *  [
     *      'key'         => string,               // unique per tenant
     *      'name'        => string,
     *      'description' => ?string,
     *      'triggers'    => [['type' => string, 'config' => array]],
     *      'stages'      => [[
     *          'name'        => string,
     *          'description' => ?string,
     *          'sort_order'  => int,
     *          'is_initial'  => bool,
     *          'is_final'    => bool,
     *          'actions'     => [['action_type' => string, 'sort_order' => int, 'config' => array]],
     *      ]],
     *      'nodes'       => [['name' => string, 'type' => string, 'config' => array]], // optional
     *  ]
     *
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(): array;
}
