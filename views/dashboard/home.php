<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = isset($title) ? $title : 'Dashboard';
$routeName = isset($route) ? $route : 'dashboard';
?>
<!DOCTYPE html>
<html lang="<?php echo frm_v2_language() === 'en' ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></title>
    <style>body{margin:0;font:16px/1.55 Arial,Helvetica,sans-serif;color:var(--text);background:var(--background)}</style>
<link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
</head>
<body><?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
    <main class="page applicant-dashboard">
<?php if (isset($_GET['application_saved'])) { ?>
<div class="notice"><?php echo frm_v2_language() === 'en' ? 'Your intake and programme choice have been saved. Application number: ' : 'Sesi kemasukan dan program pilihan anda telah disimpan. Nombor permohonan: '; echo frm_v2_e(isset($_SESSION['siri_mohon']) ? $_SESSION['siri_mohon'] : ''); ?></div>
<?php } ?>
<?php require FRM_V2_VIEWS_PATH . '/layouts/pending-selection.php'; ?>
        <div class="dashboard-heading">
            <div><p class="dashboard-kicker"><?php echo frm_v2_language() === 'en' ? 'APPLICANT PORTAL' : 'PORTAL PEMOHON'; ?></p>
            <h1><?php echo frm_v2_language() === 'en' ? 'Your application' : 'Permohonan anda'; ?></h1>
            <p class="dashboard-subtitle"><?php echo frm_v2_language() === 'en' ? 'Manage your details and application here.' : 'Urus maklumat diri dan permohonan anda di sini.'; ?></p></div>
        </div>
        <section aria-labelledby="application-sections">
            <p><a class="dashboard-logout" href="index.php?route=history"><span aria-hidden="true">↺</span> <?php echo frm_v2_language() === 'en' ? 'Application history' : 'Sejarah permohonan'; ?></a></p>
            <div class="dashboard-section-heading"><h2 id="application-sections"><?php echo frm_v2_language() === 'en' ? 'Application sections' : 'Bahagian permohonan'; ?></h2><span><?php echo frm_v2_language() === 'en' ? 'Select a section' : 'Pilih bahagian'; ?></span></div>
            <div class="application-menu">
            <?php
            $sections = array(
                array('intake', 'Intake', 'Pilih sesi dan lihat program yang ditawarkan.', 'Choose an intake and view its available programmes.'),
                array('biodata', 'Biodata', 'Maklumat peribadi dan untuk dihubungi.', 'Personal and contact details.'),
                array('programme', 'Programme', 'Pilihan program pengajian anda.', 'Your study programme choices.'),
                array('education', 'Education', 'Maklumat kelayakan akademik.', 'Academic qualifications.'),
                array('attachment', 'Attachment', 'Dokumen sokongan permohonan.', 'Supporting application documents.'),
                array('declaration', 'Declaration', 'Semakan dan pengakuan pemohon.', 'Application review and declaration.')
            );
            foreach ($sections as $index => $section) { ?>
                <a class="application-menu-card" href="index.php?route=<?php echo frm_v2_e($section[0]); ?>">
                    <span class="section-number" aria-hidden="true"><?php echo sprintf('%02d', $index + 1); ?></span>
                    <span class="section-copy"><strong><?php echo frm_v2_e(frm_v2_t($section[1])); ?></strong><span><?php echo frm_v2_e(frm_v2_language() === 'en' ? $section[3] : $section[2]); ?></span>
                    <?php if (!in_array($section[0], array('intake', 'programme', 'education'), true)) { ?><small><?php echo frm_v2_language() === 'en' ? 'In development' : 'Dalam pembangunan'; ?></small><?php } ?></span>
                    <span class="section-arrow" aria-hidden="true">→</span>
                </a>
            <?php } ?>
            </div>
        </section>
        <p class="dashboard-footnote"><?php echo frm_v2_language() === 'en' ? 'Application status and progress tracking are not yet available.' : 'Semakan status dan kemajuan permohonan belum tersedia.'; ?></p>
    </main>
</body>
</html>
