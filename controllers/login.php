<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_login_handler($handler, $route)
{
    $_SESSION['active_frm'] = 1;

    if (isset($_GET['reset'])) {
        frm_v2_login_reset();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && frm_v2_is_logged_in()) {
        frm_v2_response_redirect(!empty($_SESSION['pending_application']) ? 'index.php?route=intake' : 'index.php?route=dashboard');
        return;
    }

    $data = frm_v2_login_default_data($handler, $route);

    if (isset($_GET['newuser'])) {
        $_SESSION['new'] = 1;
        $data['user'] = (string) $_GET['newuser'];
    } else {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['new'] = 0;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = frm_v2_login_process_post($data);
    }

    frm_v2_response_view('auth/login', $data);
}

function frm_v2_login_default_data($handler, $route)
{
    return array(
        'title' => isset($handler['title']) ? $handler['title'] : 'Login',
        'route' => $route,
        'err' => '',
        'user' => '',
        'name' => '',
        'ic' => '',
        'logged_in' => frm_v2_is_logged_in()
    );
}

function frm_v2_login_process_post($data)
{
    if (!frm_v2_csrf_verify()) {
        $data['err'] = frm_v2_t('Invalid request token. Please try again.');
        return $data;
    }

    $user = isset($_POST['txtID']) ? trim((string) $_POST['txtID']) : '';
    $password = isset($_POST['txtPwd']) ? (string) $_POST['txtPwd'] : '';
    $txtnew = isset($_POST['txtnew']) ? (string) $_POST['txtnew'] : '0';

    $_SESSION['new'] = ($txtnew === '1') ? 1 : 0;
    $data['user'] = $user;

    $errors = frm_v2_validate_required(array(
        'txtID' => $user,
        'txtPwd' => $password
    ), array(
        'txtID' => 'Login ID',
        'txtPwd' => 'Password'
    ));

    if (count($errors) > 0) {
        $data['err'] = implode(' ', $errors);
        return $data;
    }

    try {
        $login = frm_v2_login_find_user($user, $password);

        if (!$login) {
            $data['err'] = frm_v2_t('Invalid Login ID or password. Please try again!');
            return $data;
        }

        $_SESSION['user'] = $user;
        $_SESSION['id_mohon'] = $login['id_mohon'];
        unset($_SESSION['siri_mohon'], $_SESSION['applicant_name'], $_SESSION['applicant_ic']);

        frm_v2_regenerate_session();

        if ($txtnew === '1') {
            /*
             * Old login.php sends new users to ?page=survey.
             * v2 survey is not migrated yet, so keep the login successful
             * and land on dashboard until the survey phase is implemented.
             */
            frm_v2_response_redirect(!empty($_SESSION['pending_application']) ? 'index.php?route=intake' : 'index.php?route=dashboard');
        }

        $surveyData = frm_v2_login_survey_status($login['id_mohon']);

        if (isset($surveyData['name'])) {
            $_SESSION['applicant_name'] = $surveyData['name'];
        }

        if (isset($surveyData['ic'])) {
            $_SESSION['applicant_ic'] = $surveyData['ic'];
        }

        if (isset($surveyData['survey']) && (string) $surveyData['survey'] === '1') {
            frm_v2_response_redirect(!empty($_SESSION['pending_application']) ? 'index.php?route=intake' : 'index.php?route=dashboard');
        }

        /*
         * Old login.php sends existing users without survey=1 to ?page=survey.
         * Route to dashboard temporarily because v2 survey is not built yet.
         */
        frm_v2_response_redirect(!empty($_SESSION['pending_application']) ? 'index.php?route=intake' : 'index.php?route=dashboard');
    } catch (Exception $e) {
        frm_v2_log_error('Login processing failed.', array(
            'user' => $user,
            'error' => $e->getMessage()
        ));

        $data['err'] = frm_v2_t('Login could not be completed. Please try again later.');
        return $data;
    }
}

function frm_v2_login_find_user($user, $password)
{
    $pdo = frm_v2_pdo('kuin_app');
    $stmt = $pdo->prepare(
        'SELECT id_mohon, id_pengguna, kt_laluan, aktif
         FROM iform_login
         WHERE id_pengguna = :user
         AND kt_laluan = :password
         AND aktif = :active
         LIMIT 1'
    );

    $stmt->execute(array(
        ':user' => $user,
        ':password' => $password,
        ':active' => '1'
    ));

    $row = $stmt->fetch();

    if (!$row) {
        return false;
    }

    return $row;
}

function frm_v2_login_survey_status($idMohon)
{
    $pdo = frm_v2_pdo('kuin_app');
    $stmt = $pdo->prepare(
        'SELECT name, ic, survey
         FROM iform_bio
         WHERE id_mohon = :id_mohon
         LIMIT 1'
    );

    $stmt->execute(array(
        ':id_mohon' => $idMohon
    ));

    $row = $stmt->fetch();

    if (!$row) {
        return array();
    }

    return $row;
}

function frm_v2_login_load_profile($data)
{
    $user = isset($_SESSION['user']) ? $_SESSION['user'] : '';

    if ($user === '') {
        return $data;
    }

    try {
        $pdo = frm_v2_pdo('kuin_app');
        $stmt = $pdo->prepare(
            'SELECT l.id_pengguna, b.name, b.ic
             FROM iform_login l
             INNER JOIN iform_bio b ON l.id_mohon = b.id_mohon
             WHERE l.id_pengguna = :user
             LIMIT 1'
        );

        $stmt->execute(array(
            ':user' => $user
        ));

        $row = $stmt->fetch();

        $data['logged_in'] = true;
        $data['user'] = $user;

        if ($row) {
            $data['name'] = isset($row['name']) ? $row['name'] : '';
            $data['ic'] = isset($row['ic']) ? $row['ic'] : '';
        }
    } catch (Exception $e) {
        frm_v2_log_error('Login profile lookup failed.', array(
            'user' => $user,
            'error' => $e->getMessage()
        ));
        $data['err'] = frm_v2_t('Profile information could not be loaded.');
    }

    return $data;
}

function frm_v2_login_reset()
{
    $_SESSION = array();

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    frm_v2_response_redirect('index.php?route=login');
}
