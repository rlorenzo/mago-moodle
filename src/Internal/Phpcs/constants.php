<?php

/**
 * The token constants PHP_CodeSniffer adds to PHP's own, with the same names and values,
 * so the ported sniffs compare token codes exactly as they do under phpcs.
 *
 * Adapted from PHP_CodeSniffer 4 `src/Util/Tokens.php` (BSD-3-Clause, see NOTICE.md).
 */

declare(strict_types=1);

defined('T_NONE') || define('T_NONE', 'PHPCS_T_NONE');
defined('T_OPEN_CURLY_BRACKET') || define('T_OPEN_CURLY_BRACKET', 'PHPCS_T_OPEN_CURLY_BRACKET');
defined('T_CLOSE_CURLY_BRACKET') || define('T_CLOSE_CURLY_BRACKET', 'PHPCS_T_CLOSE_CURLY_BRACKET');
defined('T_OPEN_SQUARE_BRACKET') || define('T_OPEN_SQUARE_BRACKET', 'PHPCS_T_OPEN_SQUARE_BRACKET');
defined('T_CLOSE_SQUARE_BRACKET') || define('T_CLOSE_SQUARE_BRACKET', 'PHPCS_T_CLOSE_SQUARE_BRACKET');
defined('T_OPEN_PARENTHESIS') || define('T_OPEN_PARENTHESIS', 'PHPCS_T_OPEN_PARENTHESIS');
defined('T_CLOSE_PARENTHESIS') || define('T_CLOSE_PARENTHESIS', 'PHPCS_T_CLOSE_PARENTHESIS');
defined('T_COLON') || define('T_COLON', 'PHPCS_T_COLON');
defined('T_NULLABLE') || define('T_NULLABLE', 'PHPCS_T_NULLABLE');
defined('T_STRING_CONCAT') || define('T_STRING_CONCAT', 'PHPCS_T_STRING_CONCAT');
defined('T_INLINE_THEN') || define('T_INLINE_THEN', 'PHPCS_T_INLINE_THEN');
defined('T_INLINE_ELSE') || define('T_INLINE_ELSE', 'PHPCS_T_INLINE_ELSE');
defined('T_NULL') || define('T_NULL', 'PHPCS_T_NULL');
defined('T_FALSE') || define('T_FALSE', 'PHPCS_T_FALSE');
defined('T_TRUE') || define('T_TRUE', 'PHPCS_T_TRUE');
defined('T_SEMICOLON') || define('T_SEMICOLON', 'PHPCS_T_SEMICOLON');
defined('T_EQUAL') || define('T_EQUAL', 'PHPCS_T_EQUAL');
defined('T_MULTIPLY') || define('T_MULTIPLY', 'PHPCS_T_MULTIPLY');
defined('T_DIVIDE') || define('T_DIVIDE', 'PHPCS_T_DIVIDE');
defined('T_PLUS') || define('T_PLUS', 'PHPCS_T_PLUS');
defined('T_MINUS') || define('T_MINUS', 'PHPCS_T_MINUS');
defined('T_MODULUS') || define('T_MODULUS', 'PHPCS_T_MODULUS');
defined('T_BITWISE_AND') || define('T_BITWISE_AND', 'PHPCS_T_BITWISE_AND');
defined('T_BITWISE_OR') || define('T_BITWISE_OR', 'PHPCS_T_BITWISE_OR');
defined('T_BITWISE_XOR') || define('T_BITWISE_XOR', 'PHPCS_T_BITWISE_XOR');
defined('T_BITWISE_NOT') || define('T_BITWISE_NOT', 'PHPCS_T_BITWISE_NOT');
defined('T_GREATER_THAN') || define('T_GREATER_THAN', 'PHPCS_T_GREATER_THAN');
defined('T_LESS_THAN') || define('T_LESS_THAN', 'PHPCS_T_LESS_THAN');
defined('T_BOOLEAN_NOT') || define('T_BOOLEAN_NOT', 'PHPCS_T_BOOLEAN_NOT');
defined('T_SELF') || define('T_SELF', 'PHPCS_T_SELF');
defined('T_PARENT') || define('T_PARENT', 'PHPCS_T_PARENT');
defined('T_DOUBLE_QUOTED_STRING') || define('T_DOUBLE_QUOTED_STRING', 'PHPCS_T_DOUBLE_QUOTED_STRING');
defined('T_COMMA') || define('T_COMMA', 'PHPCS_T_COMMA');
defined('T_HEREDOC') || define('T_HEREDOC', 'PHPCS_T_HEREDOC');
defined('T_ASPERAND') || define('T_ASPERAND', 'PHPCS_T_ASPERAND');
defined('T_DOLLAR') || define('T_DOLLAR', 'PHPCS_T_DOLLAR');
defined('T_CLOSURE') || define('T_CLOSURE', 'PHPCS_T_CLOSURE');
defined('T_ANON_CLASS') || define('T_ANON_CLASS', 'PHPCS_T_ANON_CLASS');
defined('T_BACKTICK') || define('T_BACKTICK', 'PHPCS_T_BACKTICK');
defined('T_START_NOWDOC') || define('T_START_NOWDOC', 'PHPCS_T_START_NOWDOC');
defined('T_NOWDOC') || define('T_NOWDOC', 'PHPCS_T_NOWDOC');
defined('T_END_NOWDOC') || define('T_END_NOWDOC', 'PHPCS_T_END_NOWDOC');
defined('T_OPEN_SHORT_ARRAY') || define('T_OPEN_SHORT_ARRAY', 'PHPCS_T_OPEN_SHORT_ARRAY');
defined('T_CLOSE_SHORT_ARRAY') || define('T_CLOSE_SHORT_ARRAY', 'PHPCS_T_CLOSE_SHORT_ARRAY');
defined('T_GOTO_LABEL') || define('T_GOTO_LABEL', 'PHPCS_T_GOTO_LABEL');
defined('T_GOTO_COLON') || define('T_GOTO_COLON', 'PHPCS_T_GOTO_COLON');
defined('T_BINARY_CAST') || define('T_BINARY_CAST', 'PHPCS_T_BINARY_CAST');
defined('T_OPEN_USE_GROUP') || define('T_OPEN_USE_GROUP', 'PHPCS_T_OPEN_USE_GROUP');
defined('T_CLOSE_USE_GROUP') || define('T_CLOSE_USE_GROUP', 'PHPCS_T_CLOSE_USE_GROUP');
defined('T_FN_ARROW') || define('T_FN_ARROW', 'PHPCS_T_FN_ARROW');
defined('T_TYPE_UNION') || define('T_TYPE_UNION', 'PHPCS_T_TYPE_UNION');
defined('T_PARAM_NAME') || define('T_PARAM_NAME', 'PHPCS_T_PARAM_NAME');
defined('T_MATCH_ARROW') || define('T_MATCH_ARROW', 'PHPCS_T_MATCH_ARROW');
defined('T_MATCH_DEFAULT') || define('T_MATCH_DEFAULT', 'PHPCS_T_MATCH_DEFAULT');
defined('T_ATTRIBUTE_END') || define('T_ATTRIBUTE_END', 'PHPCS_T_ATTRIBUTE_END');
defined('T_ENUM_CASE') || define('T_ENUM_CASE', 'PHPCS_T_ENUM_CASE');
defined('T_TYPE_INTERSECTION') || define('T_TYPE_INTERSECTION', 'PHPCS_T_TYPE_INTERSECTION');
defined('T_TYPE_OPEN_PARENTHESIS') || define('T_TYPE_OPEN_PARENTHESIS', 'PHPCS_T_TYPE_OPEN_PARENTHESIS');
defined('T_TYPE_CLOSE_PARENTHESIS') || define('T_TYPE_CLOSE_PARENTHESIS', 'PHPCS_T_TYPE_CLOSE_PARENTHESIS');

