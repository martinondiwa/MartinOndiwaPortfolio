<?php
require __DIR__ . '/../includes/bootstrap.php';

if (is_admin()) redirect('admin/index.php');

$pdo = db();
// First run: no account yet -> go to setup.
if (!(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()) {
    redirect('admin/setup.php');
}

$error = '';
$ip = client_ip();
$window = time() - 15 * 60;
$pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$window]);
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at >= ?');
$countStmt->execute([$ip, $window]);
$locked = (int)$countStmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($locked) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$user['id'];
            $_SESSION['admin_user'] = $user['username'];
            $_SESSION['last_seen'] = time();
            $pdo->prepare('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?')->execute([$user['id']]);
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            redirect('admin/index.php');
        }
        $pdo->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)')->execute([$ip, time()]);
        usleep(400000);
        $error = 'Incorrect username or password.';
    }
}

$adminTitle = 'Log in';
require __DIR__ . '/partials/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="text-center mb-4">
            <span class="brand-mark brand-mark-lg">MO</span>
            <h1 class="h4 mt-3 mb-1">Welcome back</h1>
            <p class="text-secondary small mb-0">Sign in to manage your portfolio.</p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
        <form method="post" autocomplete="on">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="u">Username</label>
                <input class="form-control" id="u" name="username" required autofocus autocomplete="username">
            </div>
            <div class="mb-4">
                <label class="form-label" for="p">Password</label>
                <input class="form-control" id="p" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-accent w-100 py-2" <?= $locked ? 'disabled' : '' ?>>Sign in</button>
        </form>
        <p class="text-center mt-4 mb-0"><a class="small text-secondary" href="<?= e(url('index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back to site</a></p>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
