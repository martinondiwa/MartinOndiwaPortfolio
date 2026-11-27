<?php
/**
 * One-time admin account creation.
 * Works only while no admin account exists AND a SETUP_KEY is configured.
 */
require __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    flash('info', 'Your admin account already exists. Please log in.');
    redirect('admin/login.php');
}

$errors = [];
$noKey = SETUP_KEY === '' || strlen(SETUP_KEY) < 8;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$noKey) {
    csrf_check();
    $key      = (string)($_POST['setup_key'] ?? '');
    $username = trim((string)($_POST['username'] ?? ''));
    $pass     = (string)($_POST['password'] ?? '');
    $pass2    = (string)($_POST['password2'] ?? '');

    if (!hash_equals(SETUP_KEY, $key))                    $errors[] = 'The setup key is not correct.';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username)) $errors[] = 'Username must be 3–40 letters, numbers, dots, dashes or underscores.';
    if (strlen($pass) < 10)                                 $errors[] = 'Password must be at least 10 characters.';
    if ($pass !== $pass2)                                   $errors[] = 'The two passwords do not match.';

    if (!$errors) {
        $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')
            ->execute([$username, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$pdo->lastInsertId();
        $_SESSION['admin_user'] = $username;
        $_SESSION['last_seen'] = time();
        flash('success', 'Your admin account is ready. You can remove SETUP_KEY from your server now.');
        redirect('admin/index.php');
    }
}

$adminTitle = 'First-time setup';
require __DIR__ . '/partials/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card" style="max-width: 480px">
        <div class="text-center mb-4">
            <span class="brand-mark brand-mark-lg">MO</span>
            <h1 class="h4 mt-3 mb-1">Create your admin login</h1>
            <p class="text-secondary small mb-0">This page works once. After you create the account it is disabled.</p>
        </div>

        <?php if ($noKey): ?>
            <div class="alert alert-warning small">
                <strong>Setup key missing.</strong> To protect this page, set a <code>SETUP_KEY</code> (at least 8 characters) first:
                <ol class="mb-0 mt-2 ps-3">
                    <li>Copy <code>config.local.example.php</code> to <code>config.local.php</code> on your server and change the key, <em>or</em></li>
                    <li>Add an environment variable <code>SETUP_KEY</code> on your host.</li>
                </ol>
                Then reload this page.
            </div>
        <?php else: ?>
            <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2 small"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="k">Setup key</label>
                    <input class="form-control" id="k" name="setup_key" type="password" required>
                    <div class="form-text">The value of SETUP_KEY you configured.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u">Username</label>
                    <input class="form-control" id="u" name="username" required value="<?= e($_POST['username'] ?? 'martin') ?>" autocomplete="username">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="p">Password <span class="text-secondary small">(10+ characters)</span></label>
                    <input class="form-control" id="p" name="password" type="password" minlength="10" required autocomplete="new-password">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="p2">Confirm password</label>
                    <input class="form-control" id="p2" name="password2" type="password" minlength="10" required autocomplete="new-password">
                </div>
                <button class="btn btn-accent w-100 py-2">Create account</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
