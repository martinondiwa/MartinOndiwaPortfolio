<?php
/**
 * Serves an uploaded interactive HTML visualization (Plotly, Folium, Kepler.gl...).
 * The browser runs it in a locked-down sandbox: its scripts work, but it cannot read
 * your site's cookies, your admin session, or anything else on this domain.
 */
require __DIR__ . '/includes/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT m.path FROM project_media m JOIN projects p ON p.id = m.project_id
                       WHERE m.id = ? AND m.type = 'html' AND (p.published = 1 OR ? = 1)");
$stmt->execute([$id, is_admin() ? 1 : 0]);
$rel = (string)$stmt->fetchColumn();
$file = dirname(DB_PATH) . '/' . $rel;

if (!$rel || !preg_match('#^viz/[A-Za-z0-9.-]+\.html$#', $rel) || !is_file($file)) {
    http_response_code(404);
    exit('Visualization not found.');
}

header_remove('X-Frame-Options');
header('X-Frame-Options: SAMEORIGIN');
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox allow-downloads; frame-ancestors 'self'");
header('Cache-Control: public, max-age=3600');
readfile($file);
