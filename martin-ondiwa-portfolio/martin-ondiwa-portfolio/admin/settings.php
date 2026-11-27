<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$textFields = ['name', 'short_name', 'headline', 'roles', 'intro', 'about', 'email', 'phone', 'location',
               'availability', 'github', 'linkedin', 'handshake'];
$urlFields  = ['github', 'linkedin', 'handshake'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = $_POST['form'] ?? '';

    if ($form === 'profile') {
        foreach ($textFields as $f) {
            $val = trim((string)($_POST[$f] ?? ''));
            if (in_array($f, $urlFields, true) && $val !== '') {
                $val = valid_url($val);
                if ($val === '') { $errors[] = ucfirst($f) . ' link is not a valid web address.'; continue; }
            }
            if ($f === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email.'; continue; }
            save_setting($f, $val);
        }
        save_setting('open_to_work', isset($_POST['open_to_work']) ? '1' : '0');
        save_setting('show_phone', isset($_POST['show_phone']) ? '1' : '0');

        try {
            if ($photo = handle_upload('photo', 'site', 'image')) {
                if (str_starts_with(setting('photo'), 'uploads/')) delete_upload(setting('photo'));
                save_setting('photo', $photo);
            }
            if ($resume = handle_upload('resume', 'site', 'pdf')) {
                if (str_starts_with(setting('resume'), 'uploads/')) delete_upload(setting('resume'));
                save_setting('resume', $resume);
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
        if (!$errors) { flash('success', 'Profile saved. Your site is updated.'); redirect('admin/settings.php'); }
    }

    if ($form === 'password') {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $user = $stmt->fetch();
        $cur = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['new'] ?? '');
        if (!$user || !password_verify($cur, $user['password_hash'])) $errors[] = 'Your current password is not correct.';
        elseif (strlen($new) < 10) $errors[] = 'New password must be at least 10 characters.';
        elseif ($new !== ($_POST['confirm'] ?? '')) $errors[] = 'New passwords do not match.';
        else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('admin/settings.php');
        }
    }
}

$s = settings();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'profile') {
    foreach ($textFields as $f) $s[$f] = (string)($_POST[$f] ?? $s[$f]);
}

$adminTitle = 'Profile & settings';
$active = 'settings';
require __DIR__ . '/partials/header.php';
?>
<h1 class="admin-title mb-1">Profile &amp; settings</h1>
<p class="text-secondary mb-4">Everything here updates your public site instantly.</p>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="row g-4">
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="profile">
    <div class="col-lg-8">
        <div class="panel mb-4">
            <h2 class="panel-title">Hero &amp; introduction</h2>
            <div class="row g-3">
                <div class="col-md-7"><label class="form-label">Full name</label><input class="form-control" name="name" value="<?= e($s['name']) ?>"></div>
                <div class="col-md-5"><label class="form-label">Short name <span class="small text-secondary">(hero &amp; menu)</span></label><input class="form-control" name="short_name" value="<?= e($s['short_name']) ?>"></div>
                <div class="col-12"><label class="form-label">Headline</label><input class="form-control" name="headline" value="<?= e($s['headline']) ?>"></div>
                <div class="col-12">
                    <label class="form-label">Rotating titles <span class="small text-secondary">(comma-separated, typed out in the hero)</span></label>
                    <input class="form-control" name="roles" value="<?= e($s['roles']) ?>">
                </div>
                <div class="col-12"><label class="form-label">Intro line</label><textarea class="form-control" name="intro" rows="2"><?= e($s['intro']) ?></textarea></div>
                <div class="col-12">
                    <label class="form-label">About me</label>
                    <textarea class="form-control" name="about" rows="8"><?= e($s['about']) ?></textarea>
                    <div class="form-text">Leave a blank line between paragraphs.</div>
                </div>
            </div>
        </div>
        <div class="panel">
            <h2 class="panel-title">Contact &amp; links</h2>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($s['email']) ?>"></div>
                <div class="col-md-6"><label class="form-label">Location</label><input class="form-control" name="location" value="<?= e($s['location']) ?>"></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($s['phone']) ?>"></div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="show_phone" name="show_phone" <?= $s['show_phone'] === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="show_phone">Show phone number publicly</label>
                    </div>
                </div>
                <div class="col-md-4"><label class="form-label"><i class="bi bi-github me-1"></i>GitHub</label><input class="form-control" name="github" value="<?= e($s['github']) ?>"></div>
                <div class="col-md-4"><label class="form-label"><i class="bi bi-linkedin me-1"></i>LinkedIn</label><input class="form-control" name="linkedin" value="<?= e($s['linkedin']) ?>"></div>
                <div class="col-md-4"><label class="form-label"><i class="bi bi-person-badge me-1"></i>Handshake</label><input class="form-control" name="handshake" value="<?= e($s['handshake']) ?>"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel mb-4">
            <h2 class="panel-title">Availability</h2>
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="open_to_work" name="open_to_work" <?= $s['open_to_work'] === '1' ? 'checked' : '' ?>>
                <label class="form-check-label" for="open_to_work">Show “open to work” badge</label>
            </div>
            <input class="form-control" name="availability" value="<?= e($s['availability']) ?>">
        </div>
        <div class="panel mb-4">
            <h2 class="panel-title">Profile photo</h2>
            <img src="<?= e(url($s['photo'])) ?>" alt="" class="rounded-circle mb-3 d-block mx-auto" style="width:120px;height:120px;object-fit:cover">
            <input class="form-control form-control-sm" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">Square image works best.</div>
        </div>
        <div class="panel mb-4">
            <h2 class="panel-title">Résumé (PDF)</h2>
            <a class="small d-block mb-2" href="<?= e(url($s['resume'])) ?>" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i>View current résumé</a>
            <input class="form-control form-control-sm" type="file" name="resume" accept="application/pdf">
        </div>
        <button class="btn btn-accent btn-lg w-100"><i class="bi bi-check2-circle me-2"></i>Save profile</button>
    </div>
</form>

<div class="row mt-4">
    <div class="col-lg-8">
        <form method="post" class="panel">
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="password">
            <h2 class="panel-title">Change password</h2>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Current password</label><input class="form-control" type="password" name="current" required autocomplete="current-password"></div>
                <div class="col-md-4"><label class="form-label">New password</label><input class="form-control" type="password" name="new" minlength="10" required autocomplete="new-password"></div>
                <div class="col-md-4"><label class="form-label">Confirm new</label><input class="form-control" type="password" name="confirm" minlength="10" required autocomplete="new-password"></div>
            </div>
            <button class="btn btn-dark mt-3">Update password</button>
        </form>
        <p class="small text-secondary mt-3"><i class="bi bi-info-circle me-1"></i>Experience, education, skills and publications live in <code>includes/content.php</code>; edit that file to update them.</p>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
