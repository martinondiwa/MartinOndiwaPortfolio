<?php
/** @var string $pageTitle  @var string $pageDesc  @var bool $isHome */
$pageTitle = $pageTitle ?? setting('name') . ' — ' . setting('headline');
$pageDesc  = $pageDesc  ?? setting('intro');
$isHome    = $isHome ?? false;
$navBase   = $isHome ? '' : url('index.php');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <meta name="author" content="<?= e(setting('name')) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= e(url(setting('photo'))) ?>">
    <meta name="theme-color" content="#0b1220">
    <link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>?v=1" rel="stylesheet">
</head>
<body data-bs-spy="scroll" data-bs-target="#mainNav" data-bs-offset="90">

<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>

<nav id="mainNav" class="navbar navbar-expand-lg fixed-top site-nav">
    <div class="container">
        <a class="navbar-brand brand" href="<?= e(url('index.php')) ?>#top">
            <span class="brand-mark">MO</span>
            <span class="brand-text"><?= e(setting('short_name')) ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navLinks"
                aria-controls="navLinks" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>
        <div class="collapse navbar-collapse" id="navLinks">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link" href="<?= e($navBase) ?>#about">About</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($navBase) ?>#experience">Experience</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($navBase) ?>#projects">Projects</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($navBase) ?>#skills">Skills</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($navBase) ?>#education">Education</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e($navBase) ?>#contact">Contact</a></li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <a class="btn btn-accent btn-sm px-3" href="<?= e(url(setting('resume'))) ?>" target="_blank" rel="noopener">
                        <i class="bi bi-file-earmark-arrow-down me-1"></i>Résumé
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
