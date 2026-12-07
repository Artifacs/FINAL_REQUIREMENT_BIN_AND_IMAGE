<?php
$flash = $_SESSION['flash'] ?? null;
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['flash'], $_SESSION['errors']);
$signedIn = is_logged_in();
$pageTitle = $title ?? 'Data Consulting';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle === 'Data Consulting' ? $pageTitle : $pageTitle . ' · Data Consulting') ?></title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="topnav">
    <div class="nav-inner">
        <a class="brand" href="<?= $signedIn ? 'index.php' : 'login.php' ?>">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
            Data Consulting
        </a>
        <?php if ($signedIn): ?>
            <nav class="workspace-nav" aria-label="Workspace">
                <a class="nav-link" href="index.php" <?= $pageTitle === 'Clients' ? 'aria-current="page"' : '' ?>>Clients</a>
                <a class="nav-link" href="recycle_bin.php" <?= $pageTitle === 'Recycle Bin' ? 'aria-current="page"' : '' ?>>Recycle Bin</a>
            </nav>
            <div class="nav-account">
                <span class="who"><?= e($_SESSION['full_name']) ?></span>
                <form action="logout.php" method="post">
                    <?= csrf_field() ?>
                    <button class="btn nav-button" type="submit">Log out</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
<main id="main-content" <?= $signedIn ? '' : 'class="auth-main"' ?>>
<?php if ($flash): ?>
    <div class="alert <?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert error" role="alert">
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
