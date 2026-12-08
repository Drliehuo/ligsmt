<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo wm_e($nav[$page]); ?> - <?php echo wm_e($siteName); ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body data-page="<?php echo wm_e($page); ?>">
<div class="wm-header">
    <div class="wm-logo">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#1677ff" stroke-width="2">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"></path>
        </svg>
    </div>
    <div class="wm-title"><?php echo wm_e($siteName); ?></div>
    <div class="wm-header-meta">
        <span><?php echo date('Y-m-d H:i:s'); ?></span>
        <?php if ((string)wm_setting('password', '') !== ''): ?>
            <a href="index.php?logout=1">退出</a>
        <?php endif; ?>
    </div>
</div>
<div class="wm-layout">
    <aside class="wm-sidebar">
        <nav class="wm-nav">
            <?php foreach ($nav as $key => $label): ?>
                <a href="index.php?p=<?php echo wm_e($key); ?>" class="<?php echo $key === $page ? 'active' : ''; ?>"><?php echo wm_e($label); ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main class="wm-main">
