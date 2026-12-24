<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Whitelisted route table for the v2 module.
 *
 * Old module routing used index.php?page=... and viewer/utils.php includes.
 * In v2, every allowed route is explicitly listed here. During migration,
 * old page values can be mapped into these route names without dynamic includes.
 */
function frm_v2_routes()
{
    return array(
        'home' => array(
            'title' => 'Bachelor Programme Application System v2',
            'view' => 'welcome/index',
            'handler' => 'frm_v2_welcome_handler',
            'auth' => false,
            'old_pages' => array('', 'default')
        ),
        'login' => array(
            'title' => 'Login',
            'view' => 'auth/login',
            'handler' => 'frm_v2_login_handler',
            'auth' => false,
            'old_pages' => array('login')
        ),
        'dashboard' => array(
            'title' => 'Dashboard',
            'view' => 'dashboard/home',
            'handler' => 'frm_v2_dashboard_handler',
            'auth' => true,
            'old_pages' => array('success', 'utama')
        ),
        'history' => array(
            'title' => 'Application History',
            'handler' => 'frm_v2_history_handler',
            'auth' => true,
            'old_pages' => array()
        ),
        'success' => array(
            'title' => 'Dashboard',
            'view' => 'dashboard/home',
            'handler' => 'frm_v2_dashboard_handler',
            'auth' => true,
            'alias_to' => 'dashboard',
            'old_pages' => array()
        ),
        'register' => array(
            'title' => 'Register',
            'view' => 'auth/register',
            'handler' => 'frm_v2_register_handler',
            'auth' => false,
            'old_pages' => array('reg')
        ),
        'survey' => array(
            'title' => 'Survey',
            'view' => 'layouts/base',
            'auth' => true,
            'old_pages' => array('survey')
        ),
        'intake' => array(
            'title' => 'Intake Selection',
            'view' => 'intake/index',
            'handler' => 'frm_v2_intake_handler',
            'auth' => true,
            'old_pages' => array('pilih_intake', 'regintake')
        ),
        'biodata' => array(
            'title' => 'Biodata',
            'view' => 'layouts/base',
            'auth' => true,
            'old_pages' => array('1')
        ),
        'programme' => array(
            'title' => 'Programme Choice',
            'handler' => 'frm_v2_programme_handler',
            'auth' => true,
            'old_pages' => array('prog')
        ),
        'education' => array(
            'title' => 'Education',
            'handler' => 'frm_v2_education_flow_handler',
            'auth' => true,
            'old_pages' => array('edu_norm', 'edu_med', 'rslt_sem')
        ),
        'language' => array(
            'title' => 'Language',
            'view' => 'layouts/base',
            'auth' => true,
            'old_pages' => array('med_lang')
        ),
        'attachment' => array(
            'title' => 'Attachment',
            'view' => 'layouts/base',
            'auth' => true,
            'old_pages' => array('4', 'upload_doc', 'view_doc', 'download_doc')
        ),
        'declaration' => array(
            'title' => 'Declaration',
            'view' => 'layouts/base',
            'auth' => true,
            'old_pages' => array('5')
        ),
        'status' => array(
            'title' => 'Application Status',
            'view' => 'layouts/base',
            'auth' => true,
            'old_pages' => array('8', 'check', 'check_admin', 'check_daf', 'check_daf_ppa', 'semak_kpb')
        ),
        'offer' => array(
            'title' => 'Offer Acceptance',
            'view' => 'layouts/base',
            'auth' => true,
            'old_pages' => array('conf_reg', 'conf_reg_admin', 'off_let')
        ),
        'logout' => array(
            'title' => 'Logout',
            'handler' => 'frm_v2_logout_handler',
            'auth' => false,
            'old_pages' => array('logout')
        )
    );
}

function frm_v2_current_route()
{
    $route = '';

    if (isset($_GET['route'])) {
        $route = trim((string) $_GET['route']);
    } elseif (isset($_GET['page'])) {
        $route = frm_v2_route_from_old_page((string) $_GET['page']);
    }

    if ($route === '') {
        return 'home';
    }

    $route = strtolower($route);
    $route = preg_replace('/[^a-z0-9_\-\/]/', '', $route);

    return $route;
}

function frm_v2_route_from_old_page($page)
{
    $routes = frm_v2_routes();

    foreach ($routes as $routeName => $routeConfig) {
        if (!isset($routeConfig['old_pages'])) {
            continue;
        }

        foreach ($routeConfig['old_pages'] as $oldPage) {
            if ((string) $oldPage === (string) $page) {
                return $routeName;
            }
        }
    }

    return '__not_found__';
}
