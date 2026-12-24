<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }

function frm_v2_programme_application($pdo, $owner, $siri)
{
    $stmt = $pdo->prepare('SELECT b.*, s.sesi_intake, s.nama_intake
        FROM iform_bio b INNER JOIN siri_mohon s ON s.sesi_intake = SUBSTR(b.sirimohon, 2, 3)
        WHERE b.id_mohon = :owner AND b.sirimohon = :siri LIMIT 1');
    $stmt->execute(array(':owner' => $owner, ':siri' => $siri));
    return $stmt->fetch();
}

function frm_v2_programme_choices($pdo, $owner, $siri)
{
    $stmt = $pdo->prepare('SELECT pilihan, kod_prog FROM prog_mohon
        WHERE id_mohon = :owner AND siri_mohon = :siri ORDER BY pilihan');
    $stmt->execute(array(':owner' => $owner, ':siri' => $siri));
    $choices = array();
    foreach ($stmt->fetchAll() as $row) { $choices[(int) $row['pilihan']] = $row['kod_prog']; }
    return $choices;
}

function frm_v2_programme_save($owner, $siri, $choices)
{
    if (!is_array($choices) || count($choices) !== 4 || array_keys($choices) !== array(1, 2, 3, 4)) {
        throw new InvalidArgumentException('Invalid programme choices.');
    }
    $pdo = frm_v2_pdo('kuin_app');
    $pdo->beginTransaction();
    try {
        // Use the same owner lock as intake selection. No number is allocated here.
        $stmt = $pdo->prepare('SELECT id_mohon FROM iform_login WHERE id_mohon = :owner FOR UPDATE');
        $stmt->execute(array(':owner' => $owner));
        if (!$stmt->fetch()) { throw new Exception('Applicant account not found.'); }
        $application = frm_v2_programme_application($pdo, $owner, $siri);
        if (!$application) { throw new Exception('Select an intake first.'); }
        $intake = frm_v2_intake_get_siri_for_update($pdo, $application['sesi_intake']);
        $today = date('Y-m-d');
        if (!$intake || (string) $intake['aktif'] !== '1' || $today < substr($intake['tarikh_mula'], 0, 10) || $today > substr($intake['tarikh_tamat'], 0, 10)) {
            throw new Exception('Intake is no longer open.');
        }
        $offered = array_map(function ($row) { return (string) $row['kod_prog']; }, frm_v2_intake_programmes($application['sesi_intake']));
        $used = array();
        $gap = false;
        foreach ($choices as $rank => $code) {
            if (!is_string($code)) { throw new InvalidArgumentException('Invalid programme.'); }
            if ($code === '') {
                if ($rank === 1) { throw new InvalidArgumentException('First choice is required.'); }
                $gap = true;
                continue;
            }
            if ($gap || !in_array($code, $offered, true) || in_array($code, $used, true)) {
                throw new InvalidArgumentException('Invalid or duplicate programme choice.');
            }
            $used[] = $code;
        }
        $existing = frm_v2_programme_choices($pdo, $owner, $siri);
        foreach ($choices as $rank => $code) {
            $params = array(':owner' => $owner, ':siri' => $siri, ':rank' => $rank);
            if ($code === '') {
                $stmt = $pdo->prepare('DELETE FROM prog_mohon WHERE id_mohon = :owner AND siri_mohon = :siri AND pilihan = :rank');
            } elseif (isset($existing[$rank])) {
                $stmt = $pdo->prepare('UPDATE prog_mohon SET kod_prog = :programme WHERE id_mohon = :owner AND siri_mohon = :siri AND pilihan = :rank');
                $params[':programme'] = $code;
            } else {
                $stmt = $pdo->prepare('INSERT INTO prog_mohon (id_mohon, siri_mohon, kod_prog, pilihan) VALUES (:owner, :siri, :programme, :rank)');
                $params[':programme'] = $code;
            }
            $stmt->execute($params);
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function frm_v2_programme_handler($handler, $route)
{
    $owner = $_SESSION['id_mohon'];
    $siri = isset($_SESSION['siri_mohon']) ? $_SESSION['siri_mohon'] : '';
    // A posted number identifies the displayed form; ownership is always rechecked.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['siri_mohon']) && is_string($_POST['siri_mohon'])) {
        $siri = $_POST['siri_mohon'];
    }
    $data = array('error' => '', 'application' => null, 'programmes' => array(), 'choices' => array());
    try {
        $pdo = frm_v2_pdo('kuin_app');
        $application = frm_v2_programme_application($pdo, $owner, $siri);
        if (!$application && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $siri = frm_v2_intake_latest_sirimohon($owner);
            $application = frm_v2_programme_application($pdo, $owner, $siri);
        }
        if (!$application) { frm_v2_response_redirect('index.php?route=intake'); }
        $data['application'] = $application;
        $data['programmes'] = frm_v2_intake_programmes($application['sesi_intake']);
        $data['choices'] = frm_v2_programme_choices($pdo, $owner, $siri);
        // Public catalogue selection is a suggestion only; it does not save a programme.
        if (empty($data['choices'][1]) && isset($_SESSION['pending_application']['intake'], $_SESSION['pending_application']['programme']) &&
            (string) $_SESSION['pending_application']['intake'] === (string) $application['sesi_intake']) {
            $data['choices'][1] = $_SESSION['pending_application']['programme'];
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data['choices'] = array();
            for ($rank = 1; $rank <= 4; $rank++) {
                $data['choices'][$rank] = isset($_POST['choices'][$rank]) ? $_POST['choices'][$rank] : '';
            }
            if (!frm_v2_csrf_verify()) {
                $data['error'] = frm_v2_t('Invalid request token. Please try again.');
            } else {
                frm_v2_programme_save($owner, $siri, $data['choices']);
                $_SESSION['siri_mohon'] = $siri;
                unset($_SESSION['pending_application']);
                if (isset($_POST['saveAndNext'])) {
                    frm_v2_response_redirect('index.php?route=education');
                }
                frm_v2_response_redirect('index.php?route=programme&saved=1');
            }
        }
    } catch (Exception $e) {
        frm_v2_log_error('Programme selection failed.', array('id_mohon' => $owner, 'error' => $e->getMessage()));
        $data['error'] = frm_v2_language() === 'en'
            ? 'Unable to save or load choices. Choose different programmes in order, starting with choice 1, and check that your intake is still open.'
            : 'Pilihan tidak dapat disimpan atau dimuatkan. Pilih program berbeza mengikut turutan bermula pilihan 1 dan pastikan sesi kemasukan masih dibuka.';
    }
    frm_v2_response_view('programme/index', $data);
}
