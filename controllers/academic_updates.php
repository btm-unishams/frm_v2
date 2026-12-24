<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }

function frm_v2_academic_locked_record($pdo, $owner, $siri, $code)
{
    $stmt = $pdo->prepare('SELECT id_mohon FROM iform_login WHERE id_mohon = :owner FOR UPDATE');
    $stmt->execute(array(':owner' => $owner));
    if (!$stmt->fetch()) { throw new InvalidArgumentException('Akaun tidak ditemui.'); }
    $application = frm_v2_academic_context($pdo, $owner, $siri);
    frm_v2_intake_get_siri_for_update($pdo, $application['sesi_intake']);
    if (!frm_v2_academic_editable($pdo, $application)) { throw new InvalidArgumentException('Permohonan ini tidak dibuka untuk kemas kini.'); }
    if ($code === '') { throw new InvalidArgumentException('Simpan Maklumat Kelayakan dahulu sebelum mengisi keputusan akademik.'); }
    $stmt = $pdo->prepare('SELECT * FROM iform_edu WHERE id_mohon = :owner AND kod_edu = :code FOR UPDATE');
    $stmt->execute(array(':owner' => $owner, ':code' => $code));
    $record = $stmt->fetch();
    if (!$record) { throw new InvalidArgumentException('Rekod akademik tidak ditemui.'); }
    return array($application, $record);
}

function frm_v2_academic_subject_action($owner, $siri, $code, $action, $input)
{
    if (!in_array($action, array('add', 'update', 'delete'), true)) { throw new InvalidArgumentException('Tindakan subjek tidak sah.'); }
    $pdo = frm_v2_pdo('kuin_app');
    $pdo->beginTransaction();
    try {
        list($application, $record) = frm_v2_academic_locked_record($pdo, $owner, $siri, $code);
        $subject = frm_v2_academic_text($input, 'subjek');
        $id = frm_v2_academic_text($input, 'id_daftar');
        if ($action !== 'add') {
            if (!ctype_digit($id) || (int) $id < 1) { throw new InvalidArgumentException('Baris subjek tidak sah.'); }
            $stmt = $pdo->prepare('SELECT id_daftar, subjek FROM iform_edusubjek WHERE kod_edu = :code AND id_daftar = :id FOR UPDATE');
            $stmt->execute(array(':code' => $code, ':id' => $id));
            $existing = $stmt->fetch();
            if (!$existing) { throw new InvalidArgumentException('Baris subjek tidak ditemui.'); }
            if ($subject !== (string) $existing['subjek']) { throw new InvalidArgumentException('Subjek yang disimpan tidak boleh ditukar. Buang baris dan tambah subjek yang betul.'); }
        } else {
            $offered = array_column(frm_v2_academic_subject_options($pdo, $record['level'], $application['medical']), 'kodsubjek');
            if (!in_array($subject, $offered, true)) { throw new InvalidArgumentException('Sila pilih mata pelajaran yang sah.'); }
            // The owner lock serialises concurrent additions, including other browser tabs.
            $stmt = $pdo->prepare('SELECT id_daftar FROM iform_edusubjek WHERE kod_edu = :code AND subjek = :subject LIMIT 1 FOR UPDATE');
            $stmt->execute(array(':code' => $code, ':subject' => $subject));
            if ($stmt->fetch()) { throw new InvalidArgumentException('Subjek ini sudah disimpan. Subjek yang sama tidak boleh ditambah dua kali.'); }
        }
        if ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM iform_edusubjek WHERE kod_edu = :code AND id_daftar = :id');
            $stmt->execute(array(':code' => $code, ':id' => $id));
        } else {
            $grade = frm_v2_academic_text($input, 'gred');
            $levels = frm_v2_academic_levels($pdo);
            $meta = $levels[$record['level']] ?? array();
            if ($grade === '') { throw new InvalidArgumentException('Sila pilih gred mata pelajaran.'); }
            if ($application['medical'] && in_array($meta['jenis_skor'] ?? '', array('C', 'P'), true)) {
                frm_v2_academic_number($grade, $meta['jenis_skor'] === 'P' ? 100 : 4, 'Skor mata pelajaran');
            } else {
                $allowed = array_map('strval', array_column(frm_v2_academic_grades($pdo, $record['level'], $record['year'], $application['medical']), 'nilaigred'));
                if (!in_array($grade, $allowed, true)) { throw new InvalidArgumentException('Gred mata pelajaran tidak sepadan dengan tahun kelayakan yang telah disimpan.'); }
            }
            if ($action === 'add') {
                $stmt = $pdo->prepare('INSERT INTO iform_edusubjek (kod_edu, subjek, gred) VALUES (:code, :subject, :grade)');
                $stmt->execute(array(':code' => $code, ':subject' => $subject, ':grade' => $grade));
                $id = (string) $pdo->lastInsertId();
            } else {
                // Update the grade only. The persisted subject code is immutable.
                $stmt = $pdo->prepare('UPDATE iform_edusubjek SET gred = :grade WHERE kod_edu = :code AND id_daftar = :id');
                $stmt->execute(array(':code' => $code, ':id' => $id, ':grade' => $grade));
            }
        }
        $pdo->commit();
        return $id;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function frm_v2_academic_semesters_save($owner, $siri, $code, $rows)
{
    $pdo = frm_v2_pdo('kuin_app');
    $pdo->beginTransaction();
    try {
        list($application, $record) = frm_v2_academic_locked_record($pdo, $owner, $siri, $code);
        $map = frm_v2_academic_level_categories($application, frm_v2_academic_levels($pdo));
        $input = array_merge($record, frm_v2_academic_children($pdo, $owner, $code), array('category' => $map[$record['level']] ?? '', 'semesters' => $rows));
        $data = frm_v2_academic_validate($pdo, $application, $input, 'semesters');
        $stmt = $pdo->prepare('DELETE FROM result_sem WHERE id_mohon = :owner AND kod_edu = :code');
        $stmt->execute(array(':owner' => $owner, ':code' => $code));
        foreach ($data['semesters'] as $sem => $gpa) {
            $stmt = $pdo->prepare('INSERT INTO result_sem (id_mohon, kod_edu, sem, gpa) VALUES (:owner, :code, :sem, :gpa)');
            $stmt->execute(array(':owner' => $owner, ':code' => $code, ':sem' => $sem, ':gpa' => $gpa));
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}