/*
 * {@internal IMPORTANT: all PHP native polyfilled tokens MUST be added to the
 * `PHP_CodeSniffer\Tests\Core\Util\Tokens\TokenNameTest::dataPolyfilledPHPNativeTokens()` test method!}
 */

// Some PHP 7.4 tokens, replicated for lower versions.
if (defined('T_COALESCE_EQUAL') === false) {
    define('T_COALESCE_EQUAL', 'PHPCS_T_COALESCE_EQUAL');
}

if (defined('T_BAD_CHARACTER') === false) {
    define('T_BAD_CHARACTER', 'PHPCS_T_BAD_CHARACTER');
}

if (defined('T_FN') === false) {
    define('T_FN', 'PHPCS_T_FN');
}

// Some PHP 8.0 tokens, replicated for lower versions.
if (defined('T_NULLSAFE_OBJECT_OPERATOR') === false) {
    define('T_NULLSAFE_OBJECT_OPERATOR', 'PHPCS_T_NULLSAFE_OBJECT_OPERATOR');
}

if (defined('T_NAME_QUALIFIED') === false) {
    define('T_NAME_QUALIFIED', 'PHPCS_T_NAME_QUALIFIED');
}

if (defined('T_NAME_FULLY_QUALIFIED') === false) {
    define('T_NAME_FULLY_QUALIFIED', 'PHPCS_T_NAME_FULLY_QUALIFIED');
}

