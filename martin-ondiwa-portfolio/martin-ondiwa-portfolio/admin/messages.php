<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'read':   $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]); break;
        case 'unread': $pdo->prepare('UPDATE messages SET is_read = 0 WHERE id = ?')->execute([$id]); break;
        case 'delete': $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]); flash('success', 'Message deleted.'); break;
        case 'read_all': $pdo->exec('UPDATE messages SET is_read = 1'); flash('success', 'All messages marked as read.'); break;
    }
    redirect('admin/messages.php');
}

$messages = $pdo->query('SELECT * FROM messages ORDER BY created_at DESC, id DESC')->fetchAll();

$adminTitle = 'Messages';
$active = 'messages';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="admin-title mb-1">Messages</h1>
        <p class="text-secondary mb-0">Sent from the contact form on your site.</p>
    </div>
    <?php if ($messages): ?>
        <form method="post"><?= csrf_field() ?><button class="btn btn-light" name="action" value="read_all"><i class="bi bi-check2-all me-1"></i>Mark all as read</button></form>
    <?php endif; ?>
</div>

<?php if (!$messages): ?>
    <div class="panel text-center py-5">
        <i class="bi bi-inbox display-5 text-secondary"></i>
        <p class="mt-3 mb-0 text-secondary">No messages yet. They'll appear here when someone uses your contact form.</p>
    </div>
<?php endif; ?>

<div class="vstack gap-3">
<?php foreach ($messages as $m): ?>
    <div class="panel message <?= $m['is_read'] ? '' : 'is-unread' ?>">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <strong><?= e($m['name']) ?></strong>
                <a class="ms-1 small" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . ($m['subject'] ?: 'Your message')) ?>"><?= e($m['email']) ?></a>
                <?php if (!$m['is_read']): ?><span class="badge bg-warning text-dark ms-2">New</span><?php endif; ?>
                <div class="fw-semibold mt-1"><?= e($m['subject'] ?: '(no subject)') ?></div>
            </div>
            <div class="small text-secondary text-nowrap"><?= e(date('M j, Y · g:i a', strtotime($m['created_at'] . ' UTC'))) ?></div>
        </div>
        <p class="mt-3 mb-3" style="white-space: pre-wrap"><?= e($m['message']) ?></p>
        <form method="post" class="d-flex flex-wrap gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <a class="btn btn-sm btn-accent" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . ($m['subject'] ?: 'Your message')) ?>"><i class="bi bi-reply me-1"></i>Reply by email</a>
            <?php if ($m['is_read']): ?>
                <button class="btn btn-sm btn-light" name="action" value="unread">Mark unread</button>
            <?php else: ?>
                <button class="btn btn-sm btn-light" name="action" value="read">Mark read</button>
            <?php endif; ?>
            <button class="btn btn-sm btn-light text-danger" name="action" value="delete" data-confirm="Delete this message?"><i class="bi bi-trash"></i></button>
        </form>
    </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
