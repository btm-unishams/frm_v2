<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }

function frm_v2_academic_level_categories($application, $levels)
{
    $map = array();
    foreach (frm_v2_academic_categories($application) as $category => $label) {
        foreach (frm_v2_academic_allowed_levels($application, $category, $levels) as $code => $meta) { $map[$code] = $category; }
    }
    return $map;
}

function frm_v2_academic_flow_state($pdo, $owner, $siri, $application)
{
    if (!isset($_SESSION['academic_flow'][$owner][$siri])) {
        $map = frm_v2_academic_level_categories($application, frm_v2_academic_levels($pdo));
        $items = array(); $exams = array();
        foreach (frm_v2_academic_records($pdo, $owner) as $record) {
            $level = $record['level'];
            if (!isset($map[$level])) { continue; }
            if (in_array($level, array('SPM', 'STPM', 'STAM'), true)) {
                if (isset($exams[$level])) { continue; }
                $exams[$level] = true;
            }
            $items[] = array('id' => 'r' . bin2hex(random_bytes(8)), 'level' => $level, 'code' => $record['kod_edu'], 'draft' => null);
        }
        usort($items, function ($a, $b) {
            $ranks = array('SPM' => 0, 'STPM' => 1, 'STAM' => 2);
            return ($ranks[$a['level']] ?? 3) <=> ($ranks[$b['level']] ?? 3);
        });
        $_SESSION['academic_flow'][$owner][$siri] = array('items' => $items, 'removed_saved' => 0, 'row_actions' => true);
    }
    // Attach persisted row identities to drafts created before independent row updates.
    if (empty($_SESSION['academic_flow'][$owner][$siri]['row_actions'])) {
        foreach ($_SESSION['academic_flow'][$owner][$siri]['items'] as &$item) {
            if ($item['code'] === '' || $item['draft'] === null) { continue; }
            $saved = frm_v2_academic_children($pdo, $owner, $item['code'])['subjects'];
            $bySubject = array_column($saved, 'id_daftar', 'subjek');
            foreach ($item['draft']['subjects'] ?? array() as $index => $row) {
                if (empty($row['id_daftar']) && isset($bySubject[$row['subjek'] ?? ''])) {
                    $item['draft']['subjects'][$index]['id_daftar'] = (string) $bySubject[$row['subjek']];
                    unset($bySubject[$row['subjek']]);
                }
            }
        }
        unset($item);
        $_SESSION['academic_flow'][$owner][$siri]['row_actions'] = true;
    }
    return $_SESSION['academic_flow'][$owner][$siri];
}

