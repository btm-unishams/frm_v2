<?php
// Offline SQLite regression tests; no real database configuration is loaded.
define('FRM_V2', true);
define('FRM_V2_BASE_PATH', dirname(__DIR__));
define('FRM_V2_VIEWS_PATH', FRM_V2_BASE_PATH . '/views');
date_default_timezone_set('Asia/Kuala_Lumpur');
require FRM_V2_BASE_PATH . '/controllers/intake.php';
require FRM_V2_BASE_PATH . '/controllers/programme.php';
require FRM_V2_BASE_PATH . '/controllers/education.php';
require FRM_V2_BASE_PATH . '/helpers/security.php';
require FRM_V2_BASE_PATH . '/helpers/language.php';
set_error_handler(function ($severity, $message, $file, $line) { throw new ErrorException($message, 0, $severity, $file, $line); });

class AcademicTestPdo extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(str_replace(' FOR UPDATE', '', $query), $options);
    }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $query = str_replace(' FOR UPDATE', '', $query);
        return $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
}
function frm_v2_pdo($database) { return $GLOBALS['academic_pdo']; }
class AcademicTestRedirect extends Error {}
function frm_v2_response_redirect($url) { throw new AcademicTestRedirect($url); }
function frm_v2_response_view($view, $data) { $GLOBALS['academic_rendered'] = array('view' => $view, 'data' => $data); }
function expect($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
function rejects($callback)
{
    try { $callback(); } catch (InvalidArgumentException $e) { return; } catch (PDOException $e) { return; }
    throw new RuntimeException('Expected rejection.');
}
function fixture($nationality = '1', $medical = false)
{
    $_GET = $_POST = array();
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SESSION = array('id_mohon' => 'AP1', 'siri_mohon' => 'K2641000', 'welcome_lang' => 'bm');
    $pdo = new AcademicTestPdo('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("ATTACH DATABASE ':memory:' AS kuinselect");
    $pdo->exec('CREATE TABLE iform_login (id_mohon TEXT)');
    $pdo->exec("INSERT INTO iform_login VALUES ('AP1'), ('AP2')");
    $pdo->exec('CREATE TABLE iform_bio (id_mohon TEXT, sirimohon TEXT, status_mohon TEXT, aktif INTEGER, nationality TEXT)');
    $stmt = $pdo->prepare('INSERT INTO iform_bio VALUES (?, ?, ?, ?, ?)');
    $stmt->execute(['AP1', 'K2641000', 'INC', 0, $nationality]);
    $stmt->execute(['AP1', 'K2623141', 'NOF', 0, $nationality]);
    $pdo->exec('CREATE TABLE siri_mohon (sesi_intake TEXT, nama_intake TEXT, aktif INTEGER, tarikh_mula TEXT, tarikh_tamat TEXT)');
    $stmt = $pdo->prepare('INSERT INTO siri_mohon VALUES (?, ?, ?, ?, ?)');
    $stmt->execute(['264', 'Test Intake', 1, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+1 day'))]);
    $pdo->exec('CREATE TABLE prog_mohon (id_mohon TEXT, siri_mohon TEXT, kod_prog TEXT)');
    if ($medical) { $pdo->exec("INSERT INTO prog_mohon VALUES ('AP1', 'K2641000', 'ISMPB')"); }
    $pdo->exec('CREATE TABLE iform_edu (idedu INTEGER PRIMARY KEY AUTOINCREMENT, kod_edu TEXT UNIQUE, id_mohon TEXT, level TEXT, year TEXT, schoolname TEXT, program TEXT, grade TEXT, cgpa TEXT, stream TEXT, ipt_loc TEXT)');
    $pdo->exec('CREATE TABLE iform_edusubjek (id_daftar INTEGER PRIMARY KEY AUTOINCREMENT, kod_edu TEXT, subjek TEXT, gred TEXT)');
    $pdo->exec('CREATE TABLE result_sem (id_daftar INTEGER PRIMARY KEY AUTOINCREMENT, id_mohon TEXT, kod_edu TEXT, sem TEXT, gpa TEXT)');
    $pdo->exec('CREATE TABLE kuinselect.tahap_akademik (kod_app TEXT, tahapBM TEXT, tahapBI TEXT, aktif INTEGER, posisi INTEGER, klasifikasi TEXT, klasifikasi_medic TEXT, jenis_skor TEXT)');
    $stmt = $pdo->prepare('INSERT INTO kuinselect.tahap_akademik VALUES (?, ?, ?, 1, 1, ?, ?, ?)');
    foreach ([['SPM', 'sek', 'sek_lower', 'G'], ['STPM', 'sek', 'sek_higher', 'C'], ['STAM', 'sek', 'sek_higher', 'G'], ['DIP', 'ipt', 'dip', 'C'], ['MATRIK', 'ipt', 'sek_higher', 'C'], ['OLEVEL', 'ipt', 'sek_lower', 'G'], ['ALEVEL', 'ipt', 'sek_higher', 'G'], ['INTCERT', 'int', 'sek_higher', 'P']] as $row) {
        $stmt->execute([$row[0], $row[0], $row[0], $row[1], $row[2], $row[3]]);
    }
    $pdo->exec('CREATE TABLE kuinselect.negara (negara_id TEXT, negara_nama TEXT)');
    $pdo->exec("INSERT INTO kuinselect.negara VALUES ('M01','Malaysia'),('X01','Other country')");
    $pdo->exec('CREATE TABLE kuinselect.iform_subjek (kodsubjek TEXT, level TEXT, aktif INTEGER, subjek_bm TEXT, subjek_bi TEXT)');
    $stmt = $pdo->prepare('INSERT INTO kuinselect.iform_subjek VALUES (?, ?, 1, ?, ?)');
    foreach (['SUB194', 'SUB195', 'SUB193', 'SUB175', 'SUB54', 'SUB50', 'SUB83'] as $subject) { $stmt->execute([$subject, 'SPM', $subject, $subject]); }
    $stmt->execute(['STP1', 'STPM', 'STPM Subject', 'STPM Subject']);
    $stmt->execute(['STA1', 'STAM', 'STAM Subject', 'STAM Subject']);
    $pdo->exec('CREATE TABLE kuinselect.iform_gred (level TEXT, aktif INTEGER, y_gred TEXT, gred TEXT, nilaigred TEXT, gredUni TEXT)');
    $pdo->exec("INSERT INTO kuinselect.iform_gred VALUES ('SPM',1,'NEW','A+','90',''),('SPM',1,'OLD','1A','1',''),('STPM',1,'','A','4',''),('STAM',1,'','Mumtaz','5','M')");
    $pdo->exec('CREATE TABLE kuinselect.spm_gred_year (thn_mula INTEGER, thn_akhir INTEGER, kod_gred TEXT)');
    $pdo->exec("INSERT INTO kuinselect.spm_gred_year VALUES (1900,2009,'OLD'),(2010,2099,'NEW')");
    $pdo->exec('CREATE TABLE kuinselect.iform_bidang (level TEXT, kodbidang TEXT, bidang_bm TEXT)');
    $pdo->exec("INSERT INTO kuinselect.iform_bidang VALUES ('MATRIK','SCI','Sains')");
    $GLOBALS['academic_pdo'] = $pdo;
    return $pdo;
}
function spm($year = '2020', $grade = '90')
{
    $input = ['category' => 'SPM', 'level' => 'SPM', 'year' => $year, 'schoolname' => 'Test School', 'grade' => 'L', 'ipt_loc' => 'M01', 'subjects' => []];
    foreach (['SUB194', 'SUB195', 'SUB193', 'SUB175'] as $subject) { $input['subjects'][] = ['subjek' => $subject, 'gred' => $grade]; }
    return $input;
}
function diploma()
{
    return ['category' => 'OTHER', 'level' => 'DIP', 'year' => '2021', 'schoolname' => 'College', 'program' => 'Diploma', 'grade' => 'L', 'cgpa' => '3.50', 'ipt_loc' => 'M01', 'semesters' => [['sem' => '1', 'gpa' => '3.20'], ['sem' => '2', 'gpa' => '3.70']]];
}

$tests = [];
$tests['SPM create and repeated save retain one record and update only current application'] = function () {
    $pdo = fixture();
    $code = frm_v2_academic_save('AP1', 'K2641000', spm());
    expect($code === 'EDU1', 'Wrong legacy code.');
    expect(count(frm_v2_academic_children($pdo, 'AP1', $code)['subjects']) === 4, 'Missing subjects.');
    expect(frm_v2_academic_save('AP1', 'K2641000', spm()) === $code, 'Duplicate SPM.');
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Record duplicated.');
    expect($pdo->query("SELECT status_mohon FROM iform_bio WHERE sirimohon='K2641000'")->fetchColumn() === 'DIP', 'Current status not progressed.');
    expect($pdo->query("SELECT status_mohon FROM iform_bio WHERE sirimohon='K2623141'")->fetchColumn() === 'NOF', 'Historical outcome overwritten.');
};
$tests['SPM grading scheme follows examination year and invalid grades rollback'] = function () {
    $pdo = fixture();
    frm_v2_academic_save('AP1', 'K2641000', spm('2008', '1'));
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', spm('2008', '90')));
    expect($pdo->query('SELECT year FROM iform_edu')->fetchColumn() === '2008', 'Failed save changed record.');
    $bad = spm(); unset($bad['subjects'][0]);
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $bad));
};
$tests['higher education supports multiple records semesters updates and duplicate request reuse'] = function () {
    $pdo = fixture();
    $input = diploma();
    $code = frm_v2_academic_save('AP1', 'K2641000', $input);
    expect(count(frm_v2_academic_children($pdo, 'AP1', $code)['semesters']) === 2, 'Missing semester results.');
    expect(frm_v2_academic_save('AP1', 'K2641000', $input) === $code, 'Repeated POST duplicated qualification.');
    $input['kod_edu'] = $code; $input['schoolname'] = 'Updated College'; $input['semesters'] = [['sem' => '1', 'gpa' => '3.90']];
    frm_v2_academic_save('AP1', 'K2641000', $input);
    expect(count(frm_v2_academic_children($pdo, 'AP1', $code)['semesters']) === 1, 'Old semester rows retained.');
    $another = diploma(); $another['year'] = '2022';
    frm_v2_academic_save('AP1', 'K2641000', $another);
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 2, 'Second qualification missing.');
};
$tests['academic ownership is checked before read update or delete'] = function () {
    $pdo = fixture(); $code = frm_v2_academic_save('AP1', 'K2641000', diploma());
    rejects(fn() => frm_v2_academic_children($pdo, 'AP2', $code));
    rejects(fn() => frm_v2_academic_save('AP2', 'K2641000', diploma()));
    rejects(fn() => frm_v2_academic_delete('AP2', 'K2641000', $code));
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Foreign operation changed data.');
};
$tests['delete removes only owned qualification and linked children'] = function () {
    $pdo = fixture(); $first = frm_v2_academic_save('AP1', 'K2641000', diploma());
    frm_v2_academic_save('AP1', 'K2641000', spm());
    frm_v2_academic_delete('AP1', 'K2641000', $first);
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Wrong qualification deleted.');
    expect((int) $pdo->query('SELECT COUNT(*) FROM result_sem')->fetchColumn() === 0, 'Semester orphans remain.');
    expect((int) $pdo->query('SELECT COUNT(*) FROM iform_edusubjek')->fetchColumn() === 4, 'Other subjects deleted.');
};
$tests['invalid numbers duplicate subjects semesters countries and future year are rejected'] = function () {
    fixture();
    foreach (['cgpa' => '4.5', 'year' => '2099', 'schoolname' => '', 'program' => ''] as $key => $badValue) {
        $input = diploma(); $input[$key] = $badValue;
        rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
    }
    $input = diploma(); $input['semesters'][] = $input['semesters'][0];
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
    $input = spm(); $input['subjects'][] = $input['subjects'][0];
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
    $input = diploma(); $input['category'] = 'INT';
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
};
$tests['closed intake and finalised applications are read only while TRANSFER is preserved'] = function () {
    $pdo = fixture(); $pdo->exec("UPDATE siri_mohon SET aktif=0");
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', spm()));
    $pdo = fixture(); $pdo->exec("UPDATE iform_bio SET status_mohon='NOF' WHERE sirimohon='K2641000'");
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', spm()));
    $pdo->exec("UPDATE iform_bio SET status_mohon='TRANSFER' WHERE sirimohon='K2641000'");
    frm_v2_academic_save('AP1', 'K2641000', spm());
    expect($pdo->query("SELECT status_mohon FROM iform_bio WHERE sirimohon='K2641000'")->fetchColumn() === 'TRANSFER', 'TRANSFER overwritten.');
};
$tests['international categories countries and percentage scores follow reference metadata'] = function () {
    $pdo = fixture('2');
    $application = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    expect(array_keys(frm_v2_academic_categories($application)) === ['INT'], 'Wrong international categories.');
    $input = diploma(); $input['category'] = 'INT'; $input['level'] = 'INTCERT'; $input['cgpa'] = '85.50'; $input['ipt_loc'] = 'X01';
    $code = frm_v2_academic_save('AP1', 'K2641000', $input);
    expect(frm_v2_academic_records($pdo, 'AP1')[0]['ipt_loc'] === 'X01', 'Country not stored.');
    $input['cgpa'] = '101'; rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
    $input['cgpa'] = '85'; $input['ipt_loc'] = 'INVALID'; rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
};
$tests['medical pathway requires school plus higher qualification and science subjects'] = function () {
    $pdo = fixture('1', true);
    $application = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    $input = spm(); $input['category'] = 'sek_lower';
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
    foreach (['SUB54', 'SUB50', 'SUB83'] as $subject) { $input['subjects'][] = ['subjek' => $subject, 'gred' => '90']; }
    frm_v2_academic_save('AP1', 'K2641000', $input);
    rejects(fn() => frm_v2_academic_check_next($pdo, 'AP1', $application));
    $input = diploma(); $input['category'] = 'dip';
    frm_v2_academic_save('AP1', 'K2641000', $input);
    frm_v2_academic_check_next($pdo, 'AP1', $application);
};
$tests['child write failure rolls back qualification subjects semesters and status'] = function () {
    $pdo = fixture();
    $pdo->exec("CREATE TRIGGER fail_subject BEFORE INSERT ON iform_edusubjek BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
    rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', spm()));
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Qualification not rolled back.');
    expect($pdo->query("SELECT status_mohon FROM iform_bio WHERE sirimohon='K2641000'")->fetchColumn() === 'INC', 'Status not rolled back.');
};
$tests['editor loads existing records and escapes applicant text without PHP warnings'] = function () {
    $pdo = fixture(); $input = spm(); $input['schoolname'] = '<script>example</script>';
    $code = frm_v2_academic_save('AP1', 'K2641000', $input);
    $application = frm_v2_academic_context($pdo, 'AP1', 'K2641000');
    $data = ['application' => $application, 'editable' => true, 'category' => 'SPM', 'categories' => frm_v2_academic_categories($application), 'error' => ''];
    $data = frm_v2_academic_build_editor($pdo, 'AP1', $data);
    expect($data['editor']['kod_edu'] === $code, 'Existing record not loaded.');
    extract($data);
    ob_start(); include FRM_V2_VIEWS_PATH . '/education/index.php'; $html = ob_get_clean();
    expect(str_contains($html, 'Maklumat Akademik'), 'Page title incorrect.');
    expect(str_contains($html, '&lt;script&gt;example&lt;/script&gt;') && !str_contains($html, '<script>example</script>'), 'Unescaped school name.');
    expect(str_contains($html, 'name="saveAndNext"') && str_contains($html, 'name="saveAcademic"'), 'Save and Next missing.');
};

$tests['STPM STAM matriculation and equivalent qualifications retain legacy result formats'] = function () {
    $pdo = fixture();
    $input = ['category' => 'STPM', 'level' => 'STPM', 'year' => '2021', 'schoolname' => 'School', 'grade' => 'LP', 'cgpa' => '3.25', 'subjects' => [['subjek' => 'STP1', 'gred' => '4']]];
    frm_v2_academic_save('AP1', 'K2641000', $input);
    $input = ['category' => 'STAM', 'level' => 'STAM', 'year' => '2021', 'schoolname' => 'School', 'grade' => 'M', 'subjects' => [['subjek' => 'STA1', 'gred' => '5']]];
    frm_v2_academic_save('AP1', 'K2641000', $input);
    $input = diploma(); $input['level'] = 'MATRIK'; $input['stream'] = 'SCI';
    frm_v2_academic_save('AP1', 'K2641000', $input);
    $input['stream'] = 'BAD'; rejects(fn() => frm_v2_academic_save('AP1', 'K2641000', $input));
    $input = diploma(); $input['level'] = 'OLEVEL'; $input['cgpa'] = ''; $input['semesters'] = [];
    $input['subjects'] = [['subjek' => 'SUB194', 'gred' => '90']];
    frm_v2_academic_save('AP1', 'K2641000', $input);
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 4, 'Certificate variants not saved.');
};
$tests['handler rejects invalid CSRF and stale application without writes and preserves form input'] = function () {
    $pdo = fixture(); $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = spm(); $_POST['siri_mohon'] = 'K2641000'; $_POST['csrf_token'] = 'invalid';
    $_SESSION['csrf_token'] = str_repeat('a', 40);
    frm_v2_education_handler([], 'education');
    expect($GLOBALS['academic_rendered']['data']['error'] !== '', 'CSRF not rejected.');
    expect($GLOBALS['academic_rendered']['data']['editor']['schoolname'] === 'Test School', 'Form input lost.');
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Invalid CSRF wrote data.');
    $_POST['csrf_token'] = $_SESSION['csrf_token']; $_POST['siri_mohon'] = 'K2623141';
    frm_v2_education_handler([], 'education');
    expect(frm_v2_academic_records($pdo, 'AP1') === [], 'Stale application wrote data.');
};
$tests['Save stays in academic editor while Next saves before following legacy language step'] = function () {
    $pdo = fixture(); $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SESSION['csrf_token'] = str_repeat('a', 40);
    $_POST = spm(); $_POST['siri_mohon'] = 'K2641000'; $_POST['csrf_token'] = $_SESSION['csrf_token']; $_POST['saveAcademic'] = '1';
    try { frm_v2_education_handler([], 'education'); throw new RuntimeException('Missing redirect.'); }
    catch (AcademicTestRedirect $e) { expect(str_contains($e->getMessage(), 'route=education') && str_contains($e->getMessage(), 'saved=1'), 'Save navigated elsewhere.'); }
    unset($_POST['saveAcademic']); $_POST['saveAndNext'] = '1';
    try { frm_v2_education_handler([], 'education'); throw new RuntimeException('Missing redirect.'); }
    catch (AcademicTestRedirect $e) { expect($e->getMessage() === 'index.php?route=language', 'Wrong next step.'); }
    expect(count(frm_v2_academic_records($pdo, 'AP1')) === 1, 'Save and Next duplicated record.');
};

foreach ($tests as $name => $test) { $test(); echo 'PASS: ' . $name . PHP_EOL; }
echo count($tests) . ' academic regression groups passed.' . PHP_EOL;
