<?php if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); } ?>
<?php $headerHomeUrl = isset($_SESSION['user'], $_SESSION['id_mohon']) && $_SESSION['user'] !== '' && $_SESSION['id_mohon'] !== '' ? 'index.php?route=dashboard' : 'index.php?route=home'; ?>
<header class="system-header"><div class="bar">
    <a class="brand" href="<?php echo frm_v2_e($headerHomeUrl); ?>"><img class="brand-crest" src="assets/unishams-crest.jpg" alt="" width="64" height="64"><span>UniSHAMS<small>Universiti Islam Antarabangsa Sultan Abdul Halim Mu’adzam Shah</small></span></a>
    <nav class="lang" aria-label="<?php echo frm_v2_language() === 'en' ? 'Language' : 'Bahasa'; ?>">
        <a class="home-link" href="<?php echo frm_v2_e($headerHomeUrl); ?>" aria-label="<?php echo frm_v2_language() === 'en' ? 'Home' : 'Laman utama'; ?>" title="<?php echo frm_v2_language() === 'en' ? 'Home' : 'Laman utama'; ?>"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 10.5L12 3l9 7.5M5 9v12h5v-7h4v7h5V9"/></svg></a>
        <?php foreach (array('bm'=>'Bahasa Malaysia', 'en'=>'English') as $code=>$label) { ?>
        <a href="<?php echo frm_v2_e(frm_v2_language_url($code)); ?>" lang="<?php echo $code === 'bm' ? 'ms' : 'en'; ?>" <?php if (frm_v2_language() === $code) { echo 'class="current" aria-current="true"'; } ?>><?php echo $label; ?></a>
        <?php } ?>
    </nav>
</div></header>
<?php require FRM_V2_VIEWS_PATH . '/layouts/applicant-context.php'; ?>
