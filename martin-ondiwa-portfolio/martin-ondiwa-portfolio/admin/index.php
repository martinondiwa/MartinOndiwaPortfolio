<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$projects = $pdo->query('SELECT * FROM projects ORDER BY featured DESC, sort_order ASC, id DESC')->fetchAll();
$mediaSum = media_summary();
$stats = [
    'total'     => count($projects),
    'published' => count(array_filter($projects, fn($p) => $p['published'])),
    'featured'  => count(array_filter($projects, fn($p) => $p['featured'])),
    'unread'    => (int)$pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn(),
];

$adminTitle = 'Projects';
$active = 'projects';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="admin-title mb-1">Hi <?= e($_SESSION['admin_user'] ?? '') ?> 👋</h1>
        <p class="text-secondary mb-0">Add, edit and arrange the projects shown on your site.</p>
    </div>
    <a href="<?= e(url('admin/project-edit.php')) ?>" class="btn btn-accent btn-lg"><i class="bi bi-plus-lg me-2"></i>Add a project</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Projects', $stats['total'], 'bi-grid'],
        ['Published', $stats['published'], 'bi-eye'],
        ['Featured', $stats['featured'], 'bi-star'],
        ['Unread messages', $stats['unread'], 'bi-envelope'],
    ] as [$label, $val, $icon]): ?>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <i class="bi <?= $icon ?>"></i>
                <div><div class="stat-value"><?= (int)$val ?></div><div class="stat-label"><?= e($label) ?></div></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel">
    <?php if (!$projects): ?>
        <div class="text-center py-5">
            <i class="bi bi-folder-plus display-5 text-secondary"></i>
            <p class="mt-3 mb-3">No projects yet.</p>
            <a href="<?= e(url('admin/project-edit.php')) ?>" class="btn btn-accent">Add your first project</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0 admin-table">
                <thead>
                <tr>
                    <th style="width:84px"></th>
                    <th>Project</th>
                    <th class="d-none d-md-table-cell">Category</th>
                    <th class="d-none d-lg-table-cell">Timeline</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($projects as $p): ?>
                    <tr>
                        <td>
                            <?php $ms = $mediaSum[(int)$p['id']] ?? null; $thumb = $p['image'] ?: ($ms['first_image'] ?? ''); ?>
                            <?php if ($thumb): ?>
                                <img class="thumb" src="<?= e(url($thumb)) ?>" alt="">
                            <?php else: ?>
                                <div class="thumb thumb-empty"><i class="bi <?= e(category_icon((string)$p['category'])) ?>"></i></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a class="fw-semibold text-decoration-none text-body" href="<?= e(url('admin/project-edit.php?id=' . $p['id'])) ?>"><?= e($p['title']) ?></a>
                            <?php if ($p['featured']): ?><i class="bi bi-star-fill text-warning ms-1" title="Featured"></i><?php endif; ?>
                            <div class="small text-secondary text-truncate" style="max-width: 420px"><?= e($p['summary'] ?: excerpt($p['description'], 90)) ?></div>
                            <div class="media-counts">
                                <?php if ($ms): ?>
                                    <?php if ($ms['image']): ?><span><i class="bi bi-images"></i> <?= $ms['image'] ?></span><?php endif; ?>
                                    <?php if ($ms['visual']): ?><span><i class="bi bi-bar-chart-line"></i> <?= $ms['visual'] ?></span><?php endif; ?>
                                    <?php if ($ms['pdf']): ?><span><i class="bi bi-file-earmark-pdf"></i> <?= $ms['pdf'] ?></span><?php endif; ?>
                                <?php else: ?>
                                    <a href="<?= e(url('admin/project-edit.php?id=' . $p['id'])) ?>#showcase" class="text-decoration-none"><i class="bi bi-plus-circle"></i> Add pictures &amp; dashboards</a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell small"><?= e($p['category']) ?></td>
                        <td class="d-none d-lg-table-cell small text-nowrap"><?= e(project_period($p)) ?></td>
                        <td>
                            <?php if ($p['published']): ?>
                                <span class="badge rounded-pill text-bg-success-subtle border border-success-subtle text-success-emphasis">Live</span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-secondary-subtle border text-secondary-emphasis">Draft</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-light" href="<?= e(url('project.php?slug=' . urlencode($p['slug']))) ?>" target="_blank" title="View"><i class="bi bi-eye"></i></a>
                            <a class="btn btn-sm btn-light" href="<?= e(url('admin/project-edit.php?id=' . $p['id'])) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= e(url('admin/project-action.php')) ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button class="btn btn-sm btn-light" name="action" value="toggle_featured" title="<?= $p['featured'] ? 'Unfeature' : 'Feature' ?>"><i class="bi <?= $p['featured'] ? 'bi-star-fill text-warning' : 'bi-star' ?>"></i></button>
                                <button class="btn btn-sm btn-light" name="action" value="toggle_published" title="<?= $p['published'] ? 'Unpublish (hide)' : 'Publish' ?>"><i class="bi <?= $p['published'] ? 'bi-eye-slash' : 'bi-send' ?>"></i></button>
                                <button class="btn btn-sm btn-light text-danger" name="action" value="delete" title="Delete"
                                        data-confirm="Delete “<?= e($p['title']) ?>”? This cannot be undone."><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<p class="small text-secondary mt-3"><i class="bi bi-info-circle me-1"></i>Featured projects appear first. Within each group, projects are ordered by the “Display order” number (lower first).</p>
<?php require __DIR__ . '/partials/footer.php'; ?>
