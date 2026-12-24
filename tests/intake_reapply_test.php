<?php
// Offline regression tests on PHP 8.4; no application configuration or real DB is loaded.
define('FRM_V2', true);
date_default_timezone_set('Asia/Kuala_Lumpur');
require dirname(__DIR__) . '/controllers/intake.php';
require dirname(__DIR__) . '/controllers/programme.php';

class IntakeTestPdo extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        // SQLite exercises reads/writes and rollback, but cannot test MySQL row locks.
        return parent::prepare(str_replace(' FOR UPDATE', '', $query), $options);
    }
}

function frm_v2_pdo($database) { return $GLOBALS['test_pdo']; }
function check($condition, $message)
{
    if (!$condition) { throw new RuntimeException($message); }
}
function fixture($oldSiri = 'K2623141', $closing = null)
{
    $_SESSION = array('user' => 'test-applicant', 'id_mohon' => 'AP1', 'siri_mohon' => 'foreign-value');
    $pdo = new IntakeTestPdo('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("ATTACH DATABASE ':memory:' AS kuinsql");
    $pdo->exec('CREATE TABLE iform_login (id_mohon TEXT)');
    $pdo->exec("INSERT INTO iform_login VALUES ('AP1')");
    $columns = 'sirimohon id_mohon ic name mobile phone fax p_add1 p_add2 p_town p_state p_country p_postcode s_add1 s_add2 s_town s_state s_postcode s_country bstate dob nationality countrycitizen gender race religion disability marital email bumi user_add dt_add status_mohon';
    $pdo->exec('CREATE TABLE iform_bio (' . implode(', ', array_map(function ($column) {
        return $column . ' TEXT';
    }, explode(' ', $columns))) . ')');
    $pdo->exec("CREATE TABLE siri_mohon (sesi_intake TEXT, huruf TEXT, no_siri INTEGER, aktif INTEGER, tarikh_mula TEXT, tarikh_tamat TEXT, nama_intake TEXT DEFAULT 'Test Intake')");
    $pdo->exec('CREATE TABLE prog_mohon (id_mohon TEXT, siri_mohon TEXT, kod_prog TEXT, pilihan INTEGER)');
    $pdo->exec('CREATE TABLE prog_intake (intake TEXT, kod_prog TEXT, aktif INTEGER)');
    $pdo->exec("CREATE TABLE kuinsql._program (kod_prog TEXT, kod_tahap INTEGER, namaprog_bm TEXT DEFAULT 'Program Ujian', namaprog_eng TEXT DEFAULT 'Test Programme')");
    $stmt = $pdo->prepare('INSERT INTO iform_bio (sirimohon, id_mohon, name, dt_add, status_mohon) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$oldSiri, 'AP1', 'Test Applicant', '2026-06-07 10:00:00', 'NOF']);
    $stmt = $pdo->prepare('INSERT INTO siri_mohon (sesi_intake, huruf, no_siri, aktif, tarikh_mula, tarikh_tamat) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute(['262', 'K', 4000, 0, '2020-01-01', $closing ?? date('Y-m-d', strtotime('-1 day'))]);
    $stmt->execute(['264', 'K', 1000, 1, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+1 day'))]);
    $pdo->exec("INSERT INTO prog_mohon VALUES ('AP1', " . $pdo->quote($oldSiri) . ", 'OLD', 1)");
    $pdo->exec("INSERT INTO prog_intake VALUES ('264', 'NEWPROG', 1)");
    $pdo->exec("INSERT INTO kuinsql._program (kod_prog, kod_tahap) VALUES ('NEWPROG', 4)");
    $GLOBALS['test_pdo'] = $pdo;
    return $pdo;
}
function rejected($callback)
{
    try { $callback(); } catch (Exception $e) { return; }
    throw new RuntimeException('Expected submission to be rejected.');
}

$tests = array();
$tests['selecting intake immediately allocates number without programme choice'] = function () {
    $pdo = fixture();
    $siri = frm_v2_intake_assign('AP1', '264');
    check($siri === 'K2641000', 'Wrong number for intake.');
    check($_SESSION['siri_mohon'] === $siri, 'Session not updated.');
    $rows = $pdo->query('SELECT * FROM iform_bio ORDER BY sirimohon')->fetchAll();
    check(count($rows) === 2, 'New application missing.');
    check($rows[0]['sirimohon'] === 'K2623141' && $rows[0]['status_mohon'] === 'NOF', 'Historical outcome changed.');
    check($rows[1]['status_mohon'] === 'INC' && $rows[1]['name'] === 'Test Applicant', 'New application details wrong.');
    check((int) $pdo->query('SELECT COUNT(*) FROM prog_mohon')->fetchColumn() === 1, 'Intake selection saved a programme.');
    check(frm_v2_programme_choices($pdo, 'AP1', $siri) === [], 'New application already has choices.');
    check((int) $pdo->query("SELECT no_siri FROM siri_mohon WHERE sesi_intake = '264'")->fetchColumn() === 1001, 'Counter wrong.');
};
$tests['repeated intake selection resumes number before programme choices exist'] = function () {
    $pdo = fixture();
    $first = frm_v2_intake_assign('AP1', '264');
    $second = frm_v2_intake_assign('AP1', '264');
    check($first === $second, 'Number allocated twice.');
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 2, 'Application duplicated.');
    check((int) $pdo->query("SELECT no_siri FROM siri_mohon WHERE sesi_intake = '264'")->fetchColumn() === 1001, 'Counter incremented twice.');
};
$tests['closing today or later blocks new intake, expired intake allows it'] = function () {
    foreach ([date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))] as $closing) {
        fixture('K2623141', $closing);
        rejected(fn() => frm_v2_intake_assign('AP1', '264'));
    }
    fixture();
    check(frm_v2_intake_assign('AP1', '264') === 'K2641000', 'Expired intake blocked.');
};
$tests['unknown or invalid closing date blocks new intake'] = function () {
    foreach (['', '0000-00-00', '2026-02-30'] as $closing) {
        fixture('K2623141', $closing);
        rejected(fn() => frm_v2_intake_assign('AP1', '264'));
    }
    $pdo = fixture();
    $pdo->exec("DELETE FROM siri_mohon WHERE sesi_intake = '262'");
    rejected(fn() => frm_v2_intake_assign('AP1', '264'));
};
$tests['new applicant draft is assigned without cloning'] = function () {
    $pdo = fixture('NEW_AP1');
    frm_v2_intake_assign('AP1', '264');
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Draft cloned.');
    check($pdo->query('SELECT sirimohon FROM iform_bio')->fetchColumn() === 'K2641000', 'Draft not assigned.');
};
$tests['closed inactive future missing or empty target is rejected'] = function () {
    fixture();
    rejected(fn() => frm_v2_intake_assign('AP1', '999'));
    foreach (["UPDATE siri_mohon SET aktif = 0 WHERE sesi_intake = '264'", "UPDATE siri_mohon SET tarikh_tamat = '2020-01-01' WHERE sesi_intake = '264'", "UPDATE siri_mohon SET tarikh_mula = '2099-01-01' WHERE sesi_intake = '264'", 'DELETE FROM prog_intake'] as $sql) {
        $pdo = fixture();
        $pdo->exec($sql);
        rejected(fn() => frm_v2_intake_assign('AP1', '264'));
        check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Unexpected write.');
    }
};
$tests['any older unexpired application blocks another intake'] = function () {
    $pdo = fixture();
    $pdo->exec("INSERT INTO siri_mohon SELECT '265', huruf, no_siri, aktif, tarikh_mula, tarikh_tamat, nama_intake FROM siri_mohon WHERE sesi_intake = '264'");
    $pdo->exec("INSERT INTO iform_bio (sirimohon, id_mohon, dt_add) VALUES ('K2652222', 'AP1', '2025-01-01')");
    rejected(fn() => frm_v2_intake_assign('AP1', '264'));
};
$tests['allocation failure rolls back new application and counter'] = function () {
    $pdo = fixture();
    $pdo->exec("CREATE TRIGGER fail_counter BEFORE UPDATE ON siri_mohon BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
    rejected(fn() => frm_v2_intake_assign('AP1', '264'));
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Clone not rolled back.');
    check((int) $pdo->query("SELECT no_siri FROM siri_mohon WHERE sesi_intake = '264'")->fetchColumn() === 1000, 'Counter changed.');
    check($_SESSION['siri_mohon'] === 'foreign-value', 'Session changed after rollback.');
};
$tests['programme choices one to four save only after intake and never allocate numbers'] = function () {
    $pdo = fixture();
    $siri = frm_v2_intake_assign('AP1', '264');
    foreach (['P2', 'P3', 'P4'] as $code) {
        $pdo->exec("INSERT INTO prog_intake VALUES ('264', '$code', 1)");
        $pdo->exec("INSERT INTO kuinsql._program (kod_prog, kod_tahap) VALUES ('$code', 4)");
    }
    $choices = [1 => 'NEWPROG', 2 => 'P2', 3 => 'P3', 4 => 'P4'];
    frm_v2_programme_save('AP1', $siri, $choices);
    check(frm_v2_programme_choices($pdo, 'AP1', $siri) === $choices, 'Ranked choices not saved.');
    frm_v2_programme_save('AP1', $siri, $choices);
    check((int) $pdo->query('SELECT COUNT(*) FROM prog_mohon')->fetchColumn() === 5, 'Repeated save duplicated rows.');
    check((int) $pdo->query("SELECT no_siri FROM siri_mohon WHERE sesi_intake = '264'")->fetchColumn() === 1001, 'Programme step allocated a number.');
    frm_v2_programme_save('AP1', $siri, [1 => 'P2', 2 => '', 3 => '', 4 => '']);
    check(frm_v2_programme_choices($pdo, 'AP1', $siri) === [1 => 'P2'], 'Choice changes not saved.');
    check(frm_v2_programme_choices($pdo, 'AP1', 'K2623141') === [1 => 'OLD'], 'Old choices changed.');
};
$tests['programme validation rejects missing first duplicate gaps and foreign intake programmes'] = function () {
    $pdo = fixture();
    $siri = frm_v2_intake_assign('AP1', '264');
    $pdo->exec("INSERT INTO prog_intake VALUES ('262', 'OTHER', 1)");
    $pdo->exec("INSERT INTO kuinsql._program (kod_prog, kod_tahap) VALUES ('OTHER', 4)");
    foreach ([
        [1 => '', 2 => '', 3 => '', 4 => ''],
        [1 => 'NEWPROG', 2 => 'NEWPROG', 3 => '', 4 => ''],
        [1 => 'NEWPROG', 2 => '', 3 => 'OTHER', 4 => ''],
        [1 => 'OTHER', 2 => '', 3 => '', 4 => ''],
        [1 => ['bad'], 2 => '', 3 => '', 4 => '']
    ] as $choices) {
        rejected(fn() => frm_v2_programme_save('AP1', $siri, $choices));
        check(frm_v2_programme_choices($pdo, 'AP1', $siri) === [], 'Invalid choices saved.');
    }
    $pdo->exec("UPDATE siri_mohon SET aktif = 0 WHERE sesi_intake = '264'");
    rejected(fn() => frm_v2_programme_save('AP1', $siri, [1 => 'NEWPROG', 2 => '', 3 => '', 4 => '']));
};
$tests['programme write failure preserves the previously generated number'] = function () {
    $pdo = fixture();
    $siri = frm_v2_intake_assign('AP1', '264');
    $pdo->exec("CREATE TRIGGER fail_programme BEFORE INSERT ON prog_mohon BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
    rejected(fn() => frm_v2_programme_save('AP1', $siri, [1 => 'NEWPROG', 2 => '', 3 => '', 4 => '']));
    check(frm_v2_programme_choices($pdo, 'AP1', $siri) === [], 'Programme not rolled back.');
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 2, 'Generated application lost.');
    check($_SESSION['siri_mohon'] === $siri, 'Generated session number lost.');
};
$tests['ownership is enforced for both steps and programme-before-intake is rejected'] = function () {
    $pdo = fixture('NEW_AP1');
    rejected(fn() => frm_v2_programme_save('AP1', 'NEW_AP1', [1 => 'NEWPROG', 2 => '', 3 => '', 4 => '']));
    $siri = frm_v2_intake_assign('AP1', '264');
    $pdo->exec("INSERT INTO iform_login VALUES ('AP2')");
    rejected(fn() => frm_v2_programme_save('AP2', $siri, [1 => 'NEWPROG', 2 => '', 3 => '', 4 => '']));
    rejected(fn() => frm_v2_intake_assign('AP2', '264'));
    check(frm_v2_intake_applications($pdo, 'AP2') === [], 'Foreign application leaked.');
};

$tests['intake page lists offerings and only selection allocates number; Next is navigation'] = function () {
    if (!defined('FRM_V2_BASE_PATH')) {
        define('FRM_V2_BASE_PATH', dirname(__DIR__));
        define('FRM_V2_VIEWS_PATH', FRM_V2_BASE_PATH . '/views');
        require FRM_V2_BASE_PATH . '/helpers/security.php';
        require FRM_V2_BASE_PATH . '/helpers/language.php';
    }
    $pdo = fixture();
    $data = frm_v2_intake_build_page(frm_v2_intake_default_data([], 'intake'), 'AP1');
    extract($data);
    ob_start();
    include FRM_V2_VIEWS_PATH . '/intake/index.php';
    $html = ob_get_clean();
    check(str_contains($html, 'type="radio"') && str_contains($html, 'this.form.requestSubmit()'), 'Immediate intake selection missing.');
    check(str_contains($html, 'Program Ujian'), 'Offered programmes missing.');
    check(!str_contains($html, '<select') && !str_contains($html, 'name="kod_prog"'), 'Intake page contains programme choice controls.');
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Page read allocated a number.');
    frm_v2_intake_assign('AP1', '264');
    extract(frm_v2_intake_build_page($data, 'AP1'));
    ob_start();
    include FRM_V2_VIEWS_PATH . '/intake/index.php';
    $html = ob_get_clean();
    check(str_contains($html, 'K2641000'), 'Generated number not visible before Next.');
    check(str_contains($html, 'href="index.php?route=programme"'), 'Next is not a programme-page link.');
};
$tests['programme page renders four ranked fields limited to assigned intake'] = function () {
    $pdo = fixture();
    $siri = frm_v2_intake_assign('AP1', '264');
    $pdo->exec("INSERT INTO prog_intake VALUES ('262', 'OTHER', 1)");
    $pdo->exec("INSERT INTO kuinsql._program (kod_prog, kod_tahap) VALUES ('OTHER', 4)");
    $application = frm_v2_programme_application($pdo, 'AP1', $siri);
    $programmes = frm_v2_intake_programmes($application['sesi_intake']);
    $choices = [];
    $error = '';
    ob_start();
    include FRM_V2_VIEWS_PATH . '/programme/index.php';
    $html = ob_get_clean();
    check(substr_count($html, '<select ') === 4, 'Expected choices 1 through 4.');
    check(str_contains($html, 'value="NEWPROG"') && !str_contains($html, 'value="OTHER"'), 'Programme options use the wrong intake.');
    check(str_contains($html, $siri), 'Assigned number not displayed.');
};

foreach ($tests as $name => $test) {
    $test();
    echo 'PASS: ' . $name . PHP_EOL;
}
echo count($tests) . ' regression tests passed.' . PHP_EOL;
