<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }
$routeName = 'intake';
$isEnglish = frm_v2_language() === 'en';
$intakes = isset($intakes) ? $intakes : array();
$assigned = isset($assigned_intake) ? $assigned_intake : null;
$allowApply = !empty($allow_apply);
?>
<!DOCTYPE html>
<html lang="<?php echo $isEnglish ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e(frm_v2_t('Intake Selection')); ?></title>
    <link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
    <link rel="stylesheet" href="assets/application-form.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/application-form.css'); ?>">
</head>
<body>
<?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
<main class="application-page">
    <div class="application-heading">
        <div><h1><?php echo frm_v2_e(frm_v2_t('Intake Selection')); ?></h1>
        <p><?php echo $isEnglish ? 'Select an intake. The programmes offered are listed for your reference.' : 'Pilih sesi kemasukan. Senarai program yang ditawarkan dipaparkan untuk rujukan anda.'; ?></p></div>
        <a href="index.php?route=dashboard"><?php echo frm_v2_e(frm_v2_t('Dashboard')); ?></a>
    </div>
    <?php if (!empty($error)) { ?><div class="application-alert error" role="alert"><?php echo frm_v2_e($error); ?></div><?php } ?>
    <?php if ($assigned) { ?>
        <div class="application-alert" role="status">
            <?php echo $isEnglish ? 'Application number: ' : 'Nombor permohonan: '; ?><strong><?php echo frm_v2_e($siri_mohon); ?></strong><br>
            <?php echo $isEnglish ? 'Your intake has been saved. Click Next to choose programmes 1 to 4.' : 'Sesi kemasukan anda telah disimpan. Tekan Seterusnya untuk memilih program 1 hingga 4.'; ?>
        </div>
    <?php } else { ?>
        <p class="application-help"><?php echo $isEnglish ? 'Selecting an intake immediately saves it and generates your application number.' : 'Apabila anda memilih sesi, pilihan terus disimpan dan nombor permohonan dijana.'; ?></p>
    <?php } ?>
    <?php foreach ($intakes as $intake) {
        $selected = $assigned && frm_v2_intake_is_current_intake($siri_mohon, $intake['sesi_intake']);
    ?>
        <section class="intake-offering<?php echo $selected ? ' selected' : ''; ?>">
            <div class="intake-caption">
                <form method="post" action="index.php?route=intake">
                    <?php echo frm_v2_csrf_field(); ?>
                    <input type="hidden" name="selectIntake" value="1">
                    <label class="intake-option">
                        <input type="radio" name="sesi_intake" value="<?php echo frm_v2_e($intake['sesi_intake']); ?>" onchange="this.form.requestSubmit()"<?php echo $selected ? ' checked' : ''; ?><?php echo empty($intake['on_app']) ? ' disabled' : ''; ?>>
                        <span><strong><?php echo frm_v2_e($intake['nama_intake']); ?></strong>
                        <small><?php echo $isEnglish ? 'Closing date: ' : 'Tarikh tutup: '; echo frm_v2_e(date('d/m/Y', strtotime($intake['tarikh_tamat']))); ?></small>
                        <?php if ($selected) { ?><small class="intake-saved"><?php echo $isEnglish ? 'Selected intake' : 'Sesi yang dipilih'; ?></small><?php } ?></span>
                    </label>
                    <?php if (!empty($intake['on_app'])) { ?><noscript><button type="submit"><?php echo $isEnglish ? 'Select intake' : 'Pilih sesi'; ?></button></noscript><?php } ?>
                </form>
            </div>
            <div class="intake-programmes">
                <h2><?php echo frm_v2_e(frm_v2_t('Open Programmes')); ?></h2>
                <ul>
                <?php foreach ($intake['programmes'] as $programme) { ?>
                    <li><?php echo frm_v2_e($programme[$isEnglish ? 'namaprog_eng' : 'namaprog_bm']); ?></li>
                <?php } ?>
                </ul>
                <?php if (empty($intake['programmes'])) { ?><p class="application-help"><?php echo $isEnglish ? 'No programmes available.' : 'Tiada program tersedia.'; ?></p><?php } ?>
            </div>
        </section>
    <?php } ?>
    <?php if (!$intakes) { ?><div class="application-alert"><?php echo frm_v2_e(frm_v2_t('No active intake is currently available.')); ?></div><?php } ?>
    <div class="application-footer">
        <a href="index.php?route=dashboard"><?php echo frm_v2_e(frm_v2_t('Back')); ?></a>
        <?php if ($assigned) { ?>
            <a class="application-next" href="index.php?route=programme"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</a>
        <?php } else { ?>
            <span class="application-help"><?php echo frm_v2_e(frm_v2_t('Please select an intake before continuing.')); ?></span>
        <?php } ?>
    </div>
</main>
</body>
</html>
