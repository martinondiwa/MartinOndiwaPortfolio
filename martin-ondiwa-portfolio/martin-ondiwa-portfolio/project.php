<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = (string)($_GET['slug'] ?? '');
$stmt = db()->prepare('SELECT * FROM projects WHERE slug = ? AND (published = 1 OR ? = 1)');
$stmt->execute([$slug, is_admin() ? 1 : 0]);
$p = $stmt->fetch();

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Project not found — ' . setting('name');
    require __DIR__ . '/includes/header.php';
    echo '<main id="main" class="page-top"><div class="container py-5 text-center">
            <h1 class="section-title">Project not found</h1>
            <p class="text-secondary">It may have been moved or unpublished.</p>
            <a class="btn btn-accent mt-3" href="' . e(url('index.php')) . '#projects">Back to projects</a>
          </div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Prev / next for navigation.
$all = published_projects();
$ids = array_column($all, 'slug');
$idx = array_search($p['slug'], $ids, true);
$prev = $idx !== false && $idx > 0 ? $all[$idx - 1] : null;
$next = $idx !== false && $idx < count($all) - 1 ? $all[$idx + 1] : null;

$media = project_media_grouped((int)$p['id']);
$visuals = array_merge($media['embed'], $media['html']);
usort($visuals, fn($a, $b) => [$a['sort_order'], $a['id']] <=> [$b['sort_order'], $b['id']]);