function frm_v2_academic_flow_selection($pdo, $owner, $application, $state, $input, $allowEmpty = false, $excludedCodes = array())
{
    $map = frm_v2_academic_level_categories($application, frm_v2_academic_levels($pdo));
    $previous = array_column($state['items'], null, 'id');
    $records = array_values(array_filter(frm_v2_academic_records($pdo, $owner), function ($record) use ($excludedCodes) { return !in_array($record['kod_edu'], $excludedCodes, true); }));
    $exams = isset($input['exams']) ? $input['exams'] : array();
    $higher = isset($input['higher']) ? $input['higher'] : array();
    if (!is_array($exams) || !is_array($higher) || count($higher) > 20) { throw new InvalidArgumentException('Pilihan kelayakan tidak sah.'); }
    $items = array(); $usedCodes = array(); $usedIds = array(); $counts = array();
    $make = function ($level, $id = '', $repeat = false) use ($map, $previous, $records, &$usedCodes, &$usedIds, &$counts) {
        if (!is_string($level) || !isset($map[$level])) { throw new InvalidArgumentException('Kelayakan tidak tersedia untuk permohonan ini.'); }
        if ($id !== '' && (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,80}$/', $id))) { throw new InvalidArgumentException('Pilihan kelayakan tidak sah.'); }
        $item = isset($previous[$id]) ? $previous[$id] : null;
        if ($item && $item['level'] !== $level) { throw new InvalidArgumentException('Sila tambah kelayakan sebagai pilihan baharu.'); }
        if (!$item) {
            $item = array('id' => 'n' . bin2hex(random_bytes(8)), 'level' => $level, 'code' => '', 'draft' => null);
            foreach ($records as $record) {
                if ($record['level'] === $level && !isset($usedCodes[$record['kod_edu']])) { $item['code'] = $record['kod_edu']; break; }
            }
        }
        if (isset($usedIds[$item['id']]) || ($item['code'] !== '' && isset($usedCodes[$item['code']]))) { throw new InvalidArgumentException('Pilihan yang sama telah ditambah.'); }
        if (isset($counts[$level]) && $item['code'] === '' && !$repeat) { throw new InvalidArgumentException('Sahkan jika anda mempunyai satu lagi rekod bagi kelayakan yang sama.'); }
        $usedIds[$item['id']] = true;
        if ($item['code'] !== '') { $usedCodes[$item['code']] = true; }
        $counts[$level] = ($counts[$level] ?? 0) + 1;
        return $item;
    };
    foreach ($exams as $level) { if (!is_string($level) || !in_array($level, array('SPM', 'STPM', 'STAM'), true)) { throw new InvalidArgumentException('Peperiksaan tidak sah.'); } }
    foreach (array('SPM', 'STPM', 'STAM') as $level) {
        if (!in_array($level, $exams, true)) { continue; }
        $id = '';
        foreach ($state['items'] as $old) { if ($old['level'] === $level) { $id = $old['id']; break; } }
        $items[] = $make($level, $id);
    }
    foreach ($higher as $row) {
        if (!is_array($row)) { throw new InvalidArgumentException('Pilihan kelayakan tidak sah.'); }
        $level = frm_v2_academic_text($row, 'level');
        if (in_array($level, array('SPM', 'STPM', 'STAM'), true)) { throw new InvalidArgumentException('Gunakan pilihan peperiksaan di atas.'); }
        $items[] = $make($level, frm_v2_academic_text($row, 'id'), frm_v2_academic_text($row, 'repeat') === '1');
    }
    if (!$items && !$allowEmpty) { throw new InvalidArgumentException('Sila pilih sekurang-kurangnya satu kelayakan akademik.'); }
    $removed = 0;
    foreach ($records as $record) { if (!isset($usedCodes[$record['kod_edu']])) { $removed++; } }
    return array('items' => $items, 'removed_saved' => $removed, 'row_actions' => true);
}

function frm_v2_academic_flow_delete_choice($pdo, $owner, $siri, $application, $state, $input)
{
    if (!frm_v2_academic_editable($pdo, $application)) { throw new InvalidArgumentException('Permohonan ini tidak dibuka untuk kemas kini.'); }
    $id = frm_v2_academic_text($input, 'deleteSelectedQualification');
    $byId = array_column($state['items'], null, 'id');
    if (!isset($byId[$id])) {
        throw new InvalidArgumentException('Pilihan kelayakan tidak sah.');
    }
    $code = $byId[$id]['code'];
    if (in_array($byId[$id]['level'], array('SPM', 'STPM', 'STAM'), true)) {
        $exams = $input['exams'] ?? array();
        if (!is_array($exams)) { throw new InvalidArgumentException('Pilihan peperiksaan tidak sah.'); }
        $input['exams'] = array_values(array_filter($exams, function ($exam) use ($byId, $id) { return $exam !== $byId[$id]['level']; }));
    }
    $higher = $input['higher'] ?? array();
    if (!is_array($higher)) { throw new InvalidArgumentException('Pilihan kelayakan tidak sah.'); }
    $input['higher'] = array_values(array_filter($higher, function ($row) use ($byId, $id, $code) {
        if (!is_array($row)) { throw new InvalidArgumentException('Pilihan kelayakan tidak sah.'); }
        $rowId = frm_v2_academic_text($row, 'id');
        return $rowId !== $id && !($code !== '' && isset($byId[$rowId]) && $byId[$rowId]['code'] === $code);
    }));
    // Validate the remaining choices first, without reattaching the record being deleted.
    $next = frm_v2_academic_flow_selection($pdo, $owner, $application, $state, $input, true, $code !== '' ? array($code) : array());
    if ($code !== '') { frm_v2_academic_delete($owner, $siri, $code); }
    return $next;
}

function frm_v2_academic_flow_payload($pdo, $owner, $application, $item)
{
    $map = frm_v2_academic_level_categories($application, frm_v2_academic_levels($pdo));
    if (!isset($map[$item['level']])) { throw new InvalidArgumentException('Kelayakan tidak lagi tersedia.'); }
    $payload = array('kod_edu' => $item['code'], 'category' => $map[$item['level']], 'level' => $item['level']);
    if ($item['code'] !== '') {
        foreach (frm_v2_academic_records($pdo, $owner) as $record) {
            if ($record['kod_edu'] === $item['code']) { return array_merge($record, frm_v2_academic_children($pdo, $owner, $item['code']), $payload); }
        }
        throw new InvalidArgumentException('Rekod akademik tidak ditemui.');
    }
    return $payload;
}

function frm_v2_academic_flow_status($pdo, $owner, $application, $item)
{
    if ($item['draft'] !== null) {
        if ($item['code'] !== '') {
            try {
                $saved = frm_v2_academic_validate($pdo, $application, frm_v2_academic_flow_payload($pdo, $owner, $application, $item));
                $draft = $item['draft'];
                $draft['category'] = $saved['category'];
                if (frm_v2_academic_validate($pdo, $application, $draft) == $saved) { return 'complete'; }
            } catch (InvalidArgumentException $e) { }
        } else {
            $meaningful = false;
            foreach (array('schoolname', 'program', 'grade', 'cgpa', 'stream') as $key) {
                if (isset($item['draft'][$key]) && $item['draft'][$key] !== '') { $meaningful = true; }
            }
            if (isset($item['draft']['year']) && $item['draft']['year'] !== '' && $item['draft']['year'] !== date('Y')) { $meaningful = true; }
            foreach (($item['draft']['subjects'] ?? array()) as $row) { if (is_array($row) && !empty($row['gred'])) { $meaningful = true; } }
            foreach (($item['draft']['semesters'] ?? array()) as $row) { if (is_array($row) && (!empty($row['sem']) || !empty($row['gpa']))) { $meaningful = true; } }
            if (!$meaningful) { return 'empty'; }
        }
        return 'incomplete';
    }
    if ($item['code'] === '') { return 'empty'; }
    try { frm_v2_academic_validate($pdo, $application, frm_v2_academic_flow_payload($pdo, $owner, $application, $item)); }
    catch (InvalidArgumentException $e) { return 'incomplete'; }
    return 'complete';
}

function frm_v2_academic_flow_post($state, $posted)
{
    if (!is_array($posted) || count($posted) !== count($state['items'])) { throw new InvalidArgumentException('Borang tidak lengkap diterima. Sila muat semula halaman.'); }
    $known = array_column($state['items'], null, 'id');
    foreach ($posted as $id => $row) {
        if (!isset($known[$id]) || !is_array($row)) { throw new InvalidArgumentException('Bahagian kelayakan tidak sah.'); }
    }
    foreach ($state['items'] as &$item) {
        $row = $posted[$item['id']];
        // The saved selection, rather than hidden fields, determines record identity.
        $row['kod_edu'] = $item['code'];
        $row['level'] = $item['level'];
        $item['draft'] = $row;
    }
    unset($item);
    return $state;
}

function frm_v2_academic_flow_update($pdo, $owner, $siri, $application, $state, $input)
{
    $actions = array('saveQualification', 'subjectAdd', 'subjectUpdate', 'subjectDelete', 'saveSemesters');
    $action = null;
    foreach ($actions as $candidate) { if (isset($input[$candidate])) { if ($action !== null) { throw new InvalidArgumentException('Pilih satu tindakan sahaja.'); } $action = $candidate; } }
    if ($action === null) { throw new InvalidArgumentException('Sila gunakan butang simpan atau kemas kini di seksyen berkaitan.'); }
    $parts = explode(':', frm_v2_academic_text($input, $action), 2);
    $target = $parts[0];
    $map = frm_v2_academic_level_categories($application, frm_v2_academic_levels($pdo));
    $found = false;
    foreach ($state['items'] as &$item) {
        unset($item['open']);
        if ($item['id'] !== $target) { continue; }
        $found = true;
        $item['active_panel'] = $action === 'saveQualification' ? 'qualification' : 'results';
        $item['open'] = true;
        $item['draft']['category'] = $map[$item['level']];
        try {
            if ($action === 'saveQualification') {
                $item['code'] = frm_v2_academic_save($owner, $siri, $item['draft'], 'qualification');
                $saved = frm_v2_academic_flow_payload($pdo, $owner, $application, $item);
                foreach (array('kod_edu', 'category', 'level', 'year', 'schoolname', 'program', 'grade', 'cgpa', 'stream', 'ipt_loc') as $key) { $item['draft'][$key] = $saved[$key] ?? ''; }
            } elseif ($action === 'saveSemesters') {
                frm_v2_academic_semesters_save($owner, $siri, $item['code'], $item['draft']['semesters'] ?? array());
            } else {
                $index = $parts[1] ?? '';
                if (!ctype_digit($index) || !isset($item['draft']['subjects'][$index]) || !is_array($item['draft']['subjects'][$index])) { throw new InvalidArgumentException('Baris subjek tidak sah.'); }
                $row = $item['draft']['subjects'][$index];
                $operation = array('subjectAdd' => 'add', 'subjectUpdate' => 'update', 'subjectDelete' => 'delete')[$action];
                if ($operation === 'add' && !empty($row['id_daftar'])) { throw new InvalidArgumentException('Subjek ini telah disimpan. Gunakan Kemaskini untuk gred.'); }
                $rowId = frm_v2_academic_subject_action($owner, $siri, $item['code'], $operation, $row);
                if ($operation === 'delete') { unset($item['draft']['subjects'][$index]); $item['draft']['subjects'] = array_values($item['draft']['subjects']); }
                else { $item['draft']['subjects'][$index]['id_daftar'] = $rowId; }
            }
            unset($item['error']);
        } catch (InvalidArgumentException $e) { $item['error'] = $e->getMessage(); }
    }
    unset($item);
    if (!$found) { throw new InvalidArgumentException('Bahagian kelayakan tidak sah.'); }
    return $state;
}

function frm_v2_education_flow_handler($handler, $route)
{
    $owner = $_SESSION['id_mohon'];
    $siri = $_SESSION['siri_mohon'] ?? '';
    $data = array('error' => '', 'application' => null, 'selection' => array('items' => array()), 'sections' => array(), 'levels' => array(), 'map' => array(), 'editable' => false);
    $step = 'selection';
    $state = array('items' => array());
    try {
        $step = frm_v2_academic_text($_GET, 'step', 'selection') === 'details' ? 'details' : 'selection';
        $pdo = frm_v2_pdo('kuin_app');
        if ($siri === '' || substr($siri, 0, 3) === 'NEW') { frm_v2_response_redirect('index.php?route=intake'); }
        $application = frm_v2_academic_context($pdo, $owner, $siri);
        $data['application'] = $application;
        $data['editable'] = frm_v2_academic_editable($pdo, $application);
        $data['levels'] = frm_v2_academic_levels($pdo);
        $data['map'] = frm_v2_academic_level_categories($application, $data['levels']);
        $state = frm_v2_academic_flow_state($pdo, $owner, $siri, $application);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!frm_v2_csrf_verify()) { throw new InvalidArgumentException(frm_v2_t('Invalid request token. Please try again.')); }
            if (frm_v2_academic_text($_POST, 'siri_mohon') !== $siri) { throw new InvalidArgumentException('Sesi permohonan telah berubah. Sila muat semula halaman.'); }
            if (isset($_POST['deleteSelectedQualification'])) {
                $state = frm_v2_academic_flow_delete_choice($pdo, $owner, $siri, $application, $state, $_POST);
                $_SESSION['academic_flow'][$owner][$siri] = $state;
                frm_v2_response_redirect('index.php?route=education&deleted=1');
            }
            if (isset($_POST['selectQualifications'])) {
                $state = frm_v2_academic_flow_selection($pdo, $owner, $application, $state, $_POST);
                $_SESSION['academic_flow'][$owner][$siri] = $state;
                frm_v2_response_redirect('index.php?route=education&step=details');
            }
            $step = 'details';
            if (!$state['items']) { throw new InvalidArgumentException('Sila pilih kelayakan terlebih dahulu.'); }
            if (frm_v2_academic_text($_POST, 'formComplete') !== '1') { throw new InvalidArgumentException('Borang tidak lengkap diterima. Sila kurangkan bilangan medan atau muat semula halaman.'); }
            $state = frm_v2_academic_flow_post($state, $_POST['qualifications'] ?? null);
            $_SESSION['academic_flow'][$owner][$siri] = $state;
            if (!isset($_POST['refreshGrades']) && !isset($_POST['continueAcademic'])) {
                if (!$data['editable']) { throw new InvalidArgumentException('Permohonan ini tidak dibuka untuk kemas kini.'); }
                $state = frm_v2_academic_flow_update($pdo, $owner, $siri, $application, $state, $_POST);
            }
            $_SESSION['academic_flow'][$owner][$siri] = $state;
            if (isset($_POST['continueAcademic'])) {
                foreach ($state['items'] as $item) {
                    if (frm_v2_academic_flow_status($pdo, $owner, $application, $item) !== 'complete') { throw new InvalidArgumentException('Lengkapkan dan simpan semua kelayakan yang dipilih sebelum meneruskan.'); }
                }
                frm_v2_academic_check_next($pdo, $owner, $application);
                frm_v2_response_redirect('index.php?route=language');
            }
            frm_v2_response_redirect('index.php?route=education&step=details&saved=' . (isset($_POST['refreshGrades']) ? 'draft' : '1'));
        }
    } catch (InvalidArgumentException $e) { $data['error'] = $e->getMessage(); }
    catch (Exception $e) {
        frm_v2_log_error('Academic workflow failed.', array('id_mohon' => $owner, 'error' => $e->getMessage()));
        $data['error'] = 'Maklumat akademik tidak dapat dimuatkan atau disimpan. Sila cuba lagi.';
    }
    if ($data['application']) {
        $data['selection'] = $_SESSION['academic_flow'][$owner][$siri] ?? $state;
        if (!$data['selection']['items']) { $step = 'selection'; }
        if ($step === 'details') {
            try {
                foreach ($data['selection']['items'] as $item) {
                    $category = $data['map'][$item['level']];
                    $query = array('cert' => $category, 'level' => $item['level'], 'add' => '1');
                    if ($item['code'] !== '') { $query['edit'] = $item['code']; }
                    $section = frm_v2_academic_build_editor($pdo, $owner, array('application' => $application, 'category' => $category,
                        'categories' => frm_v2_academic_categories($application), 'editable' => $data['editable']),
                        array('get' => $query, 'post' => $item['draft'] ?? array(), 'method' => $item['draft'] === null ? 'GET' : 'POST'));
                    $section['item'] = $item;
                    $section['persisted_subjects'] = $item['code'] !== '' ? frm_v2_academic_children($pdo, $owner, $item['code'])['subjects'] : array();
                    $section['status'] = frm_v2_academic_flow_status($pdo, $owner, $application, $item);
                    $data['sections'][] = $section;
                }
            } catch (Exception $e) { $data['error'] = 'Butiran kelayakan tidak dapat dimuatkan. Sila semak semula pilihan anda.'; }
        }
    }
    frm_v2_response_view('education/' . $step, $data);
}
