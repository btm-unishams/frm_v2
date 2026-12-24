<?php
require __DIR__ . '/academic_updates_test.php';

function matriculation_with_children($pdo)
{
    $input = diploma(); $input['level'] = 'MATRIK'; $input['stream'] = 'SCI';
    $code = frm_v2_academic_save('AP1', 'K2641000', $input);
    $stmt = $pdo->prepare('INSERT INTO iform_edusubjek (kod_edu, subjek, gred) VALUES (?, ?, ?)');
    $stmt->execute([$code, 'MATRIK-SUBJECT', '3.5']);
    return $code;
}
function delete_selection_input($state, $target, $exams = [])
{
    $higher = [];
    foreach ($state['items'] as $item) {
        if (!in_array($item['level'], ['SPM','STPM','STAM'], true)) { $higher[] = ['id' => $item['id'], 'level' => $item['level'], 'repeat' => '1']; }
    }
    return ['deleteSelectedQualification' => $target, 'selectQualifications' => '1', 'exams' => $exams, 'higher' => $higher];
}

$deleteTests = [];
$deleteTests['trash POST deletes selected parent and children while preserving other choices'] = function () {
    [$pdo, $app] = flow_fixture();
    $code = matriculation_with_children($pdo);
    $spmCode = frm_v2_academic_save('AP1', 'K2641000', spm());
    unset($_SESSION['academic_flow']);
    $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    $target = array_values(array_filter($state['items'], fn($item) => $item['code'] === $code))[0]['id'];
    $input = delete_selection_input($state, $target, ['SPM']);
    $input['higher'][] = ['id' => 'new-diploma', 'level' => 'DIP'];
    expect(flow_submit($input) === 'index.php?route=education&deleted=1', 'Delete did not return to selection.');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM iform_edu WHERE kod_edu = ?'); $stmt->execute([$code]);
    expect((int) $stmt->fetchColumn() === 0, 'Parent not deleted.');
    foreach (['iform_edusubjek', 'result_sem'] as $table) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE kod_edu = ?'); $stmt->execute([$code]);
        expect((int) $stmt->fetchColumn() === 0, 'Linked child rows remain.');
    }
    expect(count(frm_v2_academic_children($pdo, 'AP1', $spmCode)['subjects']) === 4, 'Other qualification lost children.');
    expect(array_column($_SESSION['academic_flow']['AP1']['K2641000']['items'], 'level') === ['SPM','DIP'], 'Other on-page choices lost.');
};
$deleteTests['last qualification may be deleted without recreating it on the next visit'] = function () {
    [$pdo, $app] = flow_fixture(); matriculation_with_children($pdo);
    unset($_SESSION['academic_flow']); $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    flow_submit(delete_selection_input($state, $state['items'][0]['id']));
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Last record not deleted.');
    $_SERVER['REQUEST_METHOD'] = 'GET'; $_GET = [];
    frm_v2_education_flow_handler([], 'education');
    expect($GLOBALS['academic_rendered']['data']['selection']['items'] === [], 'Deleted selection recreated.');
};
$deleteTests['unsaved selection deletion clears its draft without creating database records'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    $state = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, ['exams' => ['SPM'], 'higher' => [['level' => 'MATRIK']]]);
    $state['items'][1]['draft'] = ['schoolname' => 'Unsaved institution'];
    $_SESSION['academic_flow']['AP1']['K2641000'] = $state;
    flow_submit(delete_selection_input($state, $state['items'][1]['id'], ['SPM']));
    expect(count($_SESSION['academic_flow']['AP1']['K2641000']['items']) === 1, 'Draft selection remains.');
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Draft delete created data.');
};
$deleteTests['cascade failure rolls back children and retains the selection'] = function () {
    [$pdo, $app] = flow_fixture(); $code = matriculation_with_children($pdo);
    unset($_SESSION['academic_flow']); $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    $before = frm_v2_academic_children($pdo, 'AP1', $code);
    $pdo->exec("CREATE TRIGGER reject_delete BEFORE DELETE ON iform_edu BEGIN SELECT RAISE(ABORT,'forced failure'); END");
    rejects(fn() => frm_v2_academic_flow_delete_choice($pdo, 'AP1', 'K2641000', $app, $state, delete_selection_input($state, $state['items'][0]['id'])));
    expect(frm_v2_academic_children($pdo, 'AP1', $code) === $before, 'Failed delete lost child rows.');
    expect($_SESSION['academic_flow']['AP1']['K2641000'] === $state, 'Failed delete discarded selection.');
};
$deleteTests['CSRF stale sessions invalid targets and closed applications cannot delete records'] = function () {
    [$pdo, $app] = flow_fixture(); $code = matriculation_with_children($pdo);
    unset($_SESSION['academic_flow']); $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    $input = delete_selection_input($state, $state['items'][0]['id']);
    flow_submit($input + ['csrf_token' => 'bad']);
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Invalid CSRF deleted record.');
    flow_submit($input + ['siri_mohon' => 'K2623141']);
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Stale session deleted record.');
    $bad = $input; $bad['deleteSelectedQualification'] = 'another-id';
    rejects(fn() => frm_v2_academic_flow_delete_choice($pdo, 'AP1', 'K2641000', $app, $state, $bad));
    $pdo->exec('UPDATE siri_mohon SET aktif=0');
    rejects(fn() => frm_v2_academic_flow_delete_choice($pdo, 'AP1', 'K2641000', $app, $state, $input));
};
$deleteTests['selection renders qualification boxes with accessible trash icons and confirmation'] = function () {
    [$pdo, $app] = flow_fixture(); matriculation_with_children($pdo);
    unset($_SESSION['academic_flow']); $_SERVER['REQUEST_METHOD'] = 'GET'; $_GET = [];
    frm_v2_education_flow_handler([], 'education'); extract($GLOBALS['academic_rendered']['data']);
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/selection.php'; $html = ob_get_clean();
    expect(str_contains($html, 'class="higher-qualification-card"'), 'Qualification box missing.');
    expect(str_contains($html, 'name="deleteSelectedQualification"') && str_contains($html, 'class="qualification-trash"'), 'Server delete action missing.');
    expect(str_contains($html, 'aria-label="Padam kelayakan') && str_contains($html, 'if (!confirm('), 'Accessible label or confirmation missing.');
};

