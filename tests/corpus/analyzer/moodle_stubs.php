<?php

declare(strict_types=1);

// The slice of Moodle core the analyzer fixtures call, declared as Moodle declares it (untyped).

define('PARAM_INT', 'int');
define('PARAM_BOOL', 'bool');
define('PARAM_FLOAT', 'float');
define('PARAM_TEXT', 'text');
define('PARAM_RAW', 'raw');
define('PARAM_LOCALISEDFLOAT', 'localisedfloat');

/**
 * @param string $parname
 * @param string $type
 * @return mixed
 */
function required_param($parname, $type)
{
    return $_GET[$parname] ?? $type;
}

/**
 * @param string $parname
 * @param mixed $default
 * @param string $type
 * @return mixed
 */
function optional_param($parname, $default, $type)
{
    return $_GET[$parname] ?? $default ?? $type;
}

/**
 * @param string $parname
 * @param string $type
 * @return array<mixed>
 */
function required_param_array($parname, $type)
{
    return [$parname => $type];
}

/**
 * @param mixed $param
 * @param string $type
 * @return mixed
 */
function clean_param($param, $type)
{
    return $type === '' ? null : $param;
}

final class moodle_database
{
    public function get_field(string $table, string $field): mixed
    {
        return $table . $field;
    }
}
