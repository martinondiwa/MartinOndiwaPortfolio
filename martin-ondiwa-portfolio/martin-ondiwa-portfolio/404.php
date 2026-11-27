<?php
require __DIR__ . '/includes/bootstrap.php';
http_response_code(404);
$pageTitle = 'Page not found — ' . setting('name');
require __DIR__ . '/includes/header.php';
?>
<main id="main" class="hero" style="min-height:80vh">
    <div class="hero-contours" aria-hidden="true"></div>
    <div class="container position-relative text-center">
        <p class="eyebrow eyebrow-light">Error 404</p>
        <h1 class="hero-title">Off the map.</h1>
        <p class="hero-lead mx-auto">The page you're looking for doesn't exist or has moved.</p>
        <a href="<?= e(url('index.php')) ?>" class="btn btn-accent btn-lg mt-3"><i class="bi bi-house me-2"></i>Back home</a>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
