<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function frm_v2_csrf_token()
{
    if (!isset($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        if (function_exists('random_bytes')) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
        } else {
            $_SESSION['csrf_token'] = sha1(uniqid(mt_rand(), true));
        }
    }

    return $_SESSION['csrf_token'];
}

function frm_v2_csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . frm_v2_e(frm_v2_csrf_token()) . '">';
}

function frm_v2_csrf_verify()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
        return false;
    }

    if (function_exists('hash_equals')) {
        return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }

    return $_SESSION['csrf_token'] === $_POST['csrf_token'];
}

function frm_v2_safe_filename($filename)
{
    $filename = basename((string) $filename);
    $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);

    return $filename;
}

function frm_v2_log_error($message, $context)
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;

    if (is_array($context) && count($context) > 0) {
        $line .= ' ' . json_encode($context);
    }

    $line .= PHP_EOL;

    if (defined('FRM_V2_LOG_PATH')) {
        error_log($line, 3, FRM_V2_LOG_PATH . '/app.log');
    } else {
        error_log($line);
    }
}
