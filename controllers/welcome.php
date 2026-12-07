<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }

function frm_v2_welcome_value($source, $key, $default = '')
{
    return isset($source[$key]) && is_string($source[$key]) ? $source[$key] : $default;
}

function frm_v2_welcome_catalogue($category)
{
    $pdo = frm_v2_pdo('kuin_app');
    $sql = 'SELECT DISTINCT s.sesi_intake, s.nama_intake, s.tarikh_tamat,
                   p.kod_prog, p.namaprog_bm, p.namaprog_eng
            FROM siri_mohon s
            JOIN prog_intake pi ON pi.intake = s.sesi_intake
            JOIN kuinsql._program p ON p.kod_prog = pi.kod_prog
            WHERE s.aktif = 1 AND pi.aktif = 1
              AND :today_start >= s.tarikh_mula AND :today_end <= s.tarikh_tamat
              AND p.kod_tahap IN (2,4)';
    $params = array(':today_start' => date('Y-m-d'), ':today_end' => date('Y-m-d'));
    if ($category === 'medic' || $category === 'local') {
        $sql .= $category === 'medic' ? ' AND p.kod_prog = :medic' : ' AND p.kod_prog <> :medic';
        $params[':medic'] = 'ISMPB';
    }
    $stmt = $pdo->prepare($sql . ' ORDER BY s.sesi_intake, p.namaprog_bm');
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function frm_v2_welcome_handler($handler, $route)
{
    $lang = frm_v2_welcome_value($_GET, 'lang', frm_v2_session_get('welcome_lang', 'bm'));
    $lang = $lang === 'en' ? 'en' : 'bm';
    $_SESSION['welcome_lang'] = $lang;
    $step = frm_v2_welcome_value($_GET, 'step', 'home');
    $category = frm_v2_welcome_value($_GET, 'category');
    $by = frm_v2_welcome_value($_GET, 'by');
    $intake = frm_v2_welcome_value($_GET, 'intake');
    $programme = frm_v2_welcome_value($_GET, 'programme');
    $rows = array(); $selected = null; $error = false;
    if (!in_array($step, array('home','citizenship','local','method','catalogue','apply'), true)) { $step = 'home'; }
    if (in_array($step, array('method','catalogue','apply'), true) && !in_array($category, array('local','medic','international'), true)) { $step = 'citizenship'; }
    if ($step === 'catalogue' && !in_array($by, array('intake','programme'), true)) { $step = 'method'; }
    if ($step === 'catalogue' || $step === 'apply') {
        if ($step === 'apply') { unset($_SESSION['pending_application']); }
        try {
            $rows = frm_v2_welcome_catalogue($category);
            foreach ($rows as $row) {
                if ($row['sesi_intake'] === $intake && $row['kod_prog'] === $programme) { $selected = $row; break; }
            }
            if ($step === 'apply' && $selected) {
                $_SESSION['pending_application'] = array('category' => $category, 'intake' => $intake, 'programme' => $programme);
            }
        } catch (Exception $e) {
            frm_v2_log_error('Welcome catalogue unavailable.', array());
            $error = true;
        }
    }
    frm_v2_response_view('welcome/index', compact('lang','step','category','by','intake','programme','rows','selected','error'));
}

/** Resolve saved navigation choices against the currently open catalogue. */
function frm_v2_pending_selection()
{
    if (empty($_SESSION['pending_application']) || !is_array($_SESSION['pending_application'])) { return null; }
    $pending = $_SESSION['pending_application'];
    if (!isset($pending['category'], $pending['intake'], $pending['programme']) ||
        !in_array($pending['category'], array('local', 'medic', 'international'), true)) { return false; }
    foreach (frm_v2_welcome_catalogue($pending['category']) as $row) {
        if ((string) $row['sesi_intake'] === (string) $pending['intake'] &&
            (string) $row['kod_prog'] === (string) $pending['programme']) { return $row; }
    }
    return false;
}
