<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$blank = [
    'id' => 0, 'title' => '', 'slug' => '', 'summary' => '', 'description' => '', 'category' => '',
    'tags' => '', 'organization' => '', 'role' => '', 'start_date' => '', 'end_date' => '',
    'is_ongoing' => 0, 'github_url' => '', 'demo_url' => '', 'image' => '',
    'featured' => 0, 'published' => 1, 'sort_order' => 0,
];
$p = $blank;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) {
        flash('danger', 'Project not found.');
        redirect('admin/index.php');
    }
}

/**
 * Save gallery / dashboard / visualization / report changes for a project.
 * Returns a list of problems (the rest is still saved).
 */
function save_project_media(int $projectId): array
{
    $pdo = db();
    $problems = [];

    // Existing items: captions, order, aspect, delete
    $existing = [];
    foreach (project_media($projectId) as $m) $existing[(int)$m['id']] = $m;
    foreach ((array)($_POST['media'] ?? []) as $mid => $row) {
        $mid = (int)$mid;
        if (!isset($existing[$mid]) || !is_array($row)) continue;
        if (!empty($row['delete'])) {
            delete_media_files($existing[$mid]);
            $pdo->prepare('DELETE FROM project_media WHERE id = ?')->execute([$mid]);
            continue;
        }
        $aspect = array_key_exists((string)($row['aspect'] ?? ''), MEDIA_ASPECTS) ? $row['aspect'] : $existing[$mid]['aspect'];
        $pdo->prepare('UPDATE project_media SET caption = ?, sort_order = ?, aspect = ? WHERE id = ?')
            ->execute([mb_substr(trim((string)($row['caption'] ?? '')), 0, 300), (int)($row['sort'] ?? 0), $aspect, $mid]);
    }

    $sort = next_media_sort($projectId);
    $ins = $pdo->prepare('INSERT INTO project_media (project_id, type, path, url, caption, aspect, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');

    // New uploads: images, interactive HTML, PDFs
    foreach ([['gallery', 'image', 'projects'], ['viz_files', 'html', ''], ['doc_files', 'pdf', 'docs']] as [$field, $kind, $sub]) {
        foreach (uploaded_files($field) as $f) {
            try {
                $path = store_upload($f, $sub, $kind);
                $ins->execute([$projectId, $kind, $path, null, caption_from_filename((string)$f['name']), $kind === 'html' ? '16x9' : '16x9', $sort++]);
            } catch (RuntimeException $ex) {
                $problems[] = $ex->getMessage();
            }
        }
    }

    // New dashboard / video / map links
    $urls = (array)($_POST['embed_url'] ?? []);
    foreach ($urls as $i => $u) {
        $u = trim((string)$u);
        if ($u === '') continue;
        if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
        $u = preg_replace('#^http://#i', 'https://', $u);
        $info = embed_info($u);
        if (!$info) { $problems[] = 'This link is not a valid web address: ' . mb_substr($u, 0, 80); continue; }
        $cap = trim((string)($_POST['embed_caption'][$i] ?? '')) ?: $info['provider'];
        $aspect = (string)($_POST['embed_aspect'][$i] ?? '16x9');
        if (!array_key_exists($aspect, MEDIA_ASPECTS)) $aspect = '16x9';
        $ins->execute([$projectId, 'embed', null, $u, mb_substr($cap, 0, 300), $aspect, $sort++]);
    }
    return $problems;
}

