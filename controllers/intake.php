<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_intake_handler($handler, $route)
{
    $data = frm_v2_intake_default_data($handler, $route);

    try {
        $idMohon = isset($_SESSION['id_mohon']) ? $_SESSION['id_mohon'] : '';

        if ($idMohon === '') {
            frm_v2_response_redirect('index.php?route=login');
        }

        if (isset($_GET['sirimohon'])) {
            $_SESSION['siri_mohon'] = (string) $_GET['sirimohon'];
        }

        if (!isset($_SESSION['siri_mohon']) || $_SESSION['siri_mohon'] === '') {
            $_SESSION['siri_mohon'] = frm_v2_intake_latest_sirimohon($idMohon);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!frm_v2_csrf_verify()) {
                $data['error'] = frm_v2_t('Invalid request token. Please try again.');
            } elseif (isset($_POST['declineSelection'])) {
                unset($_SESSION['pending_application']);
                frm_v2_response_redirect('index.php?route=intake');
            } elseif (isset($_POST['confirmSelection']) || isset($_POST['chooseProgramme'])) {
                $pending = isset($_SESSION['pending_application']) ? $_SESSION['pending_application'] : array();
                $intake = isset($_POST['confirmSelection']) ? (isset($pending['intake']) ? $pending['intake'] : '') : (isset($_POST['sesi_intake']) && is_string($_POST['sesi_intake']) ? $_POST['sesi_intake'] : '');
                $programme = isset($_POST['confirmSelection']) ? (isset($pending['programme']) ? $pending['programme'] : '') : (isset($_POST['kod_prog']) && is_string($_POST['kod_prog']) ? $_POST['kod_prog'] : '');
                frm_v2_intake_confirm_programme($idMohon, $intake, $programme);
                unset($_SESSION['pending_application']);
                frm_v2_response_redirect('index.php?route=dashboard&application_saved=1');
            }
        }

        if (isset($_GET['applied'])) {
            $data['message'] = frm_v2_t('Intake selection updated successfully.');
        }

        $data = frm_v2_intake_build_page($data, $idMohon);
        $data['pending_selection'] = frm_v2_pending_selection();
    } catch (Exception $e) {
        frm_v2_log_error('Intake selection failed.', array(
            'id_mohon' => isset($_SESSION['id_mohon']) ? $_SESSION['id_mohon'] : '',
            'error' => $e->getMessage()
        ));
        $data['error'] = frm_v2_t('Intake information could not be loaded. Please try again later.');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data['error'] = frm_v2_language() === 'en' ? 'The selection could not be saved. It may be closed, or your application already has an assigned intake. Please review your application or contact the administrator.' : 'Pilihan tidak dapat disimpan. Pengambilan mungkin telah ditutup atau permohonan anda sudah mempunyai sesi kemasukan. Sila semak permohonan atau hubungi pentadbir.';
        }
        try {
            $data = frm_v2_intake_build_page($data, $idMohon);
            $data['pending_selection'] = frm_v2_pending_selection();
        } catch (Exception $ignored) { }
    }

    frm_v2_response_view('intake/index', $data);
}

