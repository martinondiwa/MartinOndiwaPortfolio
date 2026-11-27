<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/index.php');
csrf_check();

$pdo = db();
$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) {
    flash('danger', 'Project not found.');
    redirect('admin/index.php');
}

switch ($_POST['action'] ?? '') {
    case 'toggle_published':
        $pdo->prepare('UPDATE projects SET published = 1 - published, updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$id]);
        flash('success', $p['published'] ? 'Project hidden from your site.' : 'Project is now live on your site.');
        break;
    case 'toggle_featured':
        $pdo->prepare('UPDATE projects SET featured = 1 - featured, updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$id]);
        flash('success', $p['featured'] ? 'Project un-featured.' : 'Project featured.');
        break;
    case 'delete':
        foreach (project_media($id) as $m) delete_media_files($m);
        $pdo->prepare('DELETE FROM project_media WHERE project_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
        delete_upload($p['image']);
        flash('success', 'Project “' . $p['title'] . '” deleted.');
        break;
    default:
        flash('warning', 'Unknown action.');
}
redirect('admin/index.php');
