<?php

declare(strict_types=1);

function corpus_takes_string(string $value): string
{
    return $value;
}

function corpus_takes_int(int $value): int
{
    return $value;
}

function corpus_params(): void
{
    // PARAM_INT gives an int, so passing it on as a string is reported.
    $id = required_param('id', PARAM_INT);
    corpus_takes_int($id);
    // @mago-expect analysis:invalid-argument
    corpus_takes_string($id);

    // The text types give a string.
    corpus_takes_string(required_param('name', PARAM_TEXT));

    // optional_param() adds its default's type: int|null here.
    $page = optional_param('page', null, PARAM_INT);
    // @mago-expect analysis:possibly-null-argument
    corpus_takes_int($page);

    // PARAM_BOOL cleans to 0 or 1, an int.
    corpus_takes_int(required_param('confirm', PARAM_BOOL));

    // The array forms give an array of the cleaned type.
    foreach (required_param_array('ids', PARAM_INT) as $value) {
        corpus_takes_int($value);
    }

    corpus_takes_int(clean_param('5', PARAM_INT));
}
