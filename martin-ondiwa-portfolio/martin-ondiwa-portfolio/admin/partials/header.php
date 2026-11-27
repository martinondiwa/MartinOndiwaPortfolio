<?php
/** @var string $adminTitle  @var string $active */
$adminTitle = $adminTitle ?? 'Dashboard';
$active = $active ?? '';
$unread = is_admin() ? (int)db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn() : 0;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> · Admin</title>
    <link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/admin.css')) ?>?v=1" rel="stylesheet">
</head>
<body class="admin-body">
<?php if (is_admin()): ?>
<nav class="navbar navbar-expand-md admin-nav">
    <div class="container-xl">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('admin/index.php')) ?>">
            <span class="brand-mark">MO</span><span class="fw-semibold">Portfolio Admin</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-label="Menu"><i class="bi bi-list text-white fs-3"></i></button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= $active === 'projects' ? 'active' : '' ?>" href="<?= e(url('admin/index.php')) ?>"><i class="bi bi-grid me-1"></i>Projects</a></li>
                <li class="nav-item"><a class="nav-link <?= $active === 'messages' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>"><i class="bi bi-inbox me-1"></i>Messages<?php if ($unread): ?> <span class="badge bg-warning text-dark"><?= $unread ?></span><?php endif; ?></a></li>
                <li class="nav-item"><a class="nav-link <?= $active === 'settings' ? 'active' : '' ?>" href="<?= e(url('admin/settings.php')) ?>"><i class="bi bi-person-gear me-1"></i>Profile &amp; settings</a></li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i>View site</a></li>
                <li class="nav-item">
                    <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <button class="nav-link btn btn-link"><i class="bi bi-box-arrow-right me-1"></i>Log out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>
<main class="container-xl py-4 py-md-5">
<?php foreach (flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($f['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endforeach; ?>
