<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = isset($title) ? $title : 'Page Not Found';
$bodyMessage = isset($message) ? $message : 'The requested page was not found.';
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
        .error-box {
            max-width: 720px;
            margin: 48px auto;
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 24px;
        }
        h1 {
            margin-top: 0;
            font-size: 22px;
        }
    </style>
<link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
</head>
<body><?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
    <main class="error-box">
        <h1><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></h1>
        <p><?php echo frm_v2_e(frm_v2_t($bodyMessage)); ?></p>
        <p><a href="index.php"><?php echo frm_v2_language() === 'en' ? 'Back to home' : 'Kembali ke halaman utama'; ?></a></p>
    </main>
</body>
</html>
