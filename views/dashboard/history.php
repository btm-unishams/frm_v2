<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }
$english = frm_v2_language() === 'en';
$historyTitle = $english ? 'Application history' : 'Sejarah permohonan';
?>
<!DOCTYPE html>
<html lang="<?php echo $english ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e($historyTitle); ?> | UniSHAMS</title>
    <style>body{margin:0;font:16px/1.55 Arial,Helvetica,sans-serif;color:var(--text);background:var(--background)}</style>
    <link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
</head>
<body>
<?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
<main class="page applicant-dashboard">
    <div class="dashboard-heading"><div><p class="dashboard-kicker"><?php echo $english ? 'APPLICANT PORTAL' : 'PORTAL PEMOHON'; ?></p>
        <h1><?php echo frm_v2_e($historyTitle); ?></h1>
        <p class="dashboard-subtitle"><?php echo $english ? 'Your application records, most recent first.' : 'Rekod permohonan anda, yang terkini dipaparkan dahulu.'; ?></p>
    </div><a class="dashboard-logout" href="index.php?route=dashboard"><?php echo $english ? 'Back to dashboard' : 'Kembali ke halaman utama'; ?></a></div>
    <?php if ($error) { ?>
        <div class="notice"><?php echo $english ? 'Application history could not be loaded. Please try again later.' : 'Sejarah permohonan tidak dapat dimuatkan. Sila cuba lagi kemudian.'; ?></div>
    <?php } elseif (!$applications) { ?>
        <div class="notice"><?php echo $english ? 'No application records found.' : 'Tiada rekod permohonan ditemui.'; ?></div>
    <?php } else { foreach ($applications as $application) { ?>
        <article class="history-record">
            <div class="dashboard-section-heading"><h2><?php echo frm_v2_e($application['sirimohon']); ?></h2>
                <span><?php $timestamp = strtotime($application['dt_add']); echo $timestamp && substr($application['dt_add'], 0, 4) !== '0000' ? frm_v2_e(date('d/m/Y H:i', $timestamp)) : '—'; ?></span>
            </div>
            <p class="dashboard-subtitle"><?php echo frm_v2_e($application['nama_intake'] ? $application['nama_intake'] : ($english ? 'Intake not assigned' : 'Sesi kemasukan belum ditetapkan')); ?></p>
            <p class="history-status"><?php echo $english ? 'Status code: ' : 'Kod status: '; echo frm_v2_e($application['status_mohon'] ? $application['status_mohon'] : '—'); ?></p>
            <?php if ($application['programmes']) { ?><ol class="history-programmes">
                <?php foreach ($application['programmes'] as $programme) { $key = $english ? 'namaprog_eng' : 'namaprog_bm'; ?>
                <li value="<?php echo (int) $programme['pilihan']; ?>"><?php echo frm_v2_e($programme[$key] ? $programme[$key] : $programme['kod_prog']); ?></li>
                <?php } ?></ol>
            <?php } else { ?><p class="dashboard-footnote"><?php echo $english ? 'No programme choices recorded.' : 'Belum ada pilihan program direkodkan.'; ?></p><?php } ?>
        </article>
    <?php } } ?>
</main>
</body></html>