/** Assign intake and first programme choice atomically, using the logged-in owner. */
function frm_v2_intake_confirm_programme($idMohon, $intake, $programme)
{
    if (!is_string($intake) || !is_string($programme) || $intake === '' || $programme === '') {
        throw new Exception('Missing programme or intake.');
    }
    $pdo = frm_v2_pdo('kuin_app');
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT sirimohon FROM iform_bio WHERE id_mohon = :owner ORDER BY dt_add DESC LIMIT 1 FOR UPDATE');
        $stmt->execute(array(':owner' => $idMohon));
        $bio = $stmt->fetch();
        if (!$bio) { throw new Exception('Applicant record not found.'); }
        $oldSiri = (string) $bio['sirimohon'];
        // A repeated submission must not allocate another number or insert another choice.
        if ($oldSiri !== '' && substr($oldSiri, 0, 3) !== 'NEW') {
            $stmt = $pdo->prepare('SELECT 1 FROM prog_mohon WHERE id_mohon = :owner AND siri_mohon = :siri AND kod_prog = :programme AND pilihan = 1 LIMIT 1');
            $stmt->execute(array(':owner'=>$idMohon, ':siri'=>$oldSiri, ':programme'=>$programme));
            if (frm_v2_intake_is_current_intake($oldSiri, $intake) && $stmt->fetch()) {
                $pdo->commit();
                $_SESSION['siri_mohon'] = $oldSiri;
                return;
            }
            throw new Exception('Applicant already has an assigned intake.');
        }
        $siri = frm_v2_intake_get_siri_for_update($pdo, $intake);
        $today = date('Y-m-d');
        if (!$siri || (string) $siri['aktif'] !== '1' || $today < substr($siri['tarikh_mula'], 0, 10) || $today > substr($siri['tarikh_tamat'], 0, 10)) {
            throw new Exception('Intake is no longer open.');
        }
        $stmt = $pdo->prepare('SELECT pi.kod_prog FROM prog_intake pi INNER JOIN kuinsql._program p ON p.kod_prog = pi.kod_prog WHERE pi.intake = :intake AND pi.kod_prog = :programme AND pi.aktif = 1 AND p.kod_tahap IN (2,4) LIMIT 1');
        $stmt->execute(array(':intake'=>$intake, ':programme'=>$programme));
        if (!$stmt->fetch()) { throw new Exception('Programme is not offered in this intake.'); }
        $newSiri = $siri['huruf'] . $siri['sesi_intake'] . $siri['no_siri'];
        $stmt = $pdo->prepare('SELECT 1 FROM iform_bio WHERE sirimohon = :siri LIMIT 1');
        $stmt->execute(array(':siri'=>$newSiri));
        if ($stmt->fetch()) { throw new Exception('Application number already used.'); }
        $stmt = $pdo->prepare('UPDATE iform_bio SET sirimohon = :new_siri WHERE id_mohon = :owner AND sirimohon = :old_siri');
        $stmt->execute(array(':new_siri'=>$newSiri, ':owner'=>$idMohon, ':old_siri'=>$oldSiri));
        if ($stmt->rowCount() !== 1) { throw new Exception('Ambiguous applicant record.'); }
        $stmt = $pdo->prepare('INSERT INTO prog_mohon (id_mohon, siri_mohon, kod_prog, pilihan) VALUES (:owner, :siri, :programme, 1)');
        $stmt->execute(array(':owner'=>$idMohon, ':siri'=>$newSiri, ':programme'=>$programme));
        frm_v2_intake_increment_siri($pdo, $intake);
        if (!empty($_SESSION['user_agent'])) { frm_v2_intake_update_agent($pdo, $_SESSION['user_agent'], $newSiri); }
        $pdo->commit();
        $_SESSION['siri_mohon'] = $newSiri;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function frm_v2_intake_default_data($handler, $route)
{
    return array(
        'title' => isset($handler['title']) ? $handler['title'] : 'Intake Selection',
        'route' => $route,
        'id_mohon' => isset($_SESSION['id_mohon']) ? $_SESSION['id_mohon'] : '',
        'siri_mohon' => isset($_SESSION['siri_mohon']) ? $_SESSION['siri_mohon'] : '',
        'allow_apply' => false,
        'intakes' => array(),
        'message' => '',
        'error' => ''
    );
}

function frm_v2_intake_build_page($data, $idMohon)
{
    $sirimohon = isset($_SESSION['siri_mohon']) ? $_SESSION['siri_mohon'] : '';
    $today = date('Y-m-d');

    $allowApply = frm_v2_intake_allow_apply($sirimohon, $today);
    $intakes = frm_v2_intake_open_intakes($today);

    foreach ($intakes as $index => $intake) {
        $programmes = frm_v2_intake_programmes($intake['sesi_intake']);
        $onApp = $allowApply;

        if ($allowApply && count($programmes) === 0) {
            $onApp = false;
        }

        $intakes[$index]['programmes'] = $programmes;
        $intakes[$index]['on_app'] = $onApp;
        $intakes[$index]['applied'] = frm_v2_intake_is_current_intake($sirimohon, $intake['sesi_intake']);
    }

    $data['id_mohon'] = $idMohon;
    $data['siri_mohon'] = $sirimohon;
    $data['allow_apply'] = $allowApply;
    $data['intakes'] = $intakes;

    return $data;
}

function frm_v2_intake_allow_apply($sirimohon, $today)
{
    if ($sirimohon === '') {
        return true;
    }

    if (substr($sirimohon, 0, 3) === 'NEW') {
        return true;
    }

    /*
     * v2 business rule:
     * Applicants can assign one intake only. Once sirimohon is no longer NEW_*,
     * any intake change must be handled by admin to avoid duplicate offers and
     * unstable intake statistics.
     */
    return false;
}

function frm_v2_intake_open_intakes($today)
{
    $pdo = frm_v2_pdo('kuin_app');
    $stmt = $pdo->prepare(
        'SELECT *
         FROM siri_mohon
         WHERE aktif = :aktif
         AND :today_start >= tarikh_mula
         AND :today_end <= tarikh_tamat
         ORDER BY tarikh_mula, sesi_intake'
    );
    $stmt->execute(array(
        ':aktif' => '1',
        ':today_start' => $today,
        ':today_end' => $today
    ));

    return $stmt->fetchAll();
}

function frm_v2_intake_programmes($sesiIntake)
{
    $pdo = frm_v2_pdo('kuin_app');
    $stmt = $pdo->prepare(
        'SELECT pgi.kod_prog, pg.namaprog_bm, pg.namaprog_eng
         FROM prog_intake pgi
         INNER JOIN kuinsql._program pg ON pg.kod_prog = pgi.kod_prog
         WHERE pgi.intake = :intake
         AND pgi.aktif = 1
         AND pg.kod_tahap IN (:level_diploma, :level_degree)
         ORDER BY pg.namaprog_bm'
    );
    $stmt->execute(array(
        ':intake' => $sesiIntake,
        ':level_diploma' => '2',
        ':level_degree' => '4'
    ));

    return $stmt->fetchAll();
}

function frm_v2_intake_is_current_intake($sirimohon, $sesiIntake)
{
    if ($sirimohon === '') {
        return false;
    }

    return substr($sirimohon, 1, 3) === (string) $sesiIntake;
}

function frm_v2_intake_apply($idMohon)
{
    $sesiIntake = isset($_POST['sesi_intake']) ? trim((string) $_POST['sesi_intake']) : '';
    $sirimohonTemp = isset($_POST['siri_mohon']) ? trim((string) $_POST['siri_mohon']) : '';

    if ($sesiIntake === '') {
        throw new Exception('Missing intake.');
    }

    if ($sirimohonTemp === '') {
        $sirimohonTemp = isset($_SESSION['siri_mohon']) ? $_SESSION['siri_mohon'] : '';
    }

    $pdo = frm_v2_pdo('kuin_app');
    $pdo->beginTransaction();

    try {
        if ($sirimohonTemp !== '' && substr($sirimohonTemp, 0, 3) !== 'NEW') {
            throw new Exception('Applicant already has an assigned intake. Admin action is required to change intake.');
        }

        $siri = frm_v2_intake_get_siri_for_update($pdo, $sesiIntake);

        if (!$siri) {
            throw new Exception('Selected intake was not found.');
        }

        $newSirimohon = $siri['huruf'] . $siri['sesi_intake'] . $siri['no_siri'];
        $checkSiriIntake = $siri['huruf'] . $siri['sesi_intake'];
        $checkSiriApp = substr($sirimohonTemp, 0, 4);

        if ($checkSiriApp !== $checkSiriIntake) {
            frm_v2_intake_increment_siri($pdo, $siri['sesi_intake']);
            $_SESSION['siri_mohon'] = $newSirimohon;

            frm_v2_intake_update_new_bio($pdo, $newSirimohon, $sirimohonTemp);

            if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== '') {
                frm_v2_intake_update_agent($pdo, $_SESSION['user_agent'], $_SESSION['siri_mohon']);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

function frm_v2_intake_get_siri_for_update($pdo, $sesiIntake)
{
    $stmt = $pdo->prepare(
        'SELECT *
         FROM siri_mohon
         WHERE sesi_intake = :sesi_intake
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute(array(':sesi_intake' => $sesiIntake));
    $row = $stmt->fetch();

    return $row ? $row : false;
}

function frm_v2_intake_increment_siri($pdo, $sesiIntake)
{
    $stmt = $pdo->prepare(
        'UPDATE siri_mohon
         SET no_siri = no_siri + 1
         WHERE sesi_intake = :sesi_intake'
    );
    $stmt->execute(array(':sesi_intake' => $sesiIntake));
}

function frm_v2_intake_update_new_bio($pdo, $newSirimohon, $oldSirimohon)
{
    $stmt = $pdo->prepare(
        'UPDATE iform_bio
         SET sirimohon = :new_sirimohon
         WHERE sirimohon = :old_sirimohon'
    );
    $stmt->execute(array(
        ':new_sirimohon' => $newSirimohon,
        ':old_sirimohon' => $oldSirimohon
    ));
}

function frm_v2_intake_find_existing_application($pdo, $idMohon, $checkSiriIntake)
{
    $stmt = $pdo->prepare(
        'SELECT SUBSTR(sirimohon, 1, 4) AS intake, sirimohon
         FROM iform_bio
         WHERE id_mohon = :id_mohon
         AND SUBSTR(sirimohon, 1, 4) = :check_siri
         ORDER BY dt_add DESC
         LIMIT 1'
    );
    $stmt->execute(array(
        ':id_mohon' => $idMohon,
        ':check_siri' => $checkSiriIntake
    ));
    $row = $stmt->fetch();

    return $row ? $row : false;
}

function frm_v2_intake_latest_bio($pdo, $idMohon)
{
    $stmt = $pdo->prepare(
        'SELECT *
         FROM iform_bio
         WHERE id_mohon = :id_mohon
         ORDER BY dt_add DESC
         LIMIT 1'
    );
    $stmt->execute(array(':id_mohon' => $idMohon));
    $row = $stmt->fetch();

    return $row ? $row : false;
}

function frm_v2_intake_latest_sirimohon($idMohon)
{
    $pdo = frm_v2_pdo('kuin_app');
    $bio = frm_v2_intake_latest_bio($pdo, $idMohon);

    if ($bio && isset($bio['sirimohon'])) {
        return $bio['sirimohon'];
    }

    return '';
}

function frm_v2_intake_clone_bio($pdo, $newSirimohon, $idMohon, $sourceBio)
{
    $columns = array(
        'sirimohon', 'id_mohon', 'ic', 'name', 'mobile', 'phone', 'fax',
        'p_add1', 'p_add2', 'p_town', 'p_state', 'p_country', 'p_postcode',
        's_add1', 's_add2', 's_town', 's_state', 's_postcode', 's_country',
        'bstate', 'dob', 'nationality', 'countrycitizen', 'gender', 'race',
        'religion', 'disability', 'marital', 'email', 'bumi', 'user_add', 'dt_add'
    );

    $placeholders = array();
    foreach ($columns as $column) {
        $placeholders[] = ':' . $column;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO iform_bio (' . implode(', ', $columns) . ')
         VALUES (' . implode(', ', $placeholders) . ')'
    );

    $params = array(
        ':sirimohon' => $newSirimohon,
        ':id_mohon' => $idMohon,
        ':user_add' => isset($_SESSION['user']) ? $_SESSION['user'] : '',
        ':dt_add' => date('Y-m-d H:i:s')
    );

    foreach ($columns as $column) {
        $key = ':' . $column;
        if (!isset($params[$key])) {
            $params[$key] = isset($sourceBio[$column]) ? $sourceBio[$column] : '';
        }
    }

    $stmt->execute($params);
}

function frm_v2_intake_update_agent($pdo, $userAgent, $sirimohon)
{
    $stmt = $pdo->prepare(
        'UPDATE iform_bio
         SET agent_id = :agent_id
         WHERE sirimohon = :sirimohon'
    );
    $stmt->execute(array(
        ':agent_id' => $userAgent,
        ':sirimohon' => $sirimohon
    ));
}