$errors = [];
// If the total upload was bigger than PHP's post_max_size, PHP silently drops the whole form.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('danger', 'That upload was too large for the server in one go (limit ' . ini_get('post_max_size') . '). Nothing was saved. Please upload fewer or smaller files at a time.');
    redirect('admin/project-edit.php' . ($id ? '?id=' . $id : ''));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = [
        'title'        => trim((string)($_POST['title'] ?? '')),
        'summary'      => trim((string)($_POST['summary'] ?? '')),
        'description'  => trim((string)($_POST['description'] ?? '')),
        'category'     => trim((string)($_POST['category'] ?? '')),
        'tags'         => implode(', ', csv_list((string)($_POST['tags'] ?? ''))),
        'organization' => trim((string)($_POST['organization'] ?? '')),
        'role'         => trim((string)($_POST['role'] ?? '')),
        'start_date'   => preg_match('/^\d{4}-\d{2}$/', (string)($_POST['start_date'] ?? '')) ? $_POST['start_date'] : '',
        'end_date'     => preg_match('/^\d{4}-\d{2}$/', (string)($_POST['end_date'] ?? '')) ? $_POST['end_date'] : '',
        'is_ongoing'   => isset($_POST['is_ongoing']) ? 1 : 0,
        'github_url'   => valid_url($_POST['github_url'] ?? ''),
        'demo_url'     => valid_url($_POST['demo_url'] ?? ''),
        'featured'     => isset($_POST['featured']) ? 1 : 0,
        'published'    => isset($_POST['published']) ? 1 : 0,
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
    ];
    if ($in['is_ongoing']) $in['end_date'] = '';

    if ($in['title'] === '') $errors[] = 'Please give the project a title.';
    if (mb_strlen($in['summary']) > 300) $errors[] = 'Short summary should be 300 characters or fewer.';
    if (trim((string)($_POST['github_url'] ?? '')) !== '' && $in['github_url'] === '') $errors[] = 'The GitHub link is not a valid web address.';
    if (trim((string)($_POST['demo_url'] ?? '')) !== '' && $in['demo_url'] === '') $errors[] = 'The demo link is not a valid web address.';

    $newImage = null;
    if (!$errors) {
        try {
            $newImage = handle_upload('image', 'projects', 'image');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $image = $p['image'];
        if ($newImage) {
            delete_upload($p['image']);
            $image = $newImage;
        } elseif (isset($_POST['remove_image'])) {
            delete_upload($p['image']);
            $image = '';
        }
        $in['image'] = $image;

        if ($id) {
            $slugSource = trim((string)($_POST['slug'] ?? '')) ?: $in['title'];
            $in['slug'] = unique_slug($slugSource, $id);
            $in['id'] = $id;
            $pdo->prepare('UPDATE projects SET title=:title, slug=:slug, summary=:summary, description=:description,
                category=:category, tags=:tags, organization=:organization, role=:role, start_date=:start_date,
                end_date=:end_date, is_ongoing=:is_ongoing, github_url=:github_url, demo_url=:demo_url, image=:image,
                featured=:featured, published=:published, sort_order=:sort_order, updated_at=CURRENT_TIMESTAMP
                WHERE id=:id')->execute($in);
            flash('success', 'Project updated.');
        } else {
            $in['slug'] = unique_slug($in['title']);
            $pdo->prepare('INSERT INTO projects (title, slug, summary, description, category, tags, organization, role,
                start_date, end_date, is_ongoing, github_url, demo_url, image, featured, published, sort_order)
                VALUES (:title, :slug, :summary, :description, :category, :tags, :organization, :role, :start_date,
                :end_date, :is_ongoing, :github_url, :demo_url, :image, :featured, :published, :sort_order)')->execute($in);
            $id = (int)$pdo->lastInsertId();
            flash('success', $in['published'] ? 'Project added and live on your site! 🎉' : 'Project saved as a draft.');
        }
        foreach (save_project_media($id) as $problem) {
            flash('warning', $problem);
        }
        if (isset($_POST['save_and_new'])) redirect('admin/project-edit.php');
        redirect('admin/project-edit.php?id=' . $id);
    }
    // Re-fill form with what the user typed.
    $p = array_merge($p, $in, ['slug' => $_POST['slug'] ?? $p['slug']]);
}

$categories = $pdo->query("SELECT DISTINCT category FROM projects WHERE category <> '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$categories = array_values(array_unique(array_merge($categories, [
    'Geospatial & Remote Sensing', 'Data Engineering', 'Machine Learning & AI', '3D & Computer Vision', 'Data Analytics', 'Web & Software',
])));

$media = $id ? project_media($id) : [];

