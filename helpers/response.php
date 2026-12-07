<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_response_status($statusCode)
{
    if (!headers_sent()) {
        http_response_code((int) $statusCode);
    }
}

function frm_v2_response_redirect($url)
{
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }

    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    exit;
}

function frm_v2_response_view($view, $data)
{
    $viewFile = FRM_V2_VIEWS_PATH . '/' . $view . '.php';

    if (!is_file($viewFile)) {
        throw new Exception('View not found: ' . $view);
    }

    if (!is_array($data)) {
        $data = array();
    }

    extract($data, EXTR_SKIP);
    require $viewFile;
    exit;
}

function frm_v2_response_not_found($message)
{
    frm_v2_response_status(404);
    frm_v2_response_view('errors/404', array(
        'title' => 'Page Not Found',
        'message' => $message
    ));
}

function frm_v2_response_server_error()
{
    frm_v2_response_status(500);
    frm_v2_response_view('errors/500', array(
        'title' => 'Server Error',
        'message' => 'The request could not be completed. Please try again later.'
    ));
}
