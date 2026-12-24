<?php
// Offline regression tests on PHP 8.4; no application configuration or real DB is loaded.
define('FRM_V2', true);
date_default_timezone_set('Asia/Kuala_Lumpur');
require dirname(__DIR__) . '/controllers/intake.php';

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
    $pdo->exec('CREATE TABLE siri_mohon (sesi_intake TEXT, huruf TEXT, no_siri INTEGER, aktif INTEGER, tarikh_mula TEXT, tarikh_tamat TEXT)');
    $pdo->exec('CREATE TABLE prog_mohon (id_mohon TEXT, siri_mohon TEXT, kod_prog TEXT, pilihan INTEGER)');
    $pdo->exec('CREATE TABLE prog_intake (intake TEXT, kod_prog TEXT, aktif INTEGER)');
    $pdo->exec('CREATE TABLE kuinsql._program (kod_prog TEXT, kod_tahap INTEGER)');
    $stmt = $pdo->prepare('INSERT INTO iform_bio (sirimohon, id_mohon, name, dt_add, status_mohon) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$oldSiri, 'AP1', 'Test Applicant', '2026-06-07 10:00:00', 'NOF']);
    $stmt = $pdo->prepare('INSERT INTO siri_mohon VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute(['262', 'K', 4000, 0, '2020-01-01', $closing ?? date('Y-m-d', strtotime('-1 day'))]);
    $stmt->execute(['264', 'K', 1000, 1, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+1 day'))]);
    $pdo->exec("INSERT INTO prog_mohon VALUES ('AP1', " . $pdo->quote($oldSiri) . ", 'OLD', 1)");
    $pdo->exec("INSERT INTO prog_intake VALUES ('264', 'NEWPROG', 1)");
    $pdo->exec("INSERT INTO kuinsql._program VALUES ('NEWPROG', 4)");
    $GLOBALS['test_pdo'] = $pdo;
    return $pdo;
}
function rejected($callback)
{
    try { $callback(); } catch (Exception $e) { return; }
    throw new RuntimeException('Expected submission to be rejected.');
}

$tests = array();
$tests['ended intake creates a new incomplete application and retains old outcome'] = function () {
    $pdo = fixture();
    frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG');
    $rows = $pdo->query('SELECT * FROM iform_bio ORDER BY sirimohon')->fetchAll();
    check(count($rows) === 2, 'Expected two applications.');
    check($rows[0]['sirimohon'] === 'K2623141' && $rows[0]['status_mohon'] === 'NOF', 'Old application changed.');
    check($rows[1]['sirimohon'] === 'K2641000' && $rows[1]['status_mohon'] === 'INC', 'New application missing or wrong status.');
    check($rows[1]['name'] === 'Test Applicant', 'Personal details were not copied.');
    check((int) $pdo->query("SELECT no_siri FROM siri_mohon WHERE sesi_intake = '264'")->fetchColumn() === 1001, 'Counter incorrect.');
    check((int) $pdo->query('SELECT COUNT(*) FROM prog_mohon')->fetchColumn() === 2, 'Programme history changed.');
    check($_SESSION['siri_mohon'] === 'K2641000', 'Session not updated.');
    // Repeated request must be idempotent.
    frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG');
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 2, 'Duplicate application.');
    check((int) $pdo->query('SELECT COUNT(*) FROM prog_mohon')->fetchColumn() === 2, 'Duplicate programme.');
    check((int) $pdo->query("SELECT no_siri FROM siri_mohon WHERE sesi_intake = '264'")->fetchColumn() === 1001, 'Counter incremented again.');
};
$tests['closing today and future intake both block reapplication'] = function () {
    foreach ([date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))] as $closing) {
        $pdo = fixture('K2623141', $closing);
        rejected(fn() => frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG'));
        check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Unexpected application.');
    }
};
$tests['unknown or invalid historical closing dates block reapplication'] = function () {
    foreach (['', '0000-00-00', '2026-02-30'] as $closing) {
        fixture('K2623141', $closing);
        rejected(fn() => frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG'));
    }
    $pdo = fixture();
    $pdo->exec("DELETE FROM siri_mohon WHERE sesi_intake = '262'");
    rejected(fn() => frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG'));
};
$tests['new account assigns its draft without cloning'] = function () {
    $pdo = fixture('NEW_AP1');
    frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG');
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Draft was cloned.');
    check($pdo->query('SELECT sirimohon FROM iform_bio')->fetchColumn() === 'K2641000', 'Draft not assigned.');
};
$tests['target availability and programme eligibility are checked'] = function () {
    fixture();
    rejected(fn() => frm_v2_intake_confirm_programme('AP1', '999', 'NEWPROG'));
    foreach (["UPDATE siri_mohon SET aktif = 0 WHERE sesi_intake = '264'", "UPDATE siri_mohon SET tarikh_tamat = '2020-01-01' WHERE sesi_intake = '264'", 'DELETE FROM prog_intake'] as $sql) {
        $pdo = fixture();
        $pdo->exec($sql);
        rejected(fn() => frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG'));
        check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Unexpected application.');
    }
};
$tests['same intake with another programme cannot create a second application'] = function () {
    $pdo = fixture('K2642222');
    rejected(fn() => frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG'));
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Duplicate intake.');
};
$tests['older unexpired application still blocks when latest is expired'] = function () {
    $pdo = fixture();
    $pdo->exec("INSERT INTO siri_mohon SELECT '265', huruf, no_siri, aktif, tarikh_mula, tarikh_tamat FROM siri_mohon WHERE sesi_intake = '264'");
    $pdo->exec("INSERT INTO iform_bio (sirimohon, id_mohon, dt_add) VALUES ('K2652222', 'AP1', '2025-01-01')");
    rejected(fn() => frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG'));
};
$tests['write failure rolls back the cloned application and programme'] = function () {
    $pdo = fixture();
    $pdo->exec("CREATE TRIGGER fail_programme BEFORE INSERT ON prog_mohon BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
    rejected(fn() => frm_v2_intake_confirm_programme('AP1', '264', 'NEWPROG'));
    check((int) $pdo->query('SELECT COUNT(*) FROM iform_bio')->fetchColumn() === 1, 'Clone not rolled back.');
    check((int) $pdo->query("SELECT no_siri FROM siri_mohon WHERE sesi_intake = '264'")->fetchColumn() === 1000, 'Counter changed.');
    check($_SESSION['siri_mohon'] === 'foreign-value', 'Session changed after rollback.');
};
$tests['another owner cannot submit or borrow application history'] = function () {
    $pdo = fixture();
    rejected(fn() => frm_v2_intake_confirm_programme('AP2', '264', 'NEWPROG'));
    check(frm_v2_intake_applications($pdo, 'AP2') === [], 'Another owner history leaked.');
};

foreach ($tests as $name => $test) {
    $test();
    echo 'PASS: ' . $name . PHP_EOL;
}
echo count($tests) . ' regression tests passed.' . PHP_EOL;
