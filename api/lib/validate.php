<?php

require_once __DIR__ . '/response.php';

function num($in, $field, $min, $max, $label) {
    if (!isset($in) || !is_numeric($in)) {
        fail("Enter a number for $label.", 400, $field);
    }

    $value = (float) $in;

    if ($value < $min || $value > $max) {
        fail(
            sprintf('%s must be between %s and %s.', $label, number_format($min, 2), number_format($max, 2)),
            400,
            $field
        );
    }

    return $value;
}

function dateNotFuture($in, $field, $label) {
    $v = trim((string) $in);

    $date = DateTime::createFromFormat('!Y-m-d', $v);
    $errors = DateTime::getLastErrors();

    if (
        !$date ||
        ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) ||
        $date->format('Y-m-d') !== $v
    ) {
        fail("Enter a valid date for $label.", 400, $field);
    }

    if ($v > date('Y-m-d')) {
        fail('Date cannot be in the future.', 400, $field);
    }

    return $v;
}

function text($in, $field, $min, $max, $label) {
    $v = trim((string) $in);
    $length = mb_strlen($v);

    if ($length < $min || $length > $max) {
        fail("$label must be $min to $max characters.", 400, $field);
    }

    return $v;
}

function email($in, $field) {
    $v = strtolower(trim((string) $in));

    if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
        fail('Enter a valid email address.', 400, $field);
    }

    return $v;
}

function twoDecimals($value, $field, $label) {
    $v = trim((string) $value);

    if (!is_numeric($v)) {
        fail("Enter a number for $label.", 400, $field);
    }

    if (preg_match('/^\d+(\.\d{3,})$/', $v)) {
        fail("$label can have at most 2 decimal places.", 400, $field);
    }

    return (float) $v;
}