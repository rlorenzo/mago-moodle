<?php

declare(strict_types=1);

function corpus_globals(): string
{
    global $DB, $CFG;

    // `global` makes these mixed. The call and the property read on Moodle's globals are not
    // reported (mixed-method-access, mixed-property-access); the mixed values they give still are.
    // @mago-expect analysis:mixed-assignment
    $value = $DB->get_field('user', 'id');
    // @mago-expect analysis:mixed-assignment
    $root = $CFG->wwwroot;

    return is_string($value) && is_string($root) ? $root . $value : '';
}
