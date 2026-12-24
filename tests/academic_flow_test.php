<?php
// Reuse the academic fixtures and run their existing backend regressions first.
require __DIR__ . '/education_test.php';
require FRM_V2_BASE_PATH . '/controllers/education_flow.php';
require FRM_V2_BASE_PATH . '/controllers/academic_updates.php';

function flow_fixture()
{
    $pdo = fixture();
    $_SESSION['csrf_token'] = str_repeat('a', 40);
    $app = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    return [$pdo, $app, frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app)];
}
function flow_submit($input, $step = 'selection')
{
    $_SERVER['REQUEST_METHOD'] = 'POST'; $_GET = ['step' => $step];
    $_POST = $input + ['csrf_token' => $_SESSION['csrf_token'], 'siri_mohon' => 'K2641000'];
    try { frm_v2_education_flow_handler([], 'education'); }
    catch (AcademicTestRedirect $e) { return $e->getMessage(); }
    return null;
}
function flow_posted($pdo, $app)
{
    $posted = [];
    foreach ($_SESSION['academic_flow']['AP1']['K2641000']['items'] as $item) {
        $posted[$item['id']] = $item['draft'] ?? frm_v2_academic_flow_payload($pdo, 'AP1', $app, $item);
    }
    return $posted;
}

$flowTests = [];
$flowTests['selection saves exams and higher qualifications in order without empty DB records'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    $next = flow_submit(['selectQualifications' => '1', 'exams' => ['STPM', 'SPM'], 'higher' => [['level' => 'DIP', 'id' => 'new-1']]]);
    expect($next === 'index.php?route=education&step=details', 'Wrong selection destination.');
    $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    expect(array_column($state['items'], 'level') === ['SPM', 'STPM', 'DIP'], 'Qualification order changed.');
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Selection wrote empty qualifications.');
    $_SERVER['REQUEST_METHOD'] = 'GET'; $_GET = [];
    frm_v2_education_flow_handler([], 'education');
    expect(array_column($GLOBALS['academic_rendered']['data']['selection']['items'], 'level') === ['SPM', 'STPM', 'DIP'], 'Choices lost on return.');
};
$flowTests['duplicate higher type needs confirmation and supports two distinct records'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    $input = ['higher' => [['level' => 'DIP'], ['level' => 'DIP']]];
    rejects(fn() => frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, $input));
    $input['higher'][1]['repeat'] = '1';
    $state = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, $input);
    $_SESSION['academic_flow']['AP1']['K2641000'] = $state;
    $posted = [];
    foreach ($state['items'] as $index => $item) { $posted[$item['id']] = diploma(); $posted[$item['id']]['year'] = (string) (2020 + $index); }
    foreach ($state['items'] as $item) {
        flow_submit(['qualifications' => $posted, 'formComplete' => '1', 'saveQualification' => $item['id']], 'details');
    }
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 2, 'Multiple records of same type lost.');
};
$flowTests['removing and reselecting saved qualification preserves data and never duplicates it'] = function () {
    [$pdo, $app] = flow_fixture();
    $code = frm_v2_academic_save('AP1', 'K2641000', diploma());
    unset($_SESSION['academic_flow']);
    $state = frm_v2_academic_flow_state($pdo, 'AP1', 'K2641000', $app);
    expect($state['items'][0]['code'] === $code, 'Saved qualification not seeded.');
    $state = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, ['exams' => ['SPM']]);
    expect($state['removed_saved'] === 1, 'Retained record notice missing.');
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Deselection deleted saved data.');
    $state = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, ['exams' => ['SPM'], 'higher' => [['level' => 'DIP']]]);
    expect($state['items'][1]['code'] === $code, 'Reselection did not reuse saved record.');
};
$flowTests['statuses use full validation and reflect partial drafts and incomplete existing data'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    $state = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, ['exams' => ['SPM']]);
    $item = $state['items'][0];
    expect(frm_v2_academic_flow_status($pdo, 'AP1', $app, $item) === 'empty', 'Empty status wrong.');
    $item['draft'] = ['schoolname' => 'Some school'];
    expect(frm_v2_academic_flow_status($pdo, 'AP1', $app, $item) === 'incomplete', 'Partial draft marked complete.');
    $item['code'] = frm_v2_academic_save('AP1', 'K2641000', spm()); $item['draft'] = null;
    expect(frm_v2_academic_flow_status($pdo, 'AP1', $app, $item) === 'complete', 'Valid saved record incomplete.');
    $pdo->exec("DELETE FROM iform_edusubjek WHERE subjek='SUB194'");
    expect(frm_v2_academic_flow_status($pdo, 'AP1', $app, $item) === 'incomplete', 'Existence alone incorrectly marked complete.');
};
$flowTests['qualification and row saves are independent; Next validates without writing'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    $state = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, ['exams' => ['SPM'], 'higher' => [['level' => 'DIP']]]);
    $_SESSION['academic_flow']['AP1']['K2641000'] = $state;
    $posted = [$state['items'][0]['id'] => spm(), $state['items'][1]['id'] => diploma()];
    $posted[$state['items'][1]['id']]['schoolname'] = '';
    flow_submit(['qualifications' => $posted, 'formComplete' => '1', 'saveQualification' => $state['items'][0]['id']], 'details');
    expect((int) $pdo->query('SELECT COUNT(*) FROM iform_edusubjek')->fetchColumn() === 0, 'Qualification action saved subjects.');
    $redirect = flow_submit(['qualifications' => flow_posted($pdo, $app), 'formComplete' => '1', 'continueAcademic' => '1'], 'details');
    expect($redirect === null, 'Next allowed incomplete selection.');
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Valid section not saved independently.');
    $data = $GLOBALS['academic_rendered']['data'];
    expect($data['sections'][1]['editor']['program'] === 'Diploma', 'Incomplete draft input lost.');
    for ($index = 0; $index < 4; $index++) {
        flow_submit(['qualifications' => flow_posted($pdo, $app), 'formComplete' => '1', 'subjectAdd' => $state['items'][0]['id'] . ':' . $index], 'details');
    }
    $posted = flow_posted($pdo, $app); $posted[$state['items'][1]['id']] = diploma();
    flow_submit(['qualifications' => $posted, 'formComplete' => '1', 'saveQualification' => $state['items'][1]['id']], 'details');
    expect((int) $pdo->query('SELECT COUNT(*) FROM result_sem')->fetchColumn() === 0, 'Qualification action saved semester results.');
    flow_submit(['qualifications' => flow_posted($pdo, $app), 'formComplete' => '1', 'saveSemesters' => $state['items'][1]['id']], 'details');
    $before = $pdo->query('SELECT * FROM iform_edu')->fetchAll();
    expect(flow_submit(['qualifications' => flow_posted($pdo, $app), 'formComplete' => '1', 'continueAcademic' => '1'], 'details') === 'index.php?route=language', 'Complete selection did not continue.');
    expect($pdo->query('SELECT * FROM iform_edu')->fetchAll() === $before, 'Next wrote qualifications.');
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 2, 'Repeat save created duplicates.');
};
$flowTests['SPM grade refresh preserves other details and applies chosen year scheme'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    $state = frm_v2_academic_flow_selection($pdo, 'AP1', $app, $state, ['exams' => ['SPM']]);
    $_SESSION['academic_flow']['AP1']['K2641000'] = $state;
    $id = $state['items'][0]['id'];
    flow_submit(['qualifications' => [$id => spm('2008', '1')], 'formComplete' => '1', 'refreshGrades' => $id], 'details');
    $_SERVER['REQUEST_METHOD'] = 'GET'; $_GET = ['step' => 'details'];
    frm_v2_education_flow_handler([], 'education');
    $section = $GLOBALS['academic_rendered']['data']['sections'][0];
    expect($section['editor']['schoolname'] === 'Test School', 'Grade refresh lost school name.');
    expect($section['grades'][0]['nilaigred'] === '1', 'Grade refresh ignored examination year.');
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Grade refresh wrote academic data.');
};
$flowTests['selection and sketch detail pages render isolated qualification panels and result disclosures'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    flow_submit(['selectQualifications' => '1', 'exams' => ['SPM', 'STAM'], 'higher' => [['level' => 'DIP']]]);
    $_SERVER['REQUEST_METHOD'] = 'GET'; $_GET = [];
    frm_v2_education_flow_handler([], 'education');
    extract($GLOBALS['academic_rendered']['data']);
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/selection.php'; $html = ob_get_clean();
    expect(substr_count($html, 'type="checkbox"') === 3, 'Three exams not always visible.');
    expect(!str_contains($html, 'name="year"') && !str_contains($html, 'name="schoolname"'), 'Selection page contains detail fields.');
    $_GET = ['step' => 'details']; frm_v2_education_flow_handler([], 'education');
    extract($GLOBALS['academic_rendered']['data']);
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/details.php'; $html = ob_get_clean();
    expect(substr_count($html, 'class="qualification-view"') === 3, 'Wrong qualification panel count.');
    expect(!str_contains($html, '>STPM</span>'), 'Unselected exam displayed.');
    $dom = new DOMDocument();
    $previousLibxmlMode = libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previousLibxmlMode);
    expect($dom->getElementsByTagName('form')->length === 1, 'Nested or duplicate forms rendered.');
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//*[@role="tab" and @data-qualification-choice]')->length === 3, 'Each qualification needs a top navigation button.');
    expect($xpath->query('//*[@role="tabpanel" and @data-layout="sketch" and not(@hidden)]')->length === 1, 'Exactly one qualification panel must be visible.');
    expect($xpath->query('//details[@data-academic-panel="results" and not(@open)]')->length === 3, 'Result disclosures must start collapsed.');
    expect($xpath->query('//*[@data-academic-tab]')->length === 0, 'Old two-button section navigation still rendered.');
    $diplomaId = $selection['items'][2]['id'];
    expect($xpath->query('//*[@id="qualification-view-' . $diplomaId . '"]//details/summary[contains(.,"Semester")]')->length === 1, 'Higher qualification must show semester details.');
    expect($xpath->query('//*[@id="qualification-view-' . $diplomaId . '"]//*[contains(@name,"[subjects]")]')->length === 0, 'Higher qualification displayed subject fields.');
    expect($xpath->query('//*[@data-academic-panel="qualification"]//*[contains(@name,"[schoolname]")]')->length === 3, 'Qualification fields missing from their panel.');
    expect($xpath->query('//*[@data-academic-panel="qualification"]//*[contains(@name,"[subjects]")]')->length === 0, 'Subject fields leaked into qualification panel.');
    expect($xpath->query('//*[@data-academic-panel="results"]//*[contains(@name,"[subjects]")]')->length > 0, 'Subject fields missing from results panel.');
    expect($xpath->query('//*[@data-academic-panel="results"]//input[@disabled] | //*[@data-academic-panel="results"]//select[@disabled]')->length === 0, 'Hidden result values must remain enabled for draft retention.');
    $ids = []; foreach ($dom->getElementsByTagName('*') as $node) { if ($node->hasAttribute('id')) { $ids[] = $node->getAttribute('id'); } }
    expect(count($ids) === count(array_unique($ids)), 'Duplicate input ids across accordions.');
    expect(str_contains($html, 'qualifications[' . $selection['items'][0]['id'] . '][schoolname]'), 'Section input not scoped.');
    $_SESSION['welcome_lang'] = 'en';
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/details.php'; $englishHtml = ob_get_clean();
    expect(str_contains($englishHtml, 'Change Qualification Selection') && str_contains($englishHtml, 'Not complete'), 'English details missing.');
    expect(str_contains($englishHtml, 'id="subject-search"'), 'Searchable subject picker missing.');
};
$flowTests['forged stale CSRF and truncated submissions cannot alter saved records'] = function () {
    [$pdo, $app, $state] = flow_fixture();
    flow_submit(['selectQualifications' => '1', 'exams' => ['SPM']]);
    $state = $_SESSION['academic_flow']['AP1']['K2641000']; $id = $state['items'][0]['id'];
    flow_submit(['qualifications' => [$id => spm()], 'formComplete' => '1', 'saveDetails' => '1', 'csrf_token' => 'wrong'], 'details');
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Invalid CSRF wrote a record.');
    flow_submit(['qualifications' => [$id => spm()], 'saveDetails' => '1'], 'details');
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Truncated submission wrote a record.');
    rejects(fn() => frm_v2_academic_flow_post($state, ['forged' => spm()]));
};

foreach ($flowTests as $name => $test) { $test(); echo 'PASS: ' . $name . PHP_EOL; }
echo count($flowTests) . ' academic workflow regression groups passed.' . PHP_EOL;
