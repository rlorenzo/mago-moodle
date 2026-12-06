<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Analyzer\Providers;

use Mago\Sdk\Analyzer\Argument;
use Mago\Sdk\Analyzer\FunctionReturnTypeProvider;
use Mago\Sdk\Analyzer\FunctionTarget;
use Mago\Sdk\Analyzer\ReturnTypeProviderContext;
use Mago\Sdk\Analyzer\Type;

use function array_key_exists;
use function array_keys;
use function ltrim;
use function preg_match;
use function strtolower;
use function substr;
use function trim;

/**
 * Return types for Moodle's parameter functions, from the `PARAM_*` type argument, matching what
 * `\core\param::clean()` returns for each type: an int for `PARAM_INT`/`PARAM_INTEGER`, a float for
 * `PARAM_FLOAT`/`PARAM_NUMBER`, 0 or 1 for `PARAM_BOOL`, and a string for the text types.
 * `optional_param*()` also return their default's type. `PARAM_LOCALISEDFLOAT` (float, false or
 * null) and a non-literal type are left to Mago.
 *
 * @internal
 * @mago-expect lint:cyclomatic-complexity
 */
final class ParamReturnTypes implements FunctionReturnTypeProvider
{
    /** Index of the type argument, and whether a default precedes it, by function. */
    private const FUNCTIONS = [
        'required_param' => [1, false, false],
        'optional_param' => [2, true, false],
        'required_param_array' => [1, false, true],
        'optional_param_array' => [2, true, true],
        'clean_param' => [1, false, false],
        'clean_param_array' => [1, false, true],
    ];

    /** `\core\param` case values (the PARAM_* constants' values) that are not strings. */
    private const NON_STRING = [
        'int' => 'int',
        'integer' => 'int',
        'float' => 'float',
        'number' => 'float',
        'bool' => 'bool',
        'localisedfloat' => null,
        'raw' => 'raw',
    ];

    /** Constants whose name does not spell their value (PARAM_INTEGER is \core\param::INT). */
    private const CONSTANT_VALUES = [
        'PARAM_INTEGER' => 'int',
        'PARAM_NUMBER' => 'float',
        'PARAM_CLEAN' => 'cleanhtml',
    ];

    public function getTargets(): array
    {
        $targets = [];
        foreach (array_keys(self::FUNCTIONS) as $function) {
            $targets[] = FunctionTarget::exact($function);
        }

        return $targets;
    }

    public function getReturnType(ReturnTypeProviderContext $context): ?Type
    {
        $name = strtolower(ltrim($context->invocation->name, characters: '\\'));
        if (!array_key_exists($name, self::FUNCTIONS)) {
            return null;
        }

        [$typeIndex, $hasDefault, $isArray] = self::FUNCTIONS[$name];
        $paramType = self::paramType($context->invocation->getArgument($typeIndex, '$type'));
        if ($paramType === null) {
            return null;
        }

        // A type missing from NON_STRING cleans to a string; one mapped to null is left to Mago.
        $kind = array_key_exists($paramType, self::NON_STRING) ? self::NON_STRING[$paramType] : 'string';
        $element = match ($kind) {
            'int' => Type::int(),
            'float' => Type::float(),
            'bool' => Type::union(Type::literalInt(0), Type::literalInt(1)),
            // PARAM_RAW passes a request value through: a string for the *_param() functions.
            'raw' => $name === 'clean_param' || $name === 'clean_param_array' ? null : Type::string(),
            'string' => Type::string(),
            null => null,
        };

        if ($element === null) {
            return null;
        }

        if ($isArray) {
            if ($name === 'clean_param_array' && !self::isFalse($context->invocation->getArgument(2, '$recursive'))) {
                // Recursive cleaning keeps nested arrays.
                return null;
            }

            $element = Type::array(Type::union(Type::int(), Type::string()), $element);
        }

        if (!$hasDefault) {
            return $element;
        }

        $default = $context->invocation->getArgument(1, '$default')?->type;

        return $default === null ? null : Type::union($element, $default);
    }

    /** The `\core\param` value the type argument names, from its literal value or its constant. */
    private static function paramType(?Argument $argument): ?string
    {
        if ($argument === null) {
            return null;
        }

        $literal = $argument->type?->getLiteralString();
        if ($literal !== null) {
            return strtolower($literal);
        }

        $expression = ltrim(trim($argument->expression), characters: '\\');
        if (preg_match('/^PARAM_[A-Z_]+$/', $expression) !== 1) {
            return null;
        }

        return self::CONSTANT_VALUES[$expression] ?? strtolower(substr($expression, offset: 6));
    }

    private static function isFalse(?Argument $argument): bool
    {
        return (
            $argument === null
            || $argument->type?->getLiteralBool() === false
            || strtolower(trim($argument->expression)) === 'false'
        );
    }
}
