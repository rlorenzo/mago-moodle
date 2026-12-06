<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Analyzer;

use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Rlorenzo\MagoMoodle\Analyzer\Providers\ParamReturnTypes;

/**
 * Types Moodle's request-parameter API: `required_param()`, `optional_param()`, their `_array`
 * forms, `clean_param()` and `clean_param_array()` return what their `PARAM_*` type cleans to
 * (`PARAM_INT` an int, `PARAM_BOOL` 0 or 1, `PARAM_FLOAT` a float, the text types a string)
 * instead of `mixed`.
 */
final class MoodlePlugin implements Plugin
{
    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition(
            identifier: 'moodle/params',
            name: 'Moodle request parameters',
            description: 'Return types for required_param(), optional_param(), clean_param() and their array forms, from the PARAM_* type.',
            aliases: ['moodle'],
        );
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerFunctionReturnTypeProvider(new ParamReturnTypes());
        $registry->enableProviderMemoization();
    }
}