$adminTitle = $id ? 'Edit project' : 'Add project';
$active = 'projects';
require __DIR__ . '/partials/header.php';
?>
<a href="<?= e(url('admin/index.php')) ?>" class="small text-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>All projects</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 mb-4">
    <h1 class="admin-title mb-0"><?= $id ? 'Edit project' : 'Add a new project' ?></h1>
    <?php if ($id): ?><a class="btn btn-light" href="<?= e(url('project.php?slug=' . urlencode($p['slug']))) ?>" target="_blank"><i class="bi bi-eye me-1"></i>Preview</a><?php endif; ?>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="row g-4" id="projectForm">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <div class="col-lg-8">
        <div class="panel mb-4">
            <h2 class="panel-title"><span class="step">1</span>The basics</h2>
            <div class="mb-3">
                <label class="form-label" for="title">Project title <span class="text-danger">*</span></label>
                <input class="form-control form-control-lg" id="title" name="title" required maxlength="200" value="<?= e($p['title']) ?>" placeholder="e.g. Wildfire Outbreak Prediction from Satellite Data">
            </div>
            <div class="mb-3">
                <label class="form-label" for="summary">Short summary <span class="text-secondary small">— one or two sentences shown on the project card</span></label>
                <textarea class="form-control" id="summary" name="summary" rows="2" maxlength="300" data-counter="summaryCount"><?= e($p['summary']) ?></textarea>
                <div class="form-text text-end"><span id="summaryCount">0</span>/300</div>
            </div>
            <div class="mb-1">
                <label class="form-label" for="description">Full description</label>
                <textarea class="form-control" id="description" name="description" rows="11" placeholder="What problem did you solve? What did you build? What were the results?"><?= e($p['description']) ?></textarea>
                <div class="form-text">
                    <i class="bi bi-magic me-1"></i>Formatting tips: leave a <strong>blank line</strong> between paragraphs ·
                    start a line with <code>- </code> for a bullet point · wrap words in <code>**double stars**</code> for bold.
                </div>
            </div>
        </div>

        <div class="panel mb-4">
            <h2 class="panel-title"><span class="step">2</span>Details</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="category">Category</label>
                    <input class="form-control" id="category" name="category" list="catList" value="<?= e($p['category']) ?>" placeholder="Pick or type a new one">
                    <datalist id="catList"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Your role</label>
                    <input class="form-control" id="role" name="role" value="<?= e($p['role']) ?>" placeholder="e.g. Lead Data Scientist">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="organization">Organization / course</label>
                    <input class="form-control" id="organization" name="organization" value="<?= e($p['organization']) ?>" placeholder="e.g. Grand Valley State University">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="tags">Tools &amp; skills <span class="text-secondary small">(comma-separated)</span></label>
                    <input class="form-control" id="tags" name="tags" value="<?= e($p['tags']) ?>" placeholder="Python, PySpark, ArcGIS">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="start_date">Start month</label>
                    <input class="form-control" type="month" id="start_date" name="start_date" placeholder="YYYY-MM" pattern="\d{4}-\d{2}" value="<?= e($p['start_date']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="end_date">End month</label>
                    <input class="form-control" type="month" id="end_date" name="end_date" placeholder="YYYY-MM" pattern="\d{4}-\d{2}" value="<?= e($p['end_date']) ?>" <?= $p['is_ongoing'] ? 'disabled' : '' ?>>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_ongoing" name="is_ongoing" <?= $p['is_ongoing'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_ongoing">Still working on it</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <h2 class="panel-title"><span class="step">3</span>Links <span class="text-secondary fw-normal small">(optional)</span></h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="github_url"><i class="bi bi-github me-1"></i>GitHub repository</label>
                    <input class="form-control" id="github_url" name="github_url" value="<?= e($p['github_url']) ?>" placeholder="https://github.com/martinondiwa/...">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="demo_url"><i class="bi bi-box-arrow-up-right me-1"></i>Live demo, report or paper</label>
                    <input class="form-control" id="demo_url" name="demo_url" value="<?= e($p['demo_url']) ?>" placeholder="https://...">
                </div>
            </div>
        </div>

        <div class="panel mt-4" id="showcase">
            <h2 class="panel-title"><span class="step">4</span>Showcase: pictures, dashboards &amp; visualizations</h2>
            <p class="text-secondary small mb-4">Show your work. Add as many as you like; they appear on the project page in a gallery, with live dashboards you can click and explore.</p>

            <?php if ($media): ?>
                <h3 class="h6 fw-semibold mb-2">Already added <span class="text-secondary fw-normal small">— drag <i class="bi bi-grip-vertical"></i> to reorder</span></h3>
                <ul class="media-list mb-4" id="mediaList">
                    <?php foreach ($media as $m): $mid = (int)$m['id']; ?>
                        <li class="media-item" draggable="true">
                            <span class="drag-handle" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                            <input type="hidden" class="sort-input" name="media[<?= $mid ?>][sort]" value="<?= (int)$m['sort_order'] ?>">
                            <div class="media-thumb">
                                <?php if ($m['type'] === 'image'): ?>
                                    <img src="<?= e(url($m['path'])) ?>" alt="">
                                <?php elseif ($m['type'] === 'embed'): $ei = embed_info($m['url']) ?? ['icon' => 'bi-window']; ?>
                                    <i class="bi <?= e($ei['icon']) ?>"></i>
                                <?php elseif ($m['type'] === 'html'): ?>
                                    <i class="bi bi-filetype-html"></i>
                                <?php else: ?>
                                    <i class="bi bi-file-earmark-pdf"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="media-type type-<?= e($m['type']) ?>"><?= e(['image' => 'Picture', 'embed' => 'Live link', 'html' => 'Interactive file', 'pdf' => 'PDF'][$m['type']] ?? $m['type']) ?></span>
                                    <?php if ($m['type'] === 'embed'): ?>
                                        <a class="small text-truncate d-inline-block" style="max-width: 260px" href="<?= e($m['url']) ?>" target="_blank" rel="noopener"><?= e($m['url']) ?></a>
                                    <?php elseif ($m['type'] === 'html'): ?>
                                        <a class="small" href="<?= e(url('viz.php?id=' . $mid)) ?>" target="_blank">Preview</a>
                                    <?php elseif ($m['type'] === 'pdf'): ?>
                                        <a class="small" href="<?= e(url($m['path'])) ?>" target="_blank">Open PDF</a>
                                    <?php endif; ?>
                                </div>
                                <input class="form-control form-control-sm" name="media[<?= $mid ?>][caption]" value="<?= e($m['caption']) ?>" placeholder="Caption, e.g. Land-surface temperature map, Grand Rapids (Aug 2026)">
                                <?php if (in_array($m['type'], ['embed', 'html'], true)): ?>
                                    <select class="form-select form-select-sm mt-1 w-auto" name="media[<?= $mid ?>][aspect]" title="Display size">
                                        <?php foreach (MEDIA_ASPECTS as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $m['aspect'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                            <label class="media-delete" title="Remove">
                                <input type="checkbox" name="media[<?= $mid ?>][delete]" value="1"><i class="bi bi-trash"></i>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <h3 class="h6 fw-semibold mb-3">Add new</h3>
            <div class="row g-3 align-items-start">
                <div class="col-md-4">
                    <label class="add-tile" for="gallery">
                        <i class="bi bi-images"></i>
                        <strong>Pictures &amp; charts</strong>
                        <span>Screenshots, maps, plots, dashboard images, photos. Select many at once.</span>
                        <small>JPG · PNG · WEBP · GIF, up to <?= (int)MAX_UPLOAD_MB ?> MB each</small>
                    </label>
                    <input class="d-none file-picker" type="file" id="gallery" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" data-list="galleryList">
                    <div class="picked" id="galleryList"></div>
                </div>
                <div class="col-md-4">
                    <label class="add-tile" for="viz_files">
                        <i class="bi bi-filetype-html"></i>
                        <strong>Interactive charts &amp; maps</strong>
                        <span>HTML files exported from Plotly, Folium, Kepler.gl, Bokeh or Altair.</span>
                        <small>.html, up to <?= (int)MAX_HTML_MB ?> MB each</small>
                    </label>
                    <input class="d-none file-picker" type="file" id="viz_files" name="viz_files[]" multiple accept=".html,.htm,text/html" data-list="vizList">
                    <div class="picked" id="vizList"></div>
                </div>
                <div class="col-md-4">
                    <label class="add-tile" for="doc_files">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <strong>Reports &amp; posters</strong>
                        <span>Research posters, project reports, slide decks saved as PDF.</span>
                        <small>PDF, up to <?= (int)MAX_PDF_MB ?> MB each</small>
                    </label>
                    <input class="d-none file-picker" type="file" id="doc_files" name="doc_files[]" multiple accept="application/pdf" data-list="docList">
                    <div class="picked" id="docList"></div>
                </div>
            </div>

            <div class="embed-box mt-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <strong><i class="bi bi-link-45deg me-1"></i>Live dashboards, maps &amp; videos</strong>
                        <div class="small text-secondary">Paste a share link. Visitors can interact with it right on your page.</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-light" id="addEmbed"><i class="bi bi-plus-lg me-1"></i>Add another link</button>
                </div>
                <div id="embedRows">
                    <div class="row g-2 embed-row mb-2">
                        <div class="col-md-5"><input class="form-control form-control-sm" name="embed_url[]" placeholder="https://public.tableau.com/views/..."></div>
                        <div class="col-md-4"><input class="form-control form-control-sm" name="embed_caption[]" placeholder="Title, e.g. Heat exposure dashboard"></div>
                        <div class="col-md-3">
                            <select class="form-select form-select-sm" name="embed_aspect[]" title="Display size">
                                <?php foreach (MEDIA_ASPECTS as $k => $lbl): ?><option value="<?= e($k) ?>"><?= e($lbl) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="small text-secondary mt-2">
                    Works with: Tableau Public · Power BI (Publish to web) · ArcGIS Online / StoryMaps / Dashboards · Looker Studio · Google Earth Engine apps · Streamlit · Hugging Face Spaces · Observable · Plotly Chart Studio · Datawrapper · Flourish · YouTube · Vimeo · GitHub Pages.
                </div>
            </div>
            <p class="form-text mt-3 mb-0"><i class="bi bi-lightbulb me-1"></i>Everything is saved when you click <strong>Save</strong>. Large images are resized automatically. If you don't upload a cover image, your first picture is used as the cover.</p>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel mb-4">
            <h2 class="panel-title"><span class="step">5</span>Cover image</h2>
            <label class="dropzone" id="dropzone" for="image">
                <img id="imgPreview" src="<?= $p['image'] ? e(url($p['image'])) : '' ?>" alt="" class="<?= $p['image'] ? '' : 'd-none' ?>">
                <div class="dz-empty <?= $p['image'] ? 'd-none' : '' ?>" id="dzEmpty">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <span><strong>Click to choose</strong> or drag an image here</span>
                    <small>JPG, PNG, WEBP or GIF · up to <?= (int)MAX_UPLOAD_MB ?> MB · 16:9 looks best</small>
                </div>
            </label>
            <input type="file" class="d-none" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <?php if ($p['image']): ?>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image">
                    <label class="form-check-label small" for="remove_image">Remove current image</label>
                </div>
            <?php endif; ?>
            <p class="form-text mb-0">No image? A clean themed placeholder is shown instead.</p>
        </div>

        <div class="panel sticky-lg-top" style="top: 1rem">
            <h2 class="panel-title"><span class="step">6</span>Publish</h2>
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="published" name="published" <?= $p['published'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="published">Show on my website</label>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="featured" name="featured" <?= $p['featured'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="featured">Feature it (shown first, with a badge)</label>
            </div>
            <div class="mb-3">
                <label class="form-label small" for="sort_order">Display order <span class="text-secondary">(lower shows first)</span></label>
                <input class="form-control" type="number" id="sort_order" name="sort_order" value="<?= (int)$p['sort_order'] ?>">
            </div>
            <?php if ($id): ?>
                <div class="mb-3">
                    <label class="form-label small" for="slug">Page address</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">project.php?slug=</span>
                        <input class="form-control" id="slug" name="slug" value="<?= e($p['slug']) ?>">
                    </div>
                </div>
            <?php endif; ?>
            <div class="d-grid gap-2">
                <button class="btn btn-accent btn-lg" type="submit"><i class="bi bi-check2-circle me-2"></i><?= $id ? 'Save changes' : 'Save project' ?></button>
                <button class="btn btn-light" type="submit" name="save_and_new" value="1"><i class="bi bi-plus-lg me-1"></i>Save &amp; add another</button>
            </div>
        </div>
    </div>
</form>
<script>window.ADMIN_LIMITS = { image: <?= (int)MAX_UPLOAD_MB ?>, html: <?= (int)MAX_HTML_MB ?>, pdf: <?= (int)MAX_PDF_MB ?> };</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
