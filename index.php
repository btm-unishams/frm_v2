<?php
/**
 * Bachelor Programme Application System v2 entry point.
 *
 * This file is the only public entry point for the proposed v2 module.
 * The old live module remains untouched in ../index.php and ../viewer/utils.php.
 */

define('FRM_V2', true);
define('FRM_V2_BASE_PATH', dirname(__FILE__));

require_once FRM_V2_BASE_PATH . '/config/bootstrap.php';
require_once FRM_V2_BASE_PATH . '/routes.php';

$route = frm_v2_current_route();
$routes = frm_v2_routes();

if (!isset($routes[$route])) {
    frm_v2_response_not_found('Route not found.');
}

$handler = $routes[$route];

try {
    if (isset($handler['auth']) && $handler['auth'] === true) {
        frm_v2_require_login();
    }

    if (isset($handler['handler'])) {
        $functionName = $handler['handler'];

        if (!function_exists($functionName)) {
            throw new Exception('Route handler function is not available.');
        }

        call_user_func($functionName, $handler, $route);
        exit;
    }

    if (!isset($handler['view'])) {
        throw new Exception('Route handler is not configured.');
    }

    frm_v2_response_view($handler['view'], array(
        'title' => isset($handler['title']) ? $handler['title'] : 'Bachelor Programme Application System v2',
        'route' => $route,
        'message' => 'This v2 route is reserved for a future phase. No business logic has been migrated yet.'
    ));
} catch (Exception $e) {
    frm_v2_log_error($e->getMessage(), array(
        'route' => $route,
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ));
    frm_v2_response_server_error();
}
