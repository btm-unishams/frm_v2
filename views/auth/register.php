<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = isset($title) ? $title : 'Register';
$routeName = isset($route) ? $route : 'register';
$errText = isset($err) ? $err : '';
$msgText = isset($msg) ? $msg : '';
$showForm = isset($show_form) ? $show_form : false;
$showVerify = isset($show_verify) ? $show_verify : true;
$accountExists = isset($account_exists) && $account_exists;
$icValue = isset($ic) ? $ic : '';
$old = isset($old) && is_array($old) ? $old : array();
$nationalities = isset($nationalities) && is_array($nationalities) ? $nationalities : array();
$prefixes = isset($prefixes) && is_array($prefixes) ? $prefixes : array();

function frm_v2_register_old($old, $key, $default)
{
    if (isset($old[$key])) {
        return $old[$key];
    }

    return $default;
}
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
            max-width: 960px;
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
        .label {
            width: 32%;
            text-align: right;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"],
        select {
            padding: 6px;
            max-width: 100%;
        }
        .wide {
            width: 520px;
        }
        .required {
            color: var(--danger);
        }
        .error {
            color: var(--danger);
            margin: 12px 0;
        }
        .message {
            background: var(--warning-bg);
            border: 1px solid var(--warning-border);
            padding: 12px;
            margin: 12px 0;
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
        

        <?php if ($errText !== '') { ?>
            <div class="error"><?php echo frm_v2_e($errText); ?></div>
        <?php } ?>

        <?php if ($showVerify) { ?>
            <form method="post" name="frmCheck" id="frmCheck" action="index.php?route=register">
                <?php echo frm_v2_csrf_field(); ?>
                <table>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('IC/Passport Number')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <input type="text" name="txtCheckIc" id="txtCheckIc" value="<?php echo frm_v2_e($icValue); ?>">
                            <input type="submit" name="btnCheck" value="<?php echo frm_v2_e(frm_v2_t('Check IC/Passport Number')); ?>">
                            <span class="required">*</span>
                        </td>
                    </tr>
                </table>

                <?php if ($msgText !== '') { ?>
                    <div class="message"><?php echo frm_v2_e($msgText); ?></div>
                <?php } ?>
                <?php if ($accountExists) { ?>
                    <div class="actions">
                        <a class="hero-primary" href="index.php?route=login"><?php echo frm_v2_e(frm_v2_t('Login')); ?> <span aria-hidden="true">→</span></a>
                    </div>
                <?php } ?>
            </form>
        <?php } ?>

        <?php if ($showForm) { ?>
            <form method="post" name="newuser" id="newuser" action="index.php?route=register">
                <?php echo frm_v2_csrf_field(); ?>
                <table>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('IC/Passport Number')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <input type="text" name="txtIc" id="txtIc" value="<?php echo frm_v2_e(frm_v2_register_old($old, 'txtIc', $icValue)); ?>">
                            <span class="required">*</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('Name')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <input type="text" name="txtName" id="txtName" class="wide" maxlength="150" value="<?php echo frm_v2_e(frm_v2_register_old($old, 'txtName', '')); ?>">
                            <span class="required">*</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('Email')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <input type="text" name="txtEmail" id="txtEmail" value="<?php echo frm_v2_e(frm_v2_register_old($old, 'txtEmail', '')); ?>">
                            <span class="required">*</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('Mobile Number')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <select name="selPrefix">
                                <option value=""><?php echo frm_v2_e(frm_v2_t('Country Code')); ?></option>
                                <?php foreach ($prefixes as $prefix) {
                                    $prefixValue = isset($prefix['prefix']) ? $prefix['prefix'] : '';
                                    $prefixLabel = (isset($prefix['negara_nama']) ? $prefix['negara_nama'] : '') . ' ' . $prefixValue;
                                    $selectedPrefix = frm_v2_register_old($old, 'selPrefix', '+60');
                                ?>
                                    <option value="<?php echo frm_v2_e($prefixValue); ?>" <?php if ((string) $prefixValue === (string) $selectedPrefix) { echo 'selected="selected"'; } ?>>
                                        <?php echo frm_v2_e($prefixLabel); ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <input type="text" name="txtPhone" id="txtPhone" value="<?php echo frm_v2_e(frm_v2_register_old($old, 'txtPhone', '')); ?>">
                            <span class="required">*</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('Citizen Status')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <select name="citizen_status">
                                <option value=""><?php echo frm_v2_e(frm_v2_t('Select')); ?></option>
                                <?php foreach ($nationalities as $nationality) {
                                    $nationalityValue = isset($nationality['idwarga']) ? $nationality['idwarga'] : '';
                                    $nationalityKey = frm_v2_language() === 'en' ? 'warga_BI' : 'warga_BM';
                                    $nationalityLabel = isset($nationality[$nationalityKey]) ? $nationality[$nationalityKey] : $nationalityValue;
                                    $selectedNationality = frm_v2_register_old($old, 'citizen_status', '');
                                ?>
                                    <option value="<?php echo frm_v2_e($nationalityValue); ?>" <?php if ((string) $nationalityValue === (string) $selectedNationality) { echo 'selected="selected"'; } ?>>
                                        <?php echo frm_v2_e($nationalityLabel); ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <span class="required">*</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('Password')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <input type="password" name="txtPwd" id="txtPwd">
                            <span class="required">*</span> <?php echo frm_v2_e(frm_v2_t('Minimum 6 characters')); ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="label"><?php echo frm_v2_e(frm_v2_t('Password Confirmation')); ?></td>
                        <td align="center">:</td>
                        <td>
                            <input type="password" name="txtPwd2" id="txtPwd2">
                            <span class="required">*</span> <?php echo frm_v2_e(frm_v2_t('Same as above')); ?>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <input type="button" name="btnBack" onclick="window.location.href='index.php?route=login'" value="<?php echo frm_v2_e(frm_v2_t('Back')); ?>">
                        </td>
                        <td></td>
                        <td>
                            <input name="btnRegister" type="submit" value="<?php echo frm_v2_e(frm_v2_t('Register')); ?>">
                            <input type="hidden" name="MM_insert" value="frmapply">
                        </td>
                    </tr>
                </table>
            </form>
        <?php } ?>
    </main>
</body>
</html>
