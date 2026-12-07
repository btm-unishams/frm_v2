<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = isset($title) ? $title : 'Intake Selection';
$routeName = isset($route) ? $route : 'intake';
$idMohon = isset($id_mohon) ? $id_mohon : '';
$sirimohon = isset($siri_mohon) ? $siri_mohon : '';
$allowApply = isset($allow_apply) ? $allow_apply : false;
$intakes = isset($intakes) && is_array($intakes) ? $intakes : array();
$messageText = isset($message) ? $message : '';
$errorText = isset($error) ? $error : '';
?>
<!DOCTYPE html>
<html lang="<?php echo frm_v2_language() === 'en' ? 'en' : 'ms'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></title>
    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background: var(--background);
        }
        .page {
            max-width: 980px;
            margin: 32px auto;
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 24px;
        }
        .topbar {
            display: table;
            width: 100%;
            border-bottom: 1px solid var(--border);
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .topbar-title,
        .topbar-action {
            display: table-cell;
            vertical-align: middle;
        }
        .topbar-action {
            text-align: right;
        }
        h1 {
            margin: 0;
            font-size: 22px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th,
        td {
            border: 1px solid var(--border);
            padding: 8px;
            vertical-align: top;
        }
        th {
            background: var(--tint);
        }
        .message {
            background: var(--success-bg);
            border: 1px solid var(--success-border);
            padding: 12px;
            margin-bottom: 16px;
        }
        .error {
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            padding: 12px;
            margin-bottom: 16px;
        }
        .muted {
            color: var(--muted);
            font-size: 13px;
        }
        .applied {
            color: var(--danger);
            font-weight: bold;
        }
        .actions {
            margin-top: 18px;
            text-align: center;
        }
    </style>
<link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
</head>
<body><?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
    <main class="page">
<?php require FRM_V2_VIEWS_PATH . '/layouts/pending-selection.php'; ?>
        <div class="topbar">
            <div class="topbar-title">
                <h1><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></h1>
                
            </div>
            <div class="topbar-action">
                <a href="index.php?route=dashboard"><?php echo frm_v2_e(frm_v2_t('Dashboard')); ?></a>
                |
                <a href="index.php?route=logout"><?php echo frm_v2_e(frm_v2_t('Logout')); ?></a>
            </div>
        </div>

        <?php if ($messageText !== '') { ?>
            <div class="message"><?php echo frm_v2_e($messageText); ?></div>
        <?php } ?>

        <?php if ($errorText !== '') { ?>
            <div class="error"><?php echo frm_v2_e($errorText); ?></div>
        <?php } ?>

        <?php if (empty($pending_selection)) { ?>
        <?php if ($allowApply) { ?>
            <p><?php echo frm_v2_e(frm_v2_t('Please choose one available intake to continue your application. After an intake is assigned, changes must be handled by admin.')); ?></p>
        <?php } else { ?>
            <p><?php echo frm_v2_e(frm_v2_t('Your application already has an assigned intake. Please contact admin if the intake needs to be changed.')); ?></p>
        <?php } ?>

        <table>
            <tr>
                <th width="5%">#</th>
                <th width="25%"><?php echo frm_v2_e(frm_v2_t('Intake')); ?></th>
                <th><?php echo frm_v2_e(frm_v2_t('Open Programmes')); ?></th>
            </tr>
            <?php if (count($intakes) > 0) {
                $count = 1;
                foreach ($intakes as $intake) {
                    $programmes = isset($intake['programmes']) && is_array($intake['programmes']) ? $intake['programmes'] : array();
                    $onApp = isset($intake['on_app']) ? $intake['on_app'] : false;
                    $applied = isset($intake['applied']) ? $intake['applied'] : false;
                    $sesiIntake = isset($intake['sesi_intake']) ? $intake['sesi_intake'] : '';
                    $namaIntake = isset($intake['nama_intake']) ? $intake['nama_intake'] : $sesiIntake;
            ?>
                <tr>
                    <td align="center"><?php echo frm_v2_e($count); ?>.</td>
                    <td>
                        <?php echo frm_v2_e($namaIntake); ?><br><small><?php echo frm_v2_language() === 'en' ? 'Closing date: ' : 'Tarikh tutup: '; echo frm_v2_e(date('d/m/Y', strtotime($intake['tarikh_tamat']))); ?></small>
                        <?php if ($applied) { ?>
                            <div class="applied"><?php echo frm_v2_e(frm_v2_t('[Applied]')); ?></div>
                        <?php } ?>
                    </td>
                    <td>
                        <?php if (count($programmes) > 0) {
                            foreach ($programmes as $programme) {
                                $programmeKey = frm_v2_language() === 'en' ? 'namaprog_eng' : 'namaprog_bm';
                                $programmeName = isset($programme[$programmeKey]) ? $programme[$programmeKey] : '';
                                if ($onApp) { ?>
                                    <form method="post" action="index.php?route=intake" style="margin-bottom:12px">
                                        <?php echo frm_v2_csrf_field(); ?>
                                        <input type="hidden" name="sesi_intake" value="<?php echo frm_v2_e($sesiIntake); ?>">
                                        <input type="hidden" name="kod_prog" value="<?php echo frm_v2_e($programme['kod_prog']); ?>">
                                        <span><?php echo frm_v2_e($programmeName); ?></span>
                                        <button type="submit" name="chooseProgramme" value="1"><?php echo frm_v2_e(frm_v2_t('Apply')); ?></button>
                                    </form>
                                <?php } else { echo frm_v2_e($programmeName) . '<br>'; }
                            }
                        } else { ?>
                            -
                        <?php } ?>
                    </td>
                </tr>
            <?php
                    $count++;
                }
            } else { ?>
                <tr>
                    <td colspan="3" align="center"><?php echo frm_v2_e(frm_v2_t('No active intake is currently available.')); ?></td>
                </tr>
            <?php } ?>
        </table>

        <div class="actions">
            <?php if (!$allowApply) { ?>
                <p><?php echo frm_v2_e($sirimohon); ?></p>
                <input type="button" value="<?php echo frm_v2_e(frm_v2_t('Next')); ?>" onclick="window.location.href='index.php?route=dashboard'">
            <?php } else { ?>
                <p><?php echo frm_v2_e(frm_v2_t('Please select an intake before continuing.')); ?></p>
            <?php } ?>
        </div>
        <?php } ?>
    </main>
</body>
</html>
