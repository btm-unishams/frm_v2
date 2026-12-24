<?php
require __DIR__ . '/academic_flow_test.php';

$updateTests = [];
$updateTests['qualification can save before compulsory subject results and never changes child rows'] = function () {
    $pdo = fixture();
    $input = spm(); unset($input['subjects']);
    $code = frm_v2_academic_save('AP1', 'K2641000', $input, 'qualification');
    expect((int) $pdo->query('SELECT COUNT(*) FROM iform_edusubjek')->fetchColumn() === 0, 'Parent save inserted subjects.');
    $id = frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'add', ['subjek' => 'SUB194', 'gred' => '90']);
    $pdo->exec("INSERT INTO result_sem (id_mohon,kod_edu,sem,gpa) VALUES ('AP1','$code','1','3.0')");
    $childrenBefore = frm_v2_academic_children($pdo, 'AP1', $code);
    $input['kod_edu'] = $code; $input['schoolname'] = 'Updated School';
    frm_v2_academic_save('AP1', 'K2641000', $input, 'qualification');
    expect(frm_v2_academic_children($pdo, 'AP1', $code) === $childrenBefore, 'Parent update rewrote linked results.');
    expect(frm_v2_academic_records($pdo, 'AP1')[0]['schoolname'] === 'Updated School', 'School update missing.');
};
$updateTests['row update changes only grade and preserves row identity parent and other rows'] = function () {
    $pdo = fixture();
    $pdo->exec("INSERT INTO kuinselect.iform_gred VALUES ('SPM',1,'NEW','B','80','')");
    $code = frm_v2_academic_save('AP1', 'K2641000', spm(), 'qualification');
    $first = frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'add', ['subjek' => 'SUB194', 'gred' => '90']);
    frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'add', ['subjek' => 'SUB195', 'gred' => '90']);
    $parentBefore = frm_v2_academic_records($pdo, 'AP1');
    frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'update', ['id_daftar' => $first, 'subjek' => 'SUB194', 'gred' => '80']);
    $rows = frm_v2_academic_children($pdo, 'AP1', $code)['subjects'];
    expect((string) $rows[0]['id_daftar'] === $first && $rows[0]['gred'] === '80' && $rows[0]['subjek'] === 'SUB194', 'Row identity or subject changed.');
    expect($rows[1]['gred'] === '90', 'Other row grade changed.');
    expect(frm_v2_academic_records($pdo, 'AP1') === $parentBefore, 'Grade update changed qualification.');
    rejects(fn() => frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'update', ['id_daftar' => $first, 'subjek' => 'SUB193', 'gred' => '90']));
};
$updateTests['duplicate additions invalid grades and foreign row identities are rejected'] = function () {
    $pdo = fixture();
    $code = frm_v2_academic_save('AP1', 'K2641000', spm(), 'qualification');
    $id = frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'add', ['subjek' => 'SUB194', 'gred' => '90']);
    rejects(fn() => frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'add', ['subjek' => 'SUB194', 'gred' => '90']));
    rejects(fn() => frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'add', ['subjek' => 'SUB195', 'gred' => 'BAD']));
    rejects(fn() => frm_v2_academic_subject_action('AP2', 'K2641000', $code, 'delete', ['id_daftar' => $id, 'subjek' => 'SUB194']));
    $other = frm_v2_academic_save('AP1', 'K2641000', diploma(), 'qualification');
    rejects(fn() => frm_v2_academic_subject_action('AP1', 'K2641000', $other, 'delete', ['id_daftar' => $id, 'subjek' => 'SUB194']));
    rejects(fn() => frm_v2_academic_subject_action('AP1', 'K2641000', '', 'add', ['subjek' => 'SUB194', 'gred' => '90']));
    expect(count(frm_v2_academic_children($pdo, 'AP1', $code)['subjects']) === 1, 'Rejected action changed rows.');
};
$updateTests['deleting one row preserves other subjects and exposes missing compulsory result'] = function () {
    $pdo = fixture(); $code = frm_v2_academic_save('AP1', 'K2641000', spm());
    $rows = frm_v2_academic_children($pdo, 'AP1', $code)['subjects'];
    $parent = frm_v2_academic_records($pdo, 'AP1');
    frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'delete', ['id_daftar' => (string) $rows[0]['id_daftar'], 'subjek' => $rows[0]['subjek']]);
    expect(count(frm_v2_academic_children($pdo, 'AP1', $code)['subjects']) === 3, 'Delete removed other rows.');
    expect(frm_v2_academic_records($pdo, 'AP1') === $parent, 'Delete changed parent.');
    $app = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    expect(frm_v2_academic_flow_status($pdo, 'AP1', $app, ['code' => $code, 'level' => 'SPM', 'draft' => null]) === 'incomplete', 'Missing compulsory result marked complete.');
};
$updateTests['year update preserves grades and row grade validation uses saved year'] = function () {
    $pdo = fixture(); $input = spm(); $code = frm_v2_academic_save('AP1', 'K2641000', $input);
    $rows = frm_v2_academic_children($pdo, 'AP1', $code)['subjects'];
    $input['kod_edu'] = $code; $input['year'] = '2008';
    frm_v2_academic_save('AP1', 'K2641000', $input, 'qualification');
    expect(frm_v2_academic_children($pdo, 'AP1', $code)['subjects'] === $rows, 'Year change erased or reset grades.');
    $row = $rows[0]; $row['id_daftar'] = (string) $row['id_daftar'];
    rejects(fn() => frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'update', $row));
    $row['gred'] = '1';
    frm_v2_academic_subject_action('AP1', 'K2641000', $code, 'update', $row);
    expect(frm_v2_academic_children($pdo, 'AP1', $code)['subjects'][0]['gred'] === '1', 'Old-year grade not saved.');
};
$updateTests['semester save writes only semester table and rolls back invalid input'] = function () {
    $pdo = fixture(); $code = frm_v2_academic_save('AP1', 'K2641000', diploma(), 'qualification');
    $parent = frm_v2_academic_records($pdo, 'AP1');
    $pdo->exec("INSERT INTO iform_edusubjek (kod_edu,subjek,gred) VALUES ('$code','LEGACY','OLD')");
    frm_v2_academic_semesters_save('AP1', 'K2641000', $code, [['sem' => '1', 'gpa' => '3.40']]);
    expect(frm_v2_academic_records($pdo, 'AP1') === $parent, 'Semester action changed parent.');
    $before = frm_v2_academic_children($pdo, 'AP1', $code);
    expect($before['subjects'][0]['gred'] === 'OLD', 'Semester action changed subject.');
    rejects(fn() => frm_v2_academic_semesters_save('AP1', 'K2641000', $code, [['sem' => '1', 'gpa' => '5']]));
    expect(frm_v2_academic_children($pdo, 'AP1', $code) === $before, 'Invalid semester action changed data.');
};
$updateTests['saved subject renders as text with grade update delete and compulsory highlight'] = function () {
    $pdo = fixture(); $code = frm_v2_academic_save('AP1', 'K2641000', spm());
    $_GET = ['step' => 'details'];
    frm_v2_education_flow_handler([], 'education');
    extract($GLOBALS['academic_rendered']['data']);
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/details.php'; $html = ob_get_clean();
    $dom = new DOMDocument(); $mode = libxml_use_internal_errors(true); $dom->loadHTML($html); libxml_clear_errors(); libxml_use_internal_errors($mode);
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//select[contains(@name,"[subjek]")]')->length === 1, 'Saved subject is still a dropdown.'); // Only the add-row template has a subject dropdown.
    expect($xpath->query('//button[@name="subjectUpdate"]')->length === 4, 'Missing row Update actions.');
    expect($xpath->query('//button[@name="subjectDelete"]')->length === 4, 'Missing row Delete actions.');
    expect($xpath->query('//*[contains(@class,"subject-compulsory")]')->length === 4 && str_contains($html, 'Wajib'), 'Compulsory rows not identified.');
    expect(str_contains($html, 'name="saveQualification"') && !str_contains($html, 'name="saveDetails"'), 'Qualification action not separate.');
    expect(str_contains($html, 'class="result-count">(4)'), 'Saved subject count is incorrect.');
    expect(str_contains($html, 'dot-complete'), 'Validated completion indicator missing.');
};

$updateTests['pre-existing session drafts acquire saved row identities without losing edited grades'] = function () {
    $pdo = fixture(); $code = frm_v2_academic_save('AP1', 'K2641000', spm());
    $app = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    unset($state['row_actions']);
    $state['items'][0]['draft'] = spm();
    $state['items'][0]['draft']['subjects'][0]['gred'] = '80';
    $_SESSION['academic_flow']['AP1']['K2641000'] = $state;
    $upgraded = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    $saved = frm_v2_academic_children($pdo, 'AP1', $code)['subjects'];
    expect($upgraded['items'][0]['draft']['subjects'][0]['id_daftar'] === (string) $saved[0]['id_daftar'], 'Saved row identity not restored.');
    expect($upgraded['items'][0]['draft']['subjects'][0]['gred'] === '80', 'Edited grade lost during migration.');
    expect(frm_v2_academic_children($pdo, 'AP1', $code)['subjects'] === $saved, 'Session migration wrote data.');
};

foreach ($updateTests as $name => $test) { $test(); echo 'PASS: ' . $name . PHP_EOL; }
echo count($updateTests) . ' independent academic update regression groups passed.' . PHP_EOL;
