<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }
$routeName = 'education';
$english = frm_v2_language() === 'en';
$text = function ($bm, $en) use ($english) { return $english ? $en : $bm; };
$value = function ($row, $key) { return isset($row[$key]) && is_scalar($row[$key]) ? (string) $row[$key] : ''; };
$options = function ($rows, $key, $label, $selected) use ($value) {
    foreach ($rows as $row) {
        $code = $value($row, $key);
        echo '<option value="' . frm_v2_e($code) . '"' . ($code === (string) $selected ? ' selected' : '') . '>' . frm_v2_e($value($row, $label)) . '</option>';
    }
};
?>
<!DOCTYPE html>
<html lang="<?php echo $english ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e(frm_v2_t('Education')); ?></title>
    <link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
    <link rel="stylesheet" href="assets/application-form.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/application-form.css'); ?>">
    <link rel="stylesheet" href="assets/education.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/education.css'); ?>">
</head>
<body>
<?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
<main class="application-page academic-flow<?php echo $detailPage ? ' academic-details' : ''; ?>">
    <div class="application-heading">
        <div><p class="academic-step"><?php echo $detailPage ? $text('LANGKAH 2 DARIPADA 2', 'STEP 2 OF 2') : $text('LANGKAH 1 DARIPADA 2', 'STEP 1 OF 2'); ?></p><h1><?php echo frm_v2_e(frm_v2_t('Education')); ?></h1><p><?php echo $detailPage ? $text('Lengkapkan maklumat kelayakan yang dipilih.', 'Complete the details of your selected qualifications.') : $text('Pilih kelayakan akademik yang anda miliki.', 'Select the academic qualifications you hold.'); ?></p></div>
        <a href="index.php?route=dashboard"><?php echo frm_v2_e(frm_v2_t('Dashboard')); ?></a>
    </div>
    <?php if ($error !== '') { ?><div class="application-alert error" role="alert"><?php echo frm_v2_e($error); ?></div><?php } ?>
    <?php if ($application && !$editable) { ?><p class="application-help"><?php echo $text('Permohonan ini tidak dibuka untuk kemas kini rekod akademik.', 'This application is not open for academic record updates.'); ?></p><?php } ?>
