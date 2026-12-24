<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = isset($title) ? $title : 'Intake Selection';
$routeName = 'intake';
$sirimohon = isset($siri_mohon) ? $siri_mohon : '';
$allowApply = !empty($allow_apply);
$intakes = isset($intakes) && is_array($intakes) ? $intakes : array();
$isEnglish = frm_v2_language() === 'en';
$availableIntakes = array();
$catalogue = array();
foreach ($intakes as $intake) {
    if (empty($intake['on_app']) || empty($intake['programmes'])) { continue; }
    $code = (string) $intake['sesi_intake'];
    $availableIntakes[$code] = $intake;
    $catalogue[$code] = array(
        'closing' => ($isEnglish ? 'Closing date: ' : 'Tarikh tutup: ') . date('d/m/Y', strtotime($intake['tarikh_tamat'])),
        'programmes' => array()
    );
    foreach ($intake['programmes'] as $programme) {
        $catalogue[$code]['programmes'][] = array(
            'code' => (string) $programme['kod_prog'],
            'name' => $programme[$isEnglish ? 'namaprog_eng' : 'namaprog_bm']
        );
    }
}
$postedIntake = isset($_POST['sesi_intake']) && is_string($_POST['sesi_intake']) ? $_POST['sesi_intake'] : '';
$selectedIntake = isset($availableIntakes[$postedIntake]) ? $postedIntake : '';
if ($selectedIntake === '' && count($availableIntakes) === 1) {
    $selectedIntake = (string) array_key_first($availableIntakes);
}
$postedProgramme = isset($_POST['kod_prog']) && is_string($_POST['kod_prog']) ? $_POST['kod_prog'] : '';
?>
<!DOCTYPE html>
<html lang="<?php echo $isEnglish ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></title>
    <link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
    <style>
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; }
        .intake-page { max-width: 760px; margin: 36px auto; padding: 32px; background: var(--surface); border: 1px solid var(--border); border-top: 4px solid var(--primary); border-radius: 18px; box-shadow: 0 12px 40px rgba(59,50,74,.06); }
        .intake-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; margin-bottom: 26px; }
        .intake-heading h1 { margin: 0; font-size: 26px; line-height: 1.3; }
        .intake-heading a { white-space: nowrap; font-size: 13px; padding-top: 5px; }
        .intake-intro { margin: 8px 0 0; color: var(--muted); font-size: 14px; }
        .intake-field { margin-bottom: 24px; min-width: 0; }
        .intake-field label { display: block; font-size: 14px; font-weight: bold; margin-bottom: 8px; }
        .intake-field select { display: block; width: 100%; max-width: 100%; min-height: 48px; padding: 10px 36px 10px 12px; font-size: 14px; }
        .intake-field select:disabled { background: #f6f4f8; color: var(--muted); cursor: not-allowed; }
        .intake-help { font-size: 12px; color: var(--muted); margin: 8px 0 0; }
        .intake-selection { margin: 10px 0 0; font-size: 14px; overflow-wrap: anywhere; color: var(--link); }
        .intake-footer { border-top: 1px solid var(--border); padding-top: 22px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .intake-footer p { margin: 0; font-size: 12px; color: var(--muted); max-width: 400px; }
        .intake-footer button { flex-shrink: 0; min-width: 140px; }
        .intake-footer button:disabled { opacity: .5; cursor: not-allowed; }
        .intake-alert { padding: 14px 16px; margin-bottom: 22px; border: 1px solid var(--border); border-radius: 10px; font-size: 14px; }
        .intake-alert.error { background: var(--danger-bg); border-color: var(--danger-border); }
        .intake-alert.success { background: var(--success-bg); border-color: var(--success-border); }
        .intake-page .notice { padding: 20px; background: var(--tint); border-radius: 12px; }
        .intake-page .notice button { margin: 4px 8px 4px 0; }
        @media (max-width: 600px) {
            .intake-page { margin: 20px 12px; padding: 22px 18px; }
            .intake-heading { flex-direction: column; gap: 10px; }
            .intake-heading h1 { font-size: 23px; }
            .intake-footer { flex-direction: column; align-items: stretch; }
            .intake-footer button { width: 100%; }
        }
    </style>
</head>
<body>
<?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
<main class="intake-page">
    <div class="intake-heading">
        <div>
            <h1><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></h1>
            <p class="intake-intro"><?php echo $isEnglish ? 'Choose your intake and the programme you wish to apply for.' : 'Pilih sesi kemasukan dan program pengajian anda.'; ?></p>
        </div>
        <a href="index.php?route=dashboard"><?php echo $isEnglish ? 'Back to dashboard' : 'Kembali ke halaman utama'; ?></a>
    </div>

    <?php if (!empty($message)) { ?>
        <div class="intake-alert success" role="status"><?php echo frm_v2_e($message); ?></div>
    <?php } ?>
    <?php if (!empty($error)) { ?>
        <div class="intake-alert error" role="alert"><?php echo frm_v2_e($error); ?></div>
    <?php } ?>

    <?php require FRM_V2_VIEWS_PATH . '/layouts/pending-selection.php'; ?>

    <?php if (empty($pending_selection)) { ?>
        <?php if (!$allowApply) { ?>
            <div class="intake-alert"><?php echo frm_v2_e(frm_v2_t('You have an application whose intake has not ended, or its closing date could not be verified. Continue your application or contact admin to check the intake.')); ?></div>
            <p class="intake-help"><?php echo frm_v2_e(frm_v2_t('Application ID')); ?>: <strong><?php echo frm_v2_e($sirimohon); ?></strong></p>
            <div class="intake-footer">
                <p></p>
                <a href="index.php?route=dashboard"><?php echo $isEnglish ? 'Continue application' : 'Teruskan permohonan'; ?> &rarr;</a>
            </div>
        <?php } elseif (!$availableIntakes) { ?>
            <div class="intake-alert"><?php echo $isEnglish ? 'No intake with available programmes is currently open.' : 'Tiada sesi kemasukan dengan program tersedia yang dibuka buat masa ini.'; ?></div>
        <?php } else { ?>
            <form method="post" action="index.php?route=intake" id="intake-choice-form">
                <?php echo frm_v2_csrf_field(); ?>
                <div class="intake-field">
                    <label for="intake-choice"><?php echo $isEnglish ? 'Intake' : 'Sesi kemasukan'; ?></label>
                    <select name="sesi_intake" id="intake-choice" required aria-describedby="intake-closing">
                        <option value=""><?php echo $isEnglish ? 'Select an intake' : 'Pilih sesi kemasukan'; ?></option>
                        <?php foreach ($availableIntakes as $code => $intake) { ?>
                            <option value="<?php echo frm_v2_e($code); ?>"<?php echo (string) $code === $selectedIntake ? ' selected' : ''; ?>><?php echo frm_v2_e($intake['nama_intake']); ?></option>
                        <?php } ?>
                    </select>
                    <p class="intake-help" id="intake-closing" aria-live="polite"><?php echo $selectedIntake !== '' ? frm_v2_e($catalogue[$selectedIntake]['closing']) : ''; ?></p>
                </div>
                <div class="intake-field">
                    <label for="programme-choice"><?php echo $isEnglish ? 'Programme of study' : 'Program pengajian'; ?></label>
                    <select name="kod_prog" id="programme-choice" required aria-describedby="programme-selection"<?php echo $selectedIntake === '' ? ' disabled' : ''; ?>>
                        <option value=""><?php echo $isEnglish ? 'Select a programme' : 'Pilih program pengajian'; ?></option>
                        <?php if ($selectedIntake !== '') { foreach ($catalogue[$selectedIntake]['programmes'] as $programme) { ?>
                            <option value="<?php echo frm_v2_e($programme['code']); ?>"<?php echo $programme['code'] === $postedProgramme ? ' selected' : ''; ?>><?php echo frm_v2_e($programme['name']); ?></option>
                        <?php } } ?>
                    </select>
                    <p class="intake-selection" id="programme-selection" aria-live="polite"></p>
                </div>
                <noscript><p><?php echo $isEnglish ? 'Enable JavaScript to update the programme list when changing intake.' : 'Aktifkan JavaScript untuk mengemas kini senarai program apabila menukar sesi kemasukan.'; ?></p></noscript>
                <div class="intake-footer">
                    <p><?php echo $isEnglish ? 'Your previous application history will be retained.' : 'Sejarah permohonan terdahulu anda akan dikekalkan.'; ?></p>
                    <button type="submit" name="chooseProgramme" value="1" id="intake-continue"><?php echo $isEnglish ? 'Continue' : 'Teruskan'; ?> &rarr;</button>
                </div>
            </form>
            <script>
            (function () {
                var catalogue = <?php echo json_encode((object) $catalogue, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                var intake = document.getElementById('intake-choice');
                var programme = document.getElementById('programme-choice');
                var closing = document.getElementById('intake-closing');
                var selection = document.getElementById('programme-selection');
                var next = document.getElementById('intake-continue');
                var placeholder = <?php echo json_encode($isEnglish ? 'Select a programme' : 'Pilih program pengajian'); ?>;
                function updateSelection() {
                    selection.textContent = programme.value ? programme.options[programme.selectedIndex].textContent : '';
                    next.disabled = !intake.value || !programme.value;
                }
                intake.addEventListener('change', function () {
                    var entry = catalogue[intake.value];
                    programme.replaceChildren(new Option(placeholder, ''));
                    programme.disabled = !entry;
                    closing.textContent = entry ? entry.closing : '';
                    if (entry) {
                        entry.programmes.forEach(function (item) {
                            programme.add(new Option(item.name, item.code));
                        });
                    }
                    updateSelection();
                });
                programme.addEventListener('change', updateSelection);
                updateSelection();
            }());
            </script>
        <?php } ?>
    <?php } ?>
</main>
</body>
</html>