if (defined('T_NAME_RELATIVE') === false) {
    define('T_NAME_RELATIVE', 'PHPCS_T_NAME_RELATIVE');
}

if (defined('T_MATCH') === false) {
    define('T_MATCH', 'PHPCS_T_MATCH');
}

if (defined('T_ATTRIBUTE') === false) {
    define('T_ATTRIBUTE', 'PHPCS_T_ATTRIBUTE');
}

// Some PHP 8.1 tokens, replicated for lower versions.
if (defined('T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG') === false) {
    define('T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG', 'PHPCS_T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG');
}

if (defined('T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG') === false) {
    define('T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG', 'PHPCS_T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG');
}

if (defined('T_READONLY') === false) {
    define('T_READONLY', 'PHPCS_T_READONLY');
}

if (defined('T_ENUM') === false) {
    define('T_ENUM', 'PHPCS_T_ENUM');
}

// Some PHP 8.4 tokens, replicated for lower versions.
if (defined('T_PUBLIC_SET') === false) {
    define('T_PUBLIC_SET', 'PHPCS_T_PUBLIC_SET');
}

if (defined('T_PROTECTED_SET') === false) {
    define('T_PROTECTED_SET', 'PHPCS_T_PROTECTED_SET');
}

if (defined('T_PRIVATE_SET') === false) {
    define('T_PRIVATE_SET', 'PHPCS_T_PRIVATE_SET');
}

// Some PHP 8.5 tokens, replicated for lower versions.
if (defined('T_VOID_CAST') === false) {
    define('T_VOID_CAST', 'PHPCS_T_VOID_CAST');
}

// Tokens used for parsing doc blocks.
defined('T_DOC_COMMENT_STAR') || define('T_DOC_COMMENT_STAR', 'PHPCS_T_DOC_COMMENT_STAR');
defined('T_DOC_COMMENT_WHITESPACE') || define('T_DOC_COMMENT_WHITESPACE', 'PHPCS_T_DOC_COMMENT_WHITESPACE');
defined('T_DOC_COMMENT_TAG') || define('T_DOC_COMMENT_TAG', 'PHPCS_T_DOC_COMMENT_TAG');
defined('T_DOC_COMMENT_OPEN_TAG') || define('T_DOC_COMMENT_OPEN_TAG', 'PHPCS_T_DOC_COMMENT_OPEN_TAG');
defined('T_DOC_COMMENT_CLOSE_TAG') || define('T_DOC_COMMENT_CLOSE_TAG', 'PHPCS_T_DOC_COMMENT_CLOSE_TAG');
defined('T_DOC_COMMENT_STRING') || define('T_DOC_COMMENT_STRING', 'PHPCS_T_DOC_COMMENT_STRING');

// Tokens used for PHPCS instruction comments.
defined('T_PHPCS_ENABLE') || define('T_PHPCS_ENABLE', 'PHPCS_T_PHPCS_ENABLE');
defined('T_PHPCS_DISABLE') || define('T_PHPCS_DISABLE', 'PHPCS_T_PHPCS_DISABLE');
defined('T_PHPCS_SET') || define('T_PHPCS_SET', 'PHPCS_T_PHPCS_SET');
defined('T_PHPCS_IGNORE') || define('T_PHPCS_IGNORE', 'PHPCS_T_PHPCS_IGNORE');
defined('T_PHPCS_IGNORE_FILE') || define('T_PHPCS_IGNORE_FILE', 'PHPCS_T_PHPCS_IGNORE_FILE');
