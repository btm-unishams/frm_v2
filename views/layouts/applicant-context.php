<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}
if (isset($_SESSION['user'], $_SESSION['id_mohon']) && $_SESSION['user'] !== '' && $_SESSION['id_mohon'] !== '') {
    $contextOwner = $_SESSION['id_mohon'];
    $contextLogin = $_SESSION['user'];
    $contextName = isset($_SESSION['applicant_name']) ? $_SESSION['applicant_name'] : '';
    if ($contextName === '' && function_exists('frm_v2_dashboard_fetch_applicant_name')) {
        $contextName = frm_v2_dashboard_fetch_applicant_name($contextOwner);
        if ($contextName !== '') {
            $_SESSION['applicant_name'] = $contextName;
        }
    }
?>
<section class="applicant-context" aria-label="<?php echo frm_v2_language() === 'en' ? 'Applicant details' : 'Maklumat pemohon'; ?>">
    <span class="context-avatar" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 22v-2a8 8 0 0116 0v2"/></svg></span>
    <div class="context-name"><span><?php echo frm_v2_e(frm_v2_t('Applicant Name')); ?></span><strong><?php echo frm_v2_e($contextName !== '' ? $contextName : '-'); ?></strong></div>
    <dl class="context-identifiers">
        <div><dt><?php echo frm_v2_e(frm_v2_t('Application ID')); ?></dt><dd><?php echo frm_v2_e($contextOwner); ?></dd></div>
        <div><dt><?php echo frm_v2_e(frm_v2_t('Login ID')); ?></dt><dd><?php echo frm_v2_e($contextLogin); ?></dd></div>
    </dl>
    <a class="context-logout" href="index.php?route=logout"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4H4v16h5M14 8l4 4-4 4M8 12h10"/></svg><?php echo frm_v2_language() === 'en' ? 'Log Out' : 'Log Keluar'; ?></a>
</section>
<?php } ?>
