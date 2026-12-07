<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = isset($title) ? $title : 'Login';
$routeName = isset($route) ? $route : 'login';
$errText = isset($err) ? $err : '';
$userValue = isset($user) ? $user : '';
$nameValue = isset($name) ? $name : '';
$icValue = isset($ic) ? $ic : '';
$loggedIn = isset($logged_in) ? $logged_in : false;
$txtNew = isset($_SESSION['new']) ? $_SESSION['new'] : 0;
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
            max-width: 920px;
            margin: 32px auto;
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 24px;
        }
        h1 {
            margin-top: 0;
            font-size: 22px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 8px;
            vertical-align: top;
        }
        label {
            display: inline-block;
            min-width: 120px;
            text-align: right;
        }
        input[type="text"],
        input[type="password"] {
            width: 240px;
            max-width: 100%;
            padding: 6px;
        }
        .actions {
            margin-top: 12px;
        }
        .error {
            color: var(--danger);
            margin-top: 12px;
        }
        .side-links {
            border-left: 1px solid var(--border);
        }
        .muted {
            color: var(--muted);
            font-size: 13px;
        }
    </style>
<link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
</head>
<body><?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
    <main class="page">
        <h1><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></h1>
        

        <?php if (!$loggedIn) { ?>
            <form name="frmlogin" id="frmlogin" method="post" action="index.php?route=login">
                <?php echo frm_v2_csrf_field(); ?>
                <table>
                    <tr>
                        <td width="60%">
                            <p>
                                <label for="txtID"><?php echo frm_v2_e(frm_v2_t('Login ID')); ?></label>
                                :
                                <input type="text" name="txtID" id="txtID" value="<?php echo frm_v2_e($userValue); ?>">
                            </p>
                            <p>
                                <label for="txtPwd"><?php echo frm_v2_e(frm_v2_t('Password')); ?></label>
                                :
                                <input name="txtPwd" type="password" id="txtPwd">
                            </p>
                            <div class="actions">
                                <input type="submit" name="btnSubmit" value="<?php echo frm_v2_e(frm_v2_t('Login')); ?>">
                                <input type="hidden" name="txtnew" value="<?php echo frm_v2_e($txtNew); ?>">
                                <input name="reset" type="button" value="<?php echo frm_v2_e(frm_v2_t('Reset')); ?>" onclick="window.location.href='index.php?route=login&reset=1'">
                            </div>
                            <?php if ($errText !== '') { ?>
                                <div class="error"><?php echo frm_v2_e($errText); ?></div>
                            <?php } ?>
                        </td>
                        <td class="side-links">
                            <p><?php echo frm_v2_e(frm_v2_t('First time applicant?')); ?> <a href="index.php?route=register"><?php echo frm_v2_e(frm_v2_t('Click here to register')); ?></a></p>
                            <p><?php echo frm_v2_e(frm_v2_t('Forgot password? Password reset will be implemented in a later phase.')); ?></p>
                            <p><?php echo frm_v2_e(frm_v2_t('Check application result will be implemented in the status phase.')); ?></p>
                        </td>
                    </tr>
                </table>
            </form>
        <?php } else { ?>
            <table>
                <tr>
                    <td width="35%" align="right"><?php echo frm_v2_e(frm_v2_t('Login ID')); ?></td>
                    <td width="5%" align="center">:</td>
                    <td><?php echo frm_v2_e($userValue); ?></td>
                </tr>
                <tr>
                    <td align="right"><?php echo frm_v2_e(frm_v2_t('Name')); ?></td>
                    <td align="center">:</td>
                    <td><?php echo frm_v2_e($nameValue); ?></td>
                </tr>
                <tr>
                    <td align="right"><?php echo frm_v2_e(frm_v2_t('IC Number')); ?></td>
                    <td align="center">:</td>
                    <td><?php echo frm_v2_e($icValue); ?></td>
                </tr>
            </table>
        <?php } ?>
    </main>
</body>
</html>
