<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }
$routeName = 'programme';
$isEnglish = frm_v2_language() === 'en';
?>
<!DOCTYPE html>
<html lang="<?php echo $isEnglish ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e(frm_v2_t('Programme Choice')); ?></title>
    <link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
    <link rel="stylesheet" href="assets/application-form.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/application-form.css'); ?>">
</head>
<body>
<?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
<main class="application-page">
    <div class="application-heading">
        <div><h1><?php echo frm_v2_e(frm_v2_t('Programme Choice')); ?></h1>
        <p><?php echo $isEnglish ? 'Choose up to four programmes in order of preference.' : 'Pilih sehingga empat program mengikut keutamaan anda.'; ?></p></div>
        <a href="index.php?route=dashboard"><?php echo frm_v2_e(frm_v2_t('Dashboard')); ?></a>
    </div>
    <?php if (!empty($error)) { ?><div class="application-alert error" role="alert"><?php echo frm_v2_e($error); ?></div><?php } ?>
    <?php if (isset($_GET['saved'])) { ?><div class="application-alert" role="status"><?php echo $isEnglish ? 'Your programme choices have been saved.' : 'Pilihan program pengajian anda telah disimpan.'; ?></div><?php } ?>
    <?php if ($application) { ?>
        <div class="application-alert">
            <strong><?php echo frm_v2_e($application['nama_intake']); ?></strong><br>
            <?php echo $isEnglish ? 'Application number: ' : 'Nombor permohonan: '; echo frm_v2_e($application['sirimohon']); ?>
        </div>
        <form method="post" action="index.php?route=programme">
            <?php echo frm_v2_csrf_field(); ?>
            <input type="hidden" name="siri_mohon" value="<?php echo frm_v2_e($application['sirimohon']); ?>">
            <?php for ($rank = 1; $rank <= 4; $rank++) {
                $selected = isset($choices[$rank]) && is_string($choices[$rank]) ? $choices[$rank] : '';
            ?>
                <div class="programme-field">
                    <label for="programme-<?php echo $rank; ?>"><?php echo $isEnglish ? 'Choice ' : 'Pilihan '; echo $rank; ?> <small><?php echo $rank === 1 ? ($isEnglish ? '(Required)' : '(Wajib)') : ($isEnglish ? '(Optional)' : '(Pilihan)'); ?></small></label>
                    <select id="programme-<?php echo $rank; ?>" name="choices[<?php echo $rank; ?>]"<?php echo $rank === 1 ? ' required' : ''; ?> aria-describedby="programme-name-<?php echo $rank; ?>">
                        <option value=""><?php echo frm_v2_e(frm_v2_t('Select')); ?></option>
                        <?php foreach ($programmes as $programme) { ?>
                            <option value="<?php echo frm_v2_e($programme['kod_prog']); ?>"<?php echo (string) $programme['kod_prog'] === $selected ? ' selected' : ''; ?>><?php echo frm_v2_e($programme[$isEnglish ? 'namaprog_eng' : 'namaprog_bm']); ?></option>
                        <?php } ?>
                    </select>
                    <p class="programme-full-name" id="programme-name-<?php echo $rank; ?>" aria-live="polite"></p>
                </div>
            <?php } ?>
            <div class="application-footer" style="justify-content: flex-end">
                <button type="submit" name="saveChoices" value="1"><?php echo $isEnglish ? 'Save' : 'Simpan'; ?></button>
                <button type="submit" name="saveAndNext" value="1"><?php echo frm_v2_e(frm_v2_t('Next')); ?> &rarr;</button>
            </div>
        </form>
        <script>
        document.querySelectorAll('.programme-field select').forEach(function (field) {
            function showName() {
                document.getElementById(field.getAttribute('aria-describedby')).textContent = field.value ? field.options[field.selectedIndex].textContent : '';
            }
            field.addEventListener('change', showName);
            showName();
        });
        </script>
    <?php } ?>
</main>
</body>
</html>
