<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Analyzer;

use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Rlorenzo\MagoMoodle\Analyzer\Hooks\GlobalsIssueFilter;

/**
 * Moodle's core globals (`$DB`, `$CFG`, `$PAGE`, `$OUTPUT`, `$USER`, ...) are set up by
 * lib/setup.php and imported with `global $DB;`, which Mago types as `mixed`: Mago has no way yet
 * to declare a global's type, nor an extension hook for it. This plugin removes the `mixed-*`
 * issues raised directly on those globals (a fifth of all `mixed-*` issues on Moodle core), which
 * say only that the global is untyped. Issues further downstream, and every other analyzer
 * issue, are kept. Disable it with `[analyzer] disable-default-plugins` plus an explicit list.
 */
final class MoodleGlobalsPlugin implements Plugin
{
    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition(
            identifier: 'moodle/globals',
            name: 'Moodle core globals',
            description: 'Drops the mixed-* issues raised directly on Moodle core globals ($DB, $CFG, $PAGE, $OUTPUT, $USER, ...), which Mago cannot type.',
        );
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerIssueFilterHook(new GlobalsIssueFilter());
    }
}
