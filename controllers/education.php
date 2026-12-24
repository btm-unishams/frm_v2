<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }

function frm_v2_academic_text($source, $key, $default = '')
{
    if (!isset($source[$key])) { return $default; }
    if (!is_string($source[$key])) { throw new InvalidArgumentException('Invalid field: ' . $key); }
    return trim($source[$key]);
}

function frm_v2_academic_records($pdo, $owner)
{
    // Legacy academic records belong to the applicant, and are reused across intakes.
    $stmt = $pdo->prepare('SELECT * FROM iform_edu WHERE id_mohon = :owner ORDER BY year DESC, idedu DESC');
    $stmt->execute(array(':owner' => $owner));
    return $stmt->fetchAll();
}

function frm_v2_academic_context($pdo, $owner, $siri)
{
    $application = frm_v2_programme_application($pdo, $owner, $siri);
    if (!$application) { throw new InvalidArgumentException('Pilih sesi kemasukan terlebih dahulu.'); }
    $stmt = $pdo->prepare('SELECT 1 FROM prog_mohon WHERE id_mohon = :owner AND siri_mohon = :siri AND kod_prog = :medic LIMIT 1');
    $stmt->execute(array(':owner' => $owner, ':siri' => $siri, ':medic' => 'ISMPB'));
    $application['medical'] = (bool) $stmt->fetch();
    return $application;
}

function frm_v2_academic_editable($pdo, $application)
{
    $stmt = $pdo->prepare('SELECT * FROM siri_mohon WHERE sesi_intake = :intake LIMIT 1');
    $stmt->execute(array(':intake' => $application['sesi_intake']));
    $intake = $stmt->fetch();
    $today = date('Y-m-d');
    return $intake && (string) $intake['aktif'] === '1' &&
        $today >= substr($intake['tarikh_mula'], 0, 10) && $today <= substr($intake['tarikh_tamat'], 0, 10) &&
        in_array((string) $application['status_mohon'], array('', 'INC', 'DIP', 'TRANSFER'), true);
}

function frm_v2_academic_levels($pdo)
{
    $rows = $pdo->query('SELECT * FROM kuinselect.tahap_akademik WHERE kod_app IS NOT NULL AND aktif = 1 ORDER BY posisi, tahapBM')->fetchAll();
    $levels = array();
    foreach ($rows as $row) { $levels[(string) $row['kod_app']] = $row; }
    return $levels;
}

function frm_v2_academic_categories($application)
{
    if ($application['medical']) {
        return array('sek_lower' => 'Sijil sekolah / setara', 'sek_higher' => 'Prauniversiti / setara', 'dip' => 'Diploma', 'deg' => 'Ijazah');
    }
    if ((string) $application['nationality'] === '2') { return array('INT' => 'Antarabangsa'); }
    return array('SPM' => 'SPM / SPM(V)', 'STPM' => 'STPM', 'STAM' => 'STAM', 'OTHER' => 'Pengajian tinggi');
}

function frm_v2_academic_allowed_levels($application, $category, $levels)
{
    if (!array_key_exists($category, frm_v2_academic_categories($application))) { return array(); }
    return array_filter($levels, function ($level) use ($application, $category) {
        if ($application['medical']) { return (string) $level['klasifikasi_medic'] === $category; }
        if ($category === 'INT') { return in_array($level['klasifikasi'], array('int', 'ipt'), true); }
        if ($category === 'OTHER') { return $level['klasifikasi'] === 'ipt'; }
        return (string) $level['kod_app'] === $category;
    });
}

function frm_v2_academic_subject_options($pdo, $level, $medical = false)
{
    $mapped = $medical ? $level : ($level === 'OLEVEL' ? 'SPM' : ($level === 'ALEVEL' ? 'STPM' : $level));
    $stmt = $pdo->prepare('SELECT * FROM kuinselect.iform_subjek WHERE level = :level AND aktif = 1 ORDER BY subjek_bm');
    $stmt->execute(array(':level' => $mapped));
    $rows = $stmt->fetchAll();
    if (!$rows && $medical && in_array($level, array('OLEVEL', 'ALEVEL'), true)) { return frm_v2_academic_subject_options($pdo, $level); }
    return $rows;
}

