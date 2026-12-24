<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

date_default_timezone_set('Asia/Kuala_Lumpur');

ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('FRM_V2_CONFIG_PATH', FRM_V2_BASE_PATH . '/config');
define('FRM_V2_HELPERS_PATH', FRM_V2_BASE_PATH . '/helpers');
define('FRM_V2_CONTROLLERS_PATH', FRM_V2_BASE_PATH . '/controllers');
define('FRM_V2_VIEWS_PATH', FRM_V2_BASE_PATH . '/views');
define('FRM_V2_LOG_PATH', FRM_V2_BASE_PATH . '/storage/logs');

if (!is_dir(FRM_V2_BASE_PATH . '/storage')) {
    mkdir(FRM_V2_BASE_PATH . '/storage', 0755, true);
}

if (!is_dir(FRM_V2_LOG_PATH)) {
    mkdir(FRM_V2_LOG_PATH, 0755, true);
}

require_once FRM_V2_CONFIG_PATH . '/database.php';
require_once FRM_V2_HELPERS_PATH . '/session.php';
require_once FRM_V2_HELPERS_PATH . '/security.php';
require_once FRM_V2_HELPERS_PATH . '/response.php';
require_once FRM_V2_HELPERS_PATH . '/validation.php';

require_once FRM_V2_CONTROLLERS_PATH . '/login.php';
require_once FRM_V2_CONTROLLERS_PATH . '/register.php';
require_once FRM_V2_CONTROLLERS_PATH . '/dashboard.php';
require_once FRM_V2_CONTROLLERS_PATH . '/intake.php';
require_once FRM_V2_CONTROLLERS_PATH . '/programme.php';
require_once FRM_V2_CONTROLLERS_PATH . '/education.php';
require_once FRM_V2_CONTROLLERS_PATH . '/education_flow.php';
require_once FRM_V2_CONTROLLERS_PATH . '/academic_updates.php';
require_once FRM_V2_CONTROLLERS_PATH . '/welcome.php';

frm_v2_session_start();
require_once FRM_V2_HELPERS_PATH . '/language.php';
if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], array('bm', 'en'), true)) {
    $_SESSION['welcome_lang'] = $_GET['lang'];
}
