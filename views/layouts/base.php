<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle = isset($title) ? $title : 'Bachelor Programme Application System v2';
$routeName = isset($route) ? $route : 'home';
$bodyMessage = isset($message) ? $message : '';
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
            border-bottom: 1px solid var(--border);
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .topbar h1 {
            margin: 0;
            font-size: 22px;
        }
        .route-note {
            color: var(--muted);
            font-size: 14px;
            margin-top: 8px;
        }
        .notice {
            background: var(--tint);
            border: 1px solid var(--border);
            padding: 14px;
            margin-top: 16px;
        }
    </style>
<link rel="stylesheet" href="assets/theme.css?v=<?php echo filemtime(FRM_V2_BASE_PATH . '/assets/theme.css'); ?>">
</head>
<body><?php require FRM_V2_VIEWS_PATH . '/layouts/header.php'; ?>
    <main class="page">
        <div class="topbar">
            <h1><?php echo frm_v2_e(frm_v2_t($pageTitle)); ?></h1>
            
        </div>

        <div class="notice">
            <?php echo frm_v2_e(frm_v2_t($bodyMessage)); ?>
        </div>
    </main>
</body>
</html>