$deleteTests['unticking each school exam cascades only its owned record and removes its selection'] = function () {
    foreach (['SPM', 'STPM', 'STAM'] as $exam) {
        [$pdo, $app] = flow_fixture();
        $input = $exam === 'SPM' ? spm() : ['category' => $exam, 'level' => $exam, 'year' => '2021', 'schoolname' => 'School', 'grade' => $exam === 'STAM' ? 'M' : 'LP', 'cgpa' => $exam === 'STPM' ? '3.25' : '', 'subjects' => [['subjek' => $exam === 'STAM' ? 'STA1' : 'STP1', 'gred' => $exam === 'STAM' ? '5' : '4']]];
        $code = frm_v2_academic_save('AP1', 'K2641000', $input);
        $pdo->exec("INSERT INTO result_sem (id_mohon,kod_edu,sem,gpa) VALUES ('AP1','$code','1','3.0')");
        $other = frm_v2_academic_save('AP1', 'K2641000', diploma());
        unset($_SESSION['academic_flow']); $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
        $target = array_values(array_filter($state['items'], fn($item) => $item['code'] === $code))[0]['id'];
        // The server removes the targeted exam even if a forged payload still ticks it.
        flow_submit(delete_selection_input($state, $target, [$exam]));
        foreach (['iform_edu', 'iform_edusubjek', 'result_sem'] as $table) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE kod_edu = ?'); $stmt->execute([$code]);
            expect((int) $stmt->fetchColumn() === 0, $exam . ' record or children remain.');
        }
        expect(count(frm_v2_academic_children($pdo, 'AP1', $other)['semesters']) === 2, 'Another qualification was affected.');
        expect(!in_array($exam, array_column($_SESSION['academic_flow']['AP1']['K2641000']['items'], 'level'), true), 'Exam selection restored after delete.');
    }
};

foreach ($deleteTests as $name => $test) { $test(); echo 'PASS: ' . $name . PHP_EOL; }
echo count($deleteTests) . ' selection deletion regression groups passed.' . PHP_EOL;