$pageTitle = $p['title'] . ' — ' . setting('name');
$pageDesc  = $p['summary'] ?: excerpt($p['description']);
require __DIR__ . '/includes/header.php';
?>
<main id="main">
    <header class="project-hero">
        <div class="hero-contours" aria-hidden="true"></div>
        <div class="container position-relative">
            <a href="<?= e(url('index.php')) ?>#projects" class="back-link"><i class="bi bi-arrow-left me-1"></i>All projects</a>
            <?php if (!$p['published']): ?><span class="badge bg-warning text-dark ms-2">Draft — only you can see this</span><?php endif; ?>
            <p class="eyebrow eyebrow-light mt-4"><?= e($p['category'] ?: 'Project') ?></p>
            <h1 class="project-hero-title"><?= e($p['title']) ?></h1>
            <?php if ($p['summary']): ?><p class="hero-lead"><?= e($p['summary']) ?></p><?php endif; ?>
            <div class="project-facts">
                <?php if ($p['role']): ?><div><span>Role</span><?= e($p['role']) ?></div><?php endif; ?>
                <?php if ($p['organization']): ?><div><span>Organization</span><?= e($p['organization']) ?></div><?php endif; ?>
                <?php if (project_period($p)): ?><div><span>Timeline</span><?= e(project_period($p)) ?></div><?php endif; ?>
                <?php if ($p['is_ongoing']): ?><div><span>Status</span><i class="bi bi-circle-fill text-success small me-1"></i>In progress</div><?php endif; ?>
            </div>
        </div>
    </header>

    <section class="section pt-5">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8">
                    <?php if ($p['image']): ?>
                        <figure class="project-figure"><img src="<?= e(url($p['image'])) ?>" alt="<?= e($p['title']) ?>"></figure>
                    <?php endif; ?>
                    <div class="prose"><?= format_text($p['description']) ?></div>
                </div>
                <aside class="col-lg-4">
                    <div class="side-card sticky-lg-top" style="top: 100px">
                        <?php if ($p['github_url'] || $p['demo_url']): ?>
                            <h2 class="side-title">Links</h2>
                            <div class="d-grid gap-2 mb-4">
                                <?php if ($p['github_url']): ?><a class="btn btn-dark-soft" href="<?= e($p['github_url']) ?>" target="_blank" rel="noopener"><i class="bi bi-github me-2"></i>View source</a><?php endif; ?>
                                <?php if ($p['demo_url']): ?><a class="btn btn-accent" href="<?= e($p['demo_url']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-2"></i>Live demo / report</a><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($visuals || $media['image'] || $media['pdf']): ?>
                            <h2 class="side-title">In this project</h2>
                            <div class="jump-list mb-4">
                                <?php if ($visuals): ?><a href="#visuals"><i class="bi bi-bar-chart-line"></i><?= count($visuals) ?> interactive <?= count($visuals) === 1 ? 'visualization' : 'visualizations' ?></a><?php endif; ?>
                                <?php if ($media['image']): ?><a href="#gallery"><i class="bi bi-images"></i><?= count($media['image']) ?> <?= count($media['image']) === 1 ? 'image' : 'images' ?></a><?php endif; ?>
                                <?php if ($media['pdf']): ?><a href="#documents"><i class="bi bi-file-earmark-pdf"></i><?= count($media['pdf']) ?> <?= count($media['pdf']) === 1 ? 'report' : 'reports' ?></a><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (csv_list($p['tags'])): ?>
                            <h2 class="side-title">Tools &amp; methods</h2>
                            <div class="tag-row">
                                <?php foreach (csv_list($p['tags']) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <hr class="my-4">
                        <p class="small text-secondary mb-2">Interested in this work?</p>
                        <a href="<?= e(url('index.php')) ?>#contact" class="link-arrow">Get in touch <i class="bi bi-arrow-right"></i></a>
                    </div>
                </aside>
            </div>

            <?php if ($visuals): ?>
                <div class="media-section" id="visuals">
                    <p class="eyebrow">Explore</p>
                    <h2 class="media-heading">Dashboards &amp; interactive visualizations</h2>
                    <?php foreach ($visuals as $v):
                        if ($v['type'] === 'embed') {
                            $info = embed_info((string)$v['url']);
                            if (!$info) continue;
                            $src = $info['src']; $open = $info['open']; $provider = $info['provider']; $icon = $info['icon'];
                            $sandbox = 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-forms allow-presentation allow-downloads';
                        } else {
                            $src = $open = url('viz.php?id=' . (int)$v['id']); $provider = 'Interactive visualization'; $icon = 'bi-graph-up-arrow';
                            $sandbox = 'allow-scripts allow-popups allow-popups-to-escape-sandbox allow-downloads';
                        } ?>
                        <figure class="viz-card reveal">
                            <figcaption class="viz-head">
                                <div class="min-w-0">
                                    <span class="viz-provider"><i class="bi <?= e($icon) ?>"></i><?= e($provider) ?></span>
                                    <?php if ($v['caption'] && $v['caption'] !== $provider): ?><div class="viz-title"><?= e($v['caption']) ?></div><?php endif; ?>
                                </div>
                                <a class="btn btn-sm btn-outline-dark-soft text-nowrap" href="<?= e($open) ?>" target="_blank" rel="noopener"><i class="bi bi-arrows-fullscreen me-1"></i>Full screen</a>
                            </figcaption>
                            <div class="viz-frame aspect-<?= e($v['aspect']) ?>">
                                <div class="viz-loading"><span class="spinner-border spinner-border-sm me-2"></span>Loading <?= e(strtolower($provider)) ?>…</div>
                                <iframe src="<?= e($src) ?>" title="<?= e($v['caption'] ?: $provider) ?>" loading="lazy"
                                        sandbox="<?= $sandbox ?>" allow="fullscreen; autoplay; encrypted-media; picture-in-picture"
                                        allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                            </div>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($media['image']): ?>
                <div class="media-section" id="gallery">
                    <p class="eyebrow">Gallery</p>
                    <h2 class="media-heading">Maps, charts &amp; screenshots</h2>
                    <div class="gallery-grid <?= count($media['image']) <= 2 ? 'gallery-few' : '' ?>">
                        <?php foreach ($media['image'] as $i => $img): ?>
                            <button type="button" class="gallery-item reveal" data-index="<?= $i ?>" aria-label="Open image: <?= e($img['caption'] ?: 'image ' . ($i + 1)) ?>">
                                <img src="<?= e(url($img['path'])) ?>" alt="<?= e($img['caption']) ?>" loading="lazy">
                                <?php if ($img['caption']): ?><span class="gallery-caption"><?= e($img['caption']) ?></span><?php endif; ?>
                                <span class="gallery-zoom"><i class="bi bi-arrows-angle-expand"></i></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="modal fade lightbox" id="lightbox" tabindex="-1" aria-label="Image viewer" aria-hidden="true">
                    <div class="modal-dialog modal-fullscreen">
                        <div class="modal-content">
                            <button type="button" class="lightbox-close" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i></button>
                            <div id="lightboxCarousel" class="carousel slide h-100" data-bs-interval="false" data-bs-keyboard="true">
                                <div class="carousel-inner h-100">
                                    <?php foreach ($media['image'] as $i => $img): ?>
                                        <div class="carousel-item h-100 <?= $i === 0 ? 'active' : '' ?>">
                                            <div class="lightbox-slide">
                                                <img src="<?= e(url($img['path'])) ?>" alt="<?= e($img['caption']) ?>" loading="lazy">
                                                <div class="lightbox-caption">
                                                    <span class="lightbox-count"><?= $i + 1 ?> / <?= count($media['image']) ?></span>
                                                    <?= e($img['caption']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (count($media['image']) > 1): ?>
                                    <button class="carousel-control-prev" type="button" data-bs-target="#lightboxCarousel" data-bs-slide="prev" aria-label="Previous"><span class="lb-arrow"><i class="bi bi-chevron-left"></i></span></button>
                                    <button class="carousel-control-next" type="button" data-bs-target="#lightboxCarousel" data-bs-slide="next" aria-label="Next"><span class="lb-arrow"><i class="bi bi-chevron-right"></i></span></button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($media['pdf']): ?>
                <div class="media-section" id="documents">
                    <p class="eyebrow">Read more</p>
                    <h2 class="media-heading">Reports &amp; posters</h2>
                    <div class="row g-3">
                        <?php foreach ($media['pdf'] as $doc): ?>
                            <div class="col-md-6">
                                <a class="doc-card reveal" href="<?= e(url($doc['path'])) ?>" target="_blank" rel="noopener">
                                    <span class="doc-icon"><i class="bi bi-file-earmark-pdf"></i></span>
                                    <span class="min-w-0">
                                        <strong><?= e($doc['caption'] ?: 'Project document') ?></strong>
                                        <small>PDF · opens in a new tab</small>
                                    </span>
                                    <i class="bi bi-arrow-up-right ms-auto"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <nav class="project-nav" aria-label="More projects">
                <?php if ($prev): ?>
                    <a href="<?= e(url('project.php?slug=' . urlencode($prev['slug']))) ?>"><span><i class="bi bi-arrow-left"></i> Previous</span><?= e($prev['title']) ?></a>
                <?php else: ?><span></span><?php endif; ?>
                <?php if ($next): ?>
                    <a class="text-end" href="<?= e(url('project.php?slug=' . urlencode($next['slug']))) ?>"><span>Next <i class="bi bi-arrow-right"></i></span><?= e($next['title']) ?></a>
                <?php endif; ?>
            </nav>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