function frm_v2_academic_grades($pdo, $level, $year, $medical = false)
{
    $mapped = $medical ? $level : ($level === 'OLEVEL' ? 'SPM' : ($level === 'ALEVEL' ? 'STPM' : $level));
    $sql = 'SELECT * FROM kuinselect.iform_gred WHERE level = :level AND aktif = 1';
    $params = array(':level' => $mapped);
    if ($level === 'SPM') {
        $stmt = $pdo->prepare('SELECT kod_gred FROM kuinselect.spm_gred_year WHERE thn_mula <= :start_year AND thn_akhir >= :end_year ORDER BY thn_mula DESC LIMIT 1');
        $stmt->execute(array(':start_year' => $year, ':end_year' => $year));
        $style = $stmt->fetchColumn();
        if ($style === false) { return array(); }
        $sql .= ' AND y_gred = :style';
        $params[':style'] = $style;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    if (!$rows && $medical && in_array($level, array('OLEVEL', 'ALEVEL'), true)) { return frm_v2_academic_grades($pdo, $level, $year); }
    return $rows;
}

function frm_v2_academic_medical_certificate($application, $meta)
{
    return !empty($application['medical']) && in_array($meta['klasifikasi_medic'] ?? '', array('sek_lower', 'sek_higher'), true);
}

function frm_v2_academic_required_subjects($application, $level, $meta, $subjects)
{
    $codes = array_column($subjects, 'kodsubjek');
    if ($level === 'SPM') { return $application['medical'] ? array('SUB194', 'SUB195', 'SUB193', 'SUB54', 'SUB50', 'SUB83') : array('SUB194', 'SUB195', 'SUB193', 'SUB175'); }
    if ($application['medical'] && $level === 'STPM') { return array_intersect(array('SUB232', 'SUB236', 'SUB247', 'SUB237', 'SUB242', 'SUB234'), $codes); }
    if ($level === 'STAM' || frm_v2_academic_medical_certificate($application, $meta)) { return $codes; }
    return array();
}

function frm_v2_academic_overall_grades($level, $grades, $meta = array(), $medical = false)
{
    if ($medical && isset($meta['klasifikasi_medic'], $meta['jenis_skor']) && $meta['klasifikasi_medic'] === 'sek_higher' && $meta['jenis_skor'] === 'G') {
        return array('LP' => 'Lulus penuh', 'LS' => 'Lulus', 'G' => 'Gagal');
    }
    if ($level === 'STAM') {
        $options = array();
        foreach ($grades as $grade) {
            if (isset($grade['gredUni']) && (string) $grade['gredUni'] !== '') { $options[(string) $grade['gredUni']] = $grade['gred']; }
        }
        return $options;
    }
    if ($level === 'STPM') { return array('LP' => 'Lulus penuh', 'LS' => 'Lulus', 'G' => 'Gagal'); }
    return array('L' => 'Lulus', 'G' => 'Gagal');
}

function frm_v2_academic_children($pdo, $owner, $code)
{
    $stmt = $pdo->prepare('SELECT kod_edu FROM iform_edu WHERE id_mohon = :owner AND kod_edu = :code');
    $stmt->execute(array(':owner' => $owner, ':code' => $code));
    if (!$stmt->fetch()) { throw new InvalidArgumentException('Rekod akademik tidak ditemui.'); }
    $stmt = $pdo->prepare('SELECT id_daftar, subjek, gred FROM iform_edusubjek WHERE kod_edu = :code ORDER BY id_daftar');
    $stmt->execute(array(':code' => $code));
    $subjects = $stmt->fetchAll();
    $stmt = $pdo->prepare('SELECT sem, gpa FROM result_sem WHERE id_mohon = :owner AND kod_edu = :code ORDER BY sem');
    $stmt->execute(array(':owner' => $owner, ':code' => $code));
    return array('subjects' => $subjects, 'semesters' => $stmt->fetchAll());
}

function frm_v2_academic_number($value, $max, $label)
{
    if (!preg_match('/^\d+(?:\.\d{1,4})?$/', $value) || (float) $value > $max) {
        throw new InvalidArgumentException($label . ' mesti antara 0 hingga ' . $max . '.');
    }
}

function frm_v2_academic_validate($pdo, $application, $input, $scope = 'all')
{
    $data = array();
    foreach (array('kod_edu', 'category', 'level', 'year', 'schoolname', 'program', 'grade', 'cgpa', 'stream', 'ipt_loc') as $field) {
        $data[$field] = frm_v2_academic_text($input, $field);
    }
    $allowed = frm_v2_academic_allowed_levels($application, $data['category'], frm_v2_academic_levels($pdo));
    if (!isset($allowed[$data['level']])) { throw new InvalidArgumentException('Sila pilih kelayakan akademik yang sah.'); }
    $meta = $allowed[$data['level']];
    if (!preg_match('/^\d{4}$/', $data['year']) || (int) $data['year'] < 1900 || (int) $data['year'] > (int) date('Y')) {
        throw new InvalidArgumentException('Tahun peperiksaan tidak sah.');
    }
    if ($data['schoolname'] === '' || strlen($data['schoolname']) > 255) { throw new InvalidArgumentException('Sila isi nama sekolah / institusi.'); }
    if (strlen($data['program']) > 255 || strlen($data['stream']) > 255) { throw new InvalidArgumentException('Maklumat program / bidang terlalu panjang.'); }
    $advanced = in_array($meta['klasifikasi'], array('ipt', 'int'), true) || in_array($meta['klasifikasi_medic'], array('dip', 'deg'), true);
    if ($advanced && !frm_v2_academic_medical_certificate($application, $meta) && $data['program'] === '') { throw new InvalidArgumentException('Sila isi nama program pengajian.'); }
    if (!$application['medical'] && $data['category'] !== 'INT') { $data['ipt_loc'] = 'M01'; }
    $stmt = $pdo->prepare('SELECT negara_id FROM kuinselect.negara WHERE negara_id = :country');
    $stmt->execute(array(':country' => $data['ipt_loc']));
    if (!$stmt->fetch()) { throw new InvalidArgumentException('Sila pilih negara institusi.'); }
    $scoreType = isset($meta['jenis_skor']) ? $meta['jenis_skor'] : '';
    if ($data['cgpa'] !== '') { frm_v2_academic_number($data['cgpa'], $scoreType === 'P' ? 100 : ($scoreType === 'C' || $scoreType === '' ? 4 : 100000), 'Skor / PNGK'); }
    if (($data['level'] === 'STPM' || ($advanced && !in_array($data['level'], array('OLEVEL', 'ALEVEL'), true)) || ($application['medical'] && in_array($scoreType, array('C', 'P'), true))) && $data['cgpa'] === '') {
        throw new InvalidArgumentException('Sila isi PNGK / skor keseluruhan.');
    }
    $grades = frm_v2_academic_grades($pdo, $data['level'], $data['year'], $application['medical']);
    $overall = frm_v2_academic_overall_grades($data['level'], $grades, $meta, $application['medical']);
    if ($data['grade'] !== '' && !array_key_exists($data['grade'], $overall)) { throw new InvalidArgumentException('Keputusan keseluruhan tidak sah.'); }
    if (in_array($data['level'], array('SPM', 'STAM'), true) && $data['grade'] === '') { throw new InvalidArgumentException('Sila pilih keputusan keseluruhan.'); }
    if ($application['medical'] && $scoreType === 'G' && in_array($meta['klasifikasi_medic'], array('sek_lower', 'sek_higher'), true) && $data['grade'] === '') { throw new InvalidArgumentException('Sila pilih keputusan keseluruhan.'); }
    if ($data['level'] === 'MATRIK' && $data['stream'] !== '') {
        $stmt = $pdo->prepare('SELECT kodbidang FROM kuinselect.iform_bidang WHERE level = :level AND kodbidang = :stream');
        $stmt->execute(array(':level' => 'MATRIK', ':stream' => $data['stream']));
        if (!$stmt->fetch()) { throw new InvalidArgumentException('Bidang pengajian tidak sah.'); }
    }
    if ($scope === 'qualification') { return $data; }
    $data['subjects'] = array();
    if ($scope !== 'semesters') {
        $subjectOptions = frm_v2_academic_subject_options($pdo, $data['level'], $application['medical']);
        $offered = array_column($subjectOptions, 'kodsubjek');
        $gradeValues = array_map('strval', array_column($grades, 'nilaigred'));
        $data['subjects'] = array();
        $rows = isset($input['subjects']) ? $input['subjects'] : array();
        if (!is_array($rows) || count($rows) > 60) { throw new InvalidArgumentException('Senarai mata pelajaran tidak sah.'); }
        foreach ($rows as $row) {
            if (!is_array($row)) { throw new InvalidArgumentException('Mata pelajaran tidak sah.'); }
            $subject = frm_v2_academic_text($row, 'subjek');
            $grade = frm_v2_academic_text($row, 'gred');
            if ($subject === '' && $grade === '') { continue; }
            if (!in_array($subject, $offered, true) || isset($data['subjects'][$subject]) || $grade === '') { throw new InvalidArgumentException('Mata pelajaran tidak sah, berulang atau tiada gred.'); }
            if ($application['medical'] && in_array($scoreType, array('C', 'P'), true)) {
                frm_v2_academic_number($grade, $scoreType === 'P' ? 100 : 4, 'Skor mata pelajaran');
            } elseif (!in_array($grade, $gradeValues, true)) { throw new InvalidArgumentException('Gred mata pelajaran tidak sepadan dengan tahun / kelayakan.'); }
            $data['subjects'][$subject] = $grade;
        }
        foreach (frm_v2_academic_required_subjects($application, $data['level'], $meta, $subjectOptions) as $subject) {
            if (!isset($data['subjects'][$subject])) { throw new InvalidArgumentException('Sila lengkapkan gred mata pelajaran wajib.'); }
        }
    }
    $data['semesters'] = array();
    $rows = isset($input['semesters']) ? $input['semesters'] : array();
    if (!is_array($rows) || count($rows) > 30) { throw new InvalidArgumentException('Senarai semester tidak sah.'); }
    foreach ($rows as $row) {
        if (!is_array($row)) { throw new InvalidArgumentException('Keputusan semester tidak sah.'); }
        $sem = frm_v2_academic_text($row, 'sem');
        $gpa = frm_v2_academic_text($row, 'gpa');
        if ($sem === '' && $gpa === '') { continue; }
        if (!$advanced || $sem === '' || strlen($sem) > 20 || isset($data['semesters'][$sem])) { throw new InvalidArgumentException('Semester tidak sah atau berulang.'); }
        frm_v2_academic_number($gpa, 4, 'PNG semester');
        $data['semesters'][$sem] = $gpa;
    }
    return $data;
}

function frm_v2_academic_save($owner, $siri, $input, $scope = 'all')
{
    if (!in_array($scope, array('all', 'qualification'), true)) { throw new InvalidArgumentException('Skop simpanan tidak sah.'); }
    $pdo = frm_v2_pdo('kuin_app');
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id_mohon FROM iform_login WHERE id_mohon = :owner FOR UPDATE');
        $stmt->execute(array(':owner' => $owner));
        if (!$stmt->fetch()) { throw new InvalidArgumentException('Akaun tidak ditemui.'); }
        $application = frm_v2_academic_context($pdo, $owner, $siri);
        frm_v2_intake_get_siri_for_update($pdo, $application['sesi_intake']);
        if (!frm_v2_academic_editable($pdo, $application)) { throw new InvalidArgumentException('Permohonan ini tidak dibuka untuk kemas kini.'); }
        $data = frm_v2_academic_validate($pdo, $application, $input, $scope);
        $code = $data['kod_edu'];
        if ($code !== '') {
            frm_v2_academic_children($pdo, $owner, $code);
        } elseif (in_array($data['level'], array('SPM', 'STPM', 'STAM'), true)) {
            $stmt = $pdo->prepare('SELECT kod_edu FROM iform_edu WHERE id_mohon = :owner AND level = :level LIMIT 1 FOR UPDATE');
            $stmt->execute(array(':owner' => $owner, ':level' => $data['level']));
            $code = (string) ($stmt->fetchColumn() ?: '');
        }
        if ($code === '') {
            $stmt = $pdo->prepare('SELECT kod_edu FROM iform_edu WHERE id_mohon = :owner AND level = :level AND year = :year AND schoolname = :school AND program = :program LIMIT 1 FOR UPDATE');
            $stmt->execute(array(':owner' => $owner, ':level' => $data['level'], ':year' => $data['year'], ':school' => $data['schoolname'], ':program' => $data['program']));
            $code = (string) ($stmt->fetchColumn() ?: '');
        }
        $params = array(':owner' => $owner);
        foreach (array('level', 'year', 'schoolname', 'program', 'grade', 'cgpa', 'stream', 'ipt_loc') as $key) { $params[':' . $key] = $key === 'cgpa' && $data[$key] === '' ? null : $data[$key]; }
        if ($code === '') {
            // Lock the high end of the legacy auto-increment range before deriving EDU<n>.
            $last = $pdo->query('SELECT idedu FROM iform_edu ORDER BY idedu DESC LIMIT 1 FOR UPDATE')->fetchColumn();
            $code = 'EDU' . ((int) $last + 1);
            $stmt = $pdo->prepare('SELECT 1 FROM iform_edu WHERE kod_edu = :code LIMIT 1');
            $stmt->execute(array(':code' => $code));
            if ($stmt->fetch()) { throw new Exception('Academic record number already used.'); }
            $stmt = $pdo->prepare('INSERT INTO iform_edu (kod_edu, id_mohon, level, year, schoolname, program, grade, cgpa, stream, ipt_loc)
                VALUES (:code, :owner, :level, :year, :schoolname, :program, :grade, :cgpa, :stream, :ipt_loc)');
        } else {
            $stmt = $pdo->prepare('UPDATE iform_edu SET level = :level, year = :year, schoolname = :schoolname, program = :program,
                grade = :grade, cgpa = :cgpa, stream = :stream, ipt_loc = :ipt_loc WHERE id_mohon = :owner AND kod_edu = :code');
        }
        $params[':code'] = $code;
        $stmt->execute($params);
        if ($scope === 'all') {
            $stmt = $pdo->prepare('DELETE FROM iform_edusubjek WHERE kod_edu = :code');
            $stmt->execute(array(':code' => $code));
            foreach ($data['subjects'] as $subject => $grade) {
                $stmt = $pdo->prepare('INSERT INTO iform_edusubjek (kod_edu, subjek, gred) VALUES (:code, :subject, :grade)');
                $stmt->execute(array(':code' => $code, ':subject' => $subject, ':grade' => $grade));
            }
            $stmt = $pdo->prepare('DELETE FROM result_sem WHERE id_mohon = :owner AND kod_edu = :code');
            $stmt->execute(array(':owner' => $owner, ':code' => $code));
            foreach ($data['semesters'] as $sem => $gpa) {
                $stmt = $pdo->prepare('INSERT INTO result_sem (id_mohon, kod_edu, sem, gpa) VALUES (:owner, :code, :sem, :gpa)');
                $stmt->execute(array(':owner' => $owner, ':code' => $code, ':sem' => $sem, ':gpa' => $gpa));
            }
        }
        // Only the current application progresses; historical decisions are preserved.
        $stmt = $pdo->prepare("UPDATE iform_bio SET status_mohon = 'DIP', aktif = 1 WHERE id_mohon = :owner AND sirimohon = :siri AND (status_mohon IN ('', 'INC', 'DIP') OR status_mohon IS NULL)");
        $stmt->execute(array(':owner' => $owner, ':siri' => $siri));
        $pdo->commit();
        return $code;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function frm_v2_academic_delete($owner, $siri, $code)
{
    $pdo = frm_v2_pdo('kuin_app');
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id_mohon FROM iform_login WHERE id_mohon = :owner FOR UPDATE');
        $stmt->execute(array(':owner' => $owner));
        if (!$stmt->fetch()) { throw new InvalidArgumentException('Akaun tidak ditemui.'); }
        $application = frm_v2_academic_context($pdo, $owner, $siri);
        frm_v2_intake_get_siri_for_update($pdo, $application['sesi_intake']);
        if (!frm_v2_academic_editable($pdo, $application)) { throw new InvalidArgumentException('Permohonan ini tidak dibuka untuk kemas kini.'); }
        frm_v2_academic_children($pdo, $owner, $code);
        foreach (array('iform_edusubjek', 'result_sem', 'iform_edu') as $table) {
            $stmt = $pdo->prepare('DELETE FROM ' . $table . ' WHERE kod_edu = :code' . ($table !== 'iform_edusubjek' ? ' AND id_mohon = :owner' : ''));
            $params = array(':code' => $code);
            if ($table !== 'iform_edusubjek') { $params[':owner'] = $owner; }
            $stmt->execute($params);
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function frm_v2_academic_check_next($pdo, $owner, $application)
{
    $records = frm_v2_academic_records($pdo, $owner);
    if (!$records) { throw new InvalidArgumentException('Sila simpan sekurang-kurangnya satu kelayakan akademik.'); }
    if ($application['medical']) {
        $groups = array();
        $levels = frm_v2_academic_levels($pdo);
        foreach ($records as $record) { $groups[] = isset($levels[$record['level']]) ? $levels[$record['level']]['klasifikasi_medic'] : ''; }
        if (!in_array('sek_lower', $groups, true) || !array_intersect(array('sek_higher', 'dip', 'deg'), $groups)) { throw new InvalidArgumentException('Lengkapkan sijil sekolah dan sekurang-kurangnya satu kelayakan prauniversiti, diploma atau ijazah.'); }
    }
}

function frm_v2_education_handler($handler, $route)
{
    $owner = $_SESSION['id_mohon'];
    $siri = isset($_SESSION['siri_mohon']) ? $_SESSION['siri_mohon'] : '';
    $data = array('error' => '', 'application' => null, 'records' => array(), 'categories' => array(), 'category' => '', 'editable' => false, 'editor' => null);
    try {
        $pdo = frm_v2_pdo('kuin_app');
        if ($siri === '' || substr($siri, 0, 3) === 'NEW') { frm_v2_response_redirect('index.php?route=intake'); }
        $application = frm_v2_academic_context($pdo, $owner, $siri);
        $data['application'] = $application;
        $data['editable'] = frm_v2_academic_editable($pdo, $application);
        $data['categories'] = frm_v2_academic_categories($application);
        $data['category'] = (string) array_key_first($data['categories']);
        $data['category'] = frm_v2_academic_text($_GET, 'cert', $data['category']);
        if (!isset($data['categories'][$data['category']])) { $data['category'] = (string) array_key_first($data['categories']); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!frm_v2_csrf_verify()) { throw new InvalidArgumentException(frm_v2_t('Invalid request token. Please try again.')); }
            if (frm_v2_academic_text($_POST, 'siri_mohon') !== $siri) { throw new InvalidArgumentException('Sesi permohonan telah berubah. Sila muat semula halaman.'); }
            if (isset($_POST['deleteQualification'])) {
                frm_v2_academic_delete($owner, $siri, frm_v2_academic_text($_POST, 'kod_edu'));
                frm_v2_response_redirect('index.php?route=education&cert=' . rawurlencode($data['category']) . '&deleted=1');
            } elseif (isset($_POST['continueAcademic'])) {
                frm_v2_academic_check_next($pdo, $owner, $application);
                frm_v2_response_redirect('index.php?route=language');
            } else {
                // A saved record code is returned to the editor, so subsequent saves update it.
                $code = frm_v2_academic_save($owner, $siri, $_POST);
                $_POST['kod_edu'] = $code;
                if (isset($_POST['saveAndNext'])) {
                    frm_v2_academic_check_next($pdo, $owner, $application);
                    frm_v2_response_redirect('index.php?route=language');
                }
                frm_v2_response_redirect('index.php?route=education&cert=' . rawurlencode($data['category']) . '&edit=' . rawurlencode($code) . '&saved=1');
            }
        }
    } catch (InvalidArgumentException $e) {
        $data['error'] = $e->getMessage();
    } catch (Exception $e) {
        frm_v2_log_error('Academic information failed.', array('id_mohon' => $owner, 'error' => $e->getMessage()));
        $data['error'] = 'Maklumat akademik tidak dapat dimuatkan atau disimpan. Sila cuba lagi.';
    }
    if ($data['application']) {
        try { $data = frm_v2_academic_build_editor($pdo, $owner, $data); }
        catch (Exception $e) {
            frm_v2_log_error('Academic editor failed.', array('error' => $e->getMessage()));
            $data['error'] = $data['error'] ?: 'Borang akademik tidak dapat dimuatkan. Sila cuba lagi.';
        }
    }
    frm_v2_response_view('education/index', $data);
}

function frm_v2_academic_build_editor($pdo, $owner, $data, $request = null)
{
    $editorQuery = $request === null ? $_GET : $request['get'];
    $editorPost = $request === null ? $_POST : $request['post'];
    $editorMethod = $request === null ? $_SERVER['REQUEST_METHOD'] : $request['method'];

    $data['records'] = frm_v2_academic_records($pdo, $owner);
    $data['levels'] = frm_v2_academic_levels($pdo);
    $data['allowed_levels'] = frm_v2_academic_allowed_levels($data['application'], $data['category'], $data['levels']);
    $data['countries'] = $pdo->query('SELECT negara_id, negara_nama FROM kuinselect.negara ORDER BY negara_nama')->fetchAll();
    $code = frm_v2_academic_text($editorQuery, 'edit');
    $editor = null;
    foreach ($data['records'] as $record) {
        $autoLoad = $code === '' && !isset($editorQuery['add']) &&
            ((in_array($data['category'], array('SPM', 'STPM', 'STAM'), true) && $record['level'] === $data['category']) ||
             ($data['application']['medical'] && isset($data['allowed_levels'][$record['level']])));
        if (($code !== '' && $record['kod_edu'] === $code) || $autoLoad) { $editor = $record; break; }
    }
    if ($code !== '' && !$editor) { throw new InvalidArgumentException('Rekod akademik tidak ditemui.'); }
    if ($editor) {
        // Select the category matching the owned record, including international/medical levels.
        foreach ($data['categories'] as $category => $label) {
            if (isset(frm_v2_academic_allowed_levels($data['application'], $category, $data['levels'])[$editor['level']])) { $data['category'] = $category; break; }
        }
        $data['allowed_levels'] = frm_v2_academic_allowed_levels($data['application'], $data['category'], $data['levels']);
        $editor += frm_v2_academic_children($pdo, $owner, $editor['kod_edu']);
    } else {
        $editor = array('kod_edu' => '', 'level' => (string) array_key_first($data['allowed_levels']), 'year' => date('Y'), 'schoolname' => '', 'program' => '', 'grade' => '', 'cgpa' => '', 'stream' => '', 'ipt_loc' => 'M01', 'subjects' => array(), 'semesters' => array());
    }
    if (isset($editorQuery['level']) && is_string($editorQuery['level']) && isset($data['allowed_levels'][$editorQuery['level']])) { $editor['level'] = $editorQuery['level']; }
    if (isset($editorQuery['year']) && is_string($editorQuery['year']) && preg_match('/^\d{4}$/', $editorQuery['year'])) { $editor['year'] = $editorQuery['year']; }
    if ($editorMethod === 'POST' && !isset($editorPost['deleteQualification']) && !isset($editorPost['continueAcademic'])) {
        foreach (array('kod_edu', 'level', 'year', 'schoolname', 'program', 'grade', 'cgpa', 'stream', 'ipt_loc') as $key) {
            if (isset($editorPost[$key]) && is_string($editorPost[$key])) { $editor[$key] = $editorPost[$key]; }
        }
        foreach (array('subjects', 'semesters') as $key) {
            if (isset($editorPost[$key]) && is_array($editorPost[$key])) { $editor[$key] = array_values(array_filter($editorPost[$key], 'is_array')); }
        }
    }
    if (!isset($data['allowed_levels'][$editor['level']])) { $data['editor'] = null; return $data; }
    $data['meta'] = $data['allowed_levels'][$editor['level']];
    $data['subjects'] = frm_v2_academic_subject_options($pdo, $editor['level'], $data['application']['medical']);
    $data['grades'] = frm_v2_academic_grades($pdo, $editor['level'], $editor['year'], $data['application']['medical']);
    $data['overall_grades'] = frm_v2_academic_overall_grades($editor['level'], $data['grades'], $data['meta'], $data['application']['medical']);
    $data['fields'] = array();
    if ($editor['level'] === 'MATRIK') { $data['fields'] = $pdo->query("SELECT kodbidang, bidang_bm FROM kuinselect.iform_bidang WHERE level = 'MATRIK'")->fetchAll(); }
    $data['editor'] = $editor;
    return $data;
}
