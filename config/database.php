<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once('user_frmv2.php');

/**
 * Reuse the shared local PDO connection configuration.
 * Keep the module argument for compatibility with existing callers.
 */
function frm_v2_pdo($databaseName, $moduleName = 'frm')
{
    static $connections = array();

    if (isset($connections[$databaseName])) {
        return $connections[$databaseName];
    }

    $pdo = db_connect($databaseName);
    if (!($pdo instanceof PDO)) {
        throw new Exception('Database connection failed.');
    }

    foreach (frm_v2_pdo_options() as $attribute => $value) {
        $pdo->setAttribute($attribute, $value);
    }

    $connections[$databaseName] = $pdo;
    return $pdo;
}

function frm_v2_pdo_options()
{
    return array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    );
}

function frm_v2_database_log($message, $context)
{
    if (function_exists('frm_v2_log_error')) {
        frm_v2_log_error($message, $context);
        return;
    }

    error_log($message);
}
