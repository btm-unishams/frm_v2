<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_validate_required($data, $fields)
{
    $errors = array();

    foreach ($fields as $field => $label) {
        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
            $errors[$field] = frm_v2_language() === 'en' ? $label . ' is required.' : frm_v2_t($label) . ' diperlukan.';
        }
    }

    return $errors;
}

function frm_v2_validate_email($value)
{
    if ($value === '') {
        return true;
    }

    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function frm_v2_validate_in($value, $allowed)
{
    foreach ($allowed as $allowedValue) {
        if ((string) $value === (string) $allowedValue) {
            return true;
        }
    }

    return false;
}

function frm_v2_validate_year($value)
{
    if (!preg_match('/^[0-9]{4}$/', (string) $value)) {
        return false;
    }

    $year = (int) $value;
    return $year >= 1900 && $year <= ((int) date('Y') + 1);
}

function frm_v2_old_input($key, $default)
{
    if (isset($_POST[$key])) {
        return $_POST[$key];
    }

    return $default;
}
