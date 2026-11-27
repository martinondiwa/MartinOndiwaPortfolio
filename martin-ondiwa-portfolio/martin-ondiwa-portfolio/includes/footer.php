<footer class="site-footer">
    <div class="container">
        <div class="row gy-4 align-items-center">
            <div class="col-md-6">
                <a class="brand mb-2 d-inline-flex" href="<?= e(url('index.php')) ?>#top">
                    <span class="brand-mark">MO</span>
                    <span class="brand-text"><?= e(setting('name')) ?></span>
                </a>
                <p class="text-muted-light small mb-0"><?= e(setting('headline')) ?></p>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="social-row justify-content-md-end">
                    <?php if (setting('github')): ?><a href="<?= e(setting('github')) ?>" target="_blank" rel="noopener" aria-label="GitHub"><i class="bi bi-github"></i></a><?php endif; ?>
                    <?php if (setting('linkedin')): ?><a href="<?= e(setting('linkedin')) ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a><?php endif; ?>
                    <?php if (setting('handshake')): ?><a href="<?= e(setting('handshake')) ?>" target="_blank" rel="noopener" aria-label="Handshake"><i class="bi bi-person-badge"></i></a><?php endif; ?>
                    <a href="mailto:<?= e(setting('email')) ?>" aria-label="Email"><i class="bi bi-envelope"></i></a>
                </div>
                <p class="small text-muted-light mt-3 mb-0">&copy; <?= date('Y') ?> <?= e(setting('name')) ?>. Built with PHP &amp; Bootstrap.</p>
            </div>
        </div>
    </div>
</footer>

<button class="to-top" id="toTop" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>

<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/main.js')) ?>?v=1"></script>
</body>
</html>
