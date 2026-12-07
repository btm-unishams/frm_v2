<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_dashboard_handler($handler, $route)
{
    $data = array(
        'title' => isset($handler['title']) ? $handler['title'] : 'Dashboard',
        'route' => $route,
        'login_id' => isset($_SESSION['user']) ? $_SESSION['user'] : '',
        'id_mohon' => isset($_SESSION['id_mohon']) ? $_SESSION['id_mohon'] : '',
        'applicant_name' => isset($_SESSION['applicant_name']) ? $_SESSION['applicant_name'] : ''
    );

    if ($data['applicant_name'] === '' && $data['id_mohon'] !== '') {
        $data['applicant_name'] = frm_v2_dashboard_fetch_applicant_name($data['id_mohon']);

        if ($data['applicant_name'] !== '') {
            $_SESSION['applicant_name'] = $data['applicant_name'];
        }
    }

    $data['pending_selection'] = null;
    try {
        $data['pending_selection'] = frm_v2_pending_selection();
    } catch (Exception $e) {
        $data['pending_selection'] = false;
        frm_v2_log_error('Pending application lookup failed.', array('error' => $e->getMessage()));
    }
    frm_v2_response_view('dashboard/home', $data);
}

function frm_v2_history_handler($handler, $route)
{
    $applications = array();
    $error = false;
    try {
        $applications = frm_v2_history_records($_SESSION['id_mohon']);
    } catch (Exception $e) {
        $error = true;
        frm_v2_log_error('Application history lookup failed.', array('error'=>$e->getMessage()));
    }
    frm_v2_response_view('dashboard/history', array('applications'=>$applications, 'error'=>$error));
}

function frm_v2_history_records($owner)
{
    $pdo = frm_v2_pdo('kuin_app');
    // Owner comes exclusively from the authenticated session, never from the URL.
    $stmt = $pdo->prepare('SELECT DISTINCT b.sirimohon, b.dt_add, b.status_mohon, s.nama_intake
        FROM iform_bio b LEFT JOIN siri_mohon s ON s.sesi_intake = SUBSTRING(b.sirimohon, 2, 3)
        WHERE b.id_mohon = :owner ORDER BY b.dt_add DESC, b.sirimohon DESC');
    $stmt->execute(array(':owner'=>$owner));
    $records = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT pm.siri_mohon, pm.pilihan, pm.kod_prog, p.namaprog_bm, p.namaprog_eng
        FROM prog_mohon pm LEFT JOIN kuinsql._program p ON p.kod_prog = pm.kod_prog
        WHERE pm.id_mohon = :owner ORDER BY pm.pilihan, pm.id_daftar');
    $stmt->execute(array(':owner'=>$owner));
    $programmes = array();
    foreach ($stmt->fetchAll() as $programme) { $programmes[$programme['siri_mohon']][] = $programme; }
    foreach ($records as $index=>$record) {
        $records[$index]['programmes'] = isset($programmes[$record['sirimohon']]) ? $programmes[$record['sirimohon']] : array();
    }
    return $records;
}

function frm_v2_dashboard_fetch_applicant_name($idMohon)
{
    try {
        $pdo = frm_v2_pdo('kuin_app');
        $stmt = $pdo->prepare(
            'SELECT name
             FROM iform_bio
             WHERE id_mohon = :id_mohon
             ORDER BY aktif DESC, dt_add DESC
             LIMIT 1'
        );

        $stmt->execute(array(
            ':id_mohon' => $idMohon
        ));

        $row = $stmt->fetch();

        if ($row && isset($row['name'])) {
            return $row['name'];
        }
    } catch (Exception $e) {
        frm_v2_log_error('Dashboard applicant lookup failed.', array(
            'id_mohon' => $idMohon,
            'error' => $e->getMessage()
        ));
    }

    return '';
}

function frm_v2_logout_handler($handler, $route)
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

    if (session_id() !== '') {
        session_destroy();
    }

    frm_v2_response_redirect('index.php?route=login');
}
