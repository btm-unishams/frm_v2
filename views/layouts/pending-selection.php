<?php if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }
$savedSelection = isset($pending_selection) ? $pending_selection : null;
if ($savedSelection) {
    $savedNameKey = frm_v2_language() === 'en' ? 'namaprog_eng' : 'namaprog_bm'; ?>
<div class="notice">
    <p><strong><?php echo frm_v2_language() === 'en' ? 'Your selected programme and intake' : 'Program dan sesi kemasukan pilihan anda'; ?></strong></p>
    <strong><?php echo frm_v2_e($savedSelection[$savedNameKey]); ?></strong><br>
    <?php echo frm_v2_e($savedSelection['nama_intake']); ?><br>
    <small><?php echo frm_v2_language() === 'en' ? 'Closing date: ' : 'Tarikh tutup: '; echo frm_v2_e(date('d/m/Y', strtotime($savedSelection['tarikh_tamat']))); ?></small>
    <?php if (isset($routeName) && $routeName === 'intake') { ?>
    <p><strong><?php echo frm_v2_language() === 'en' ? 'Would you like to continue with this application?' : 'Adakah anda ingin teruskan dengan permohonan ini?'; ?></strong></p>
    <form method="post" action="index.php?route=intake">
        <?php echo frm_v2_csrf_field(); ?>
        <?php if (!empty($allowApply)) { ?>
        <button type="submit" name="confirmSelection" value="1"><?php echo frm_v2_language() === 'en' ? 'Yes, continue' : 'Ya, teruskan'; ?></button>
        <?php } else { ?>
        <p><?php echo frm_v2_language() === 'en' ? 'Your application already has an assigned intake. Please contact the administrator to change it.' : 'Permohonan anda sudah mempunyai sesi kemasukan. Sila hubungi pentadbir untuk menukarnya.'; ?></p>
        <?php } ?>
        <button type="submit" name="declineSelection" value="1"><?php echo frm_v2_language() === 'en' ? 'No, choose again' : 'Tidak, pilih semula'; ?></button>
    </form>
    <?php } ?>
    <?php if (isset($routeName) && $routeName === 'dashboard') { ?>
    <a class="hero-primary" href="index.php?route=intake"><?php echo frm_v2_language() === 'en' ? 'Continue application' : 'Teruskan permohonan'; ?> <span aria-hidden="true">→</span></a>
    <?php } ?>
</div>
<?php } elseif ($savedSelection === false) { ?>
<div class="notice"><?php echo frm_v2_language() === 'en' ? 'Your earlier selection cannot currently be confirmed. Please check the available programmes and intakes.' : 'Pilihan terdahulu anda belum dapat disahkan. Sila semak program dan sesi kemasukan yang tersedia.'; ?> <a href="index.php?route=home&amp;step=citizenship"><?php echo frm_v2_language() === 'en' ? 'Check choices' : 'Semak pilihan'; ?></a></div>
<?php } ?>
