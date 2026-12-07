<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_session_start()
{
    if (session_id() === '') {
        session_start();
    }
}

function frm_v2_session_get($key, $default)
{
    if (isset($_SESSION[$key])) {
        return $_SESSION[$key];
    }

    return $default;
}

function frm_v2_session_set($key, $value)
{
    $_SESSION[$key] = $value;
}

function frm_v2_session_forget($key)
{
    if (isset($_SESSION[$key])) {
        unset($_SESSION[$key]);
    }
}

function frm_v2_is_logged_in()
{
    return isset($_SESSION['user']) && $_SESSION['user'] !== '' && isset($_SESSION['id_mohon']) && $_SESSION['id_mohon'] !== '';
}

function frm_v2_require_login()
{
    if (!frm_v2_is_logged_in()) {
        frm_v2_response_redirect('index.php?route=login');
    }
}

function frm_v2_regenerate_session()
{
    if (session_id() !== '') {
        session_regenerate_id(true);
    }
}
