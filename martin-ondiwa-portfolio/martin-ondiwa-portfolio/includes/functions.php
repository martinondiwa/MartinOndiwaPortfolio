<?php
declare(strict_types=1);

/** HTML-escape. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a URL relative to the app root. */
function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, refresh the page and try again.');
    }
}

/* ---------- Flash messages ---------- */

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Auth ---------- */

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('admin/login.php');
    }
    // Expire idle sessions after 2 hours.
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 7200) {
        session_unset();
        flash('warning', 'Your session expired. Please log in again.');
        redirect('admin/login.php');
    }
    $_SESSION['last_seen'] = time();
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* ---------- Text helpers ---------- */

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 80) : 'project';
}

/** "2026-03" -> "Mar 2026" */
function fmt_month(?string $ym): string
{
    if (!$ym || !preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
        return (string)$ym;
    }
    return date('M Y', mktime(0, 0, 0, (int)$m[2], 1, (int)$m[1]));
}

function project_period(array $p): string
{
    $start = fmt_month($p['start_date'] ?? '');
    $end   = !empty($p['is_ongoing']) ? 'Present' : fmt_month($p['end_date'] ?? '');
    if ($start && $end) return $start . ' – ' . $end;
    return $start ?: $end;
}

function csv_list(?string $s): array
{
    return array_values(array_filter(array_map('trim', explode(',', (string)$s)), fn($x) => $x !== ''));
}

/**
 * Very small, safe formatter for project descriptions:
 * blank line = new paragraph, lines starting with "- " = bullet list,
 * **bold** text. Everything is escaped first.
 */
function format_text(?string $text): string
{
    $text = str_replace("\r\n", "\n", trim((string)$text));
    if ($text === '') return '';
    $out = '';
    foreach (preg_split("/\n{2,}/", $text) as $block) {
        $lines = explode("\n", $block);
        $isList = count(array_filter($lines, fn($l) => preg_match('/^\s*[-*]\s+/', $l))) === count($lines);
        $fmt = function (string $s): string {
            $s = e($s);
            return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s) ?? $s;
        };
        if ($isList) {
            $out .= '<ul>';
            foreach ($lines as $l) {
                $out .= '<li>' . $fmt(preg_replace('/^\s*[-*]\s+/', '', $l)) . '</li>';
            }
            $out .= '</ul>';
        } else {
            $out .= '<p>' . implode('<br>', array_map($fmt, $lines)) . '</p>';
        }
    }
    return $out;
}

function excerpt(?string $text, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', str_replace(['**', '- '], '', (string)$text)) ?? '');
    return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len)) . '…' : $t;
}

function valid_url(?string $u): string
{
    $u = trim((string)$u);
    if ($u === '') return '';
    if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
    return filter_var($u, FILTER_VALIDATE_URL) ? $u : '';
}

/* ---------- Uploads ---------- */

/** Turn $_FILES[field] (single or multiple) into a list of file arrays, skipping empty slots. */
function uploaded_files(string $field): array
{
    if (empty($_FILES[$field])) return [];
    $f = $_FILES[$field];
    if (!is_array($f['name'])) {
        return ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$f];
    }
    $out = [];
    foreach ($f['name'] as $i => $name) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
                  'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/**
 * Validate and store one uploaded file.
 * $kind: 'image' | 'pdf' | 'html'
 * Images and PDFs go to uploads/<subdir>/, HTML visualizations go to the private data/viz/ folder
 * (they are only ever served through viz.php inside a security sandbox).
 * @return string relative path, e.g. "uploads/projects/abc.jpg" or "viz/abc.html"
 * @throws RuntimeException
 */
function store_upload(array $f, string $subdir, string $kind = 'image'): string
{
    $label = '“' . mb_substr((string)$f['name'], 0, 60) . '”';
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $why = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'it is larger than the server allows' : 'error code ' . (int)$f['error'];
        throw new RuntimeException("$label was not uploaded ($why).");
    }
    $limitMb = match ($kind) { 'pdf' => MAX_PDF_MB, 'html' => MAX_HTML_MB, default => MAX_UPLOAD_MB };
    if ($f['size'] > $limitMb * 1024 * 1024) {
        throw new RuntimeException("$label is larger than $limitMb MB.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    $ext  = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));

    if ($kind === 'html') {
        if (!in_array($ext, ['html', 'htm'], true) || !in_array($mime, ['text/html', 'text/plain', 'text/xml', 'application/octet-stream'], true)) {
            throw new RuntimeException("$label is not an .html file.");
        }
        $dir = dirname(DB_PATH) . '/viz';
        $saveExt = 'html';
    } else {
        $allowed = $kind === 'pdf'
            ? ['application/pdf' => 'pdf']
            : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) {
            throw new RuntimeException($kind === 'pdf' ? "$label is not a PDF." : "$label is not a JPG, PNG, WEBP or GIF image.");
        }
        if ($kind === 'image' && @getimagesize($f['tmp_name']) === false) {
            throw new RuntimeException("$label does not look like a valid image.");
        }
        $dir = rtrim(UPLOAD_DIR, '/') . '/' . $subdir;
        $saveExt = $allowed[$mime];
    }

    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The upload folder is not writable on the server.');
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $saveExt;
    $dest = $dir . '/' . $name;
    $moved = is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], $dest) : @rename($f['tmp_name'], $dest);
    if (!$moved) {
        throw new RuntimeException("Could not save $label.");
    }
    if ($kind === 'image') {
        optimize_image($dest, $mime);
    }
    return $kind === 'html' ? 'viz/' . $name : 'uploads/' . $subdir . '/' . $name;
}

/** Backwards-compatible single-file helper. Returns null when no file was sent. */
function handle_upload(string $field, string $subdir, string $kind = 'image'): ?string
{
    $files = uploaded_files($field);
    return $files ? store_upload($files[0], $subdir, $kind) : null;
}

/**
 * Shrink very large photos/screenshots so pages stay fast (keeps GIF animations untouched).
 * Also fixes sideways phone photos. Silently does nothing if GD is unavailable.
 */
function optimize_image(string $path, string $mime): void
{
    if (!extension_loaded('gd') || $mime === 'image/gif') return;
    $info = @getimagesize($path);
    if (!$info) return;
    [$w, $h] = $info;

    $orientation = 1;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($path);
        $orientation = (int)($exif['Orientation'] ?? 1);
    }
    $max = MAX_IMAGE_PX;
    if ($w <= $max && $h <= $max && $orientation === 1) return;

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png'  => @imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default      => false,
    };
    if (!$src) return;

    $img = $src;
    if ($orientation === 3) $img = imagerotate($src, 180, 0);
    elseif ($orientation === 6) $img = imagerotate($src, -90, 0);
    elseif ($orientation === 8) $img = imagerotate($src, 90, 0);
    $w = imagesx($img); $h = imagesy($img);

    if ($w > $max || $h > $max) {
        $scale = $max / max($w, $h);
        $nw = (int)round($w * $scale); $nh = (int)round($h * $scale);
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $img = $dst;
    }
    match ($mime) {
        'image/jpeg' => imagejpeg($img, $path, 86),
        'image/png'  => imagepng($img, $path, 7),
        'image/webp' => imagewebp($img, $path, 85),
    };
}

/** Delete a stored HTML visualization (only inside data/viz/). */
function delete_viz(?string $rel): void
{
    if (!$rel || !preg_match('#^viz/[A-Za-z0-9.-]+\.html$#', $rel)) return;
    $path = dirname(DB_PATH) . '/' . $rel;
    if (is_file($path)) @unlink($path);
}

/** "urban_heat-map final.png" -> "Urban heat map final" */
function caption_from_filename(string $name): string
{
    $base = pathinfo($name, PATHINFO_FILENAME);
    $base = trim(preg_replace('/[_\-.]+/', ' ', $base) ?? '');
    return $base === '' ? '' : mb_strtoupper(mb_substr($base, 0, 1)) . mb_substr($base, 1, 140);
}

/**
 * Turn a dashboard / map / video link into an embeddable URL.
 * Returns ['src' => ..., 'open' => ..., 'provider' => ..., 'icon' => ...] or null if not a valid https URL.
 */
function embed_info(string $url): ?array
{
    $url = trim($url);
    if (!preg_match('#^https://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) return null;
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $src = $url; $provider = 'Interactive content'; $icon = 'bi-window';

    if (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})#', $url, $m)) {
        $src = 'https://www.youtube-nocookie.com/embed/' . $m[1]; $provider = 'YouTube video'; $icon = 'bi-youtube';
    } elseif (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) {
        $src = 'https://player.vimeo.com/video/' . $m[1]; $provider = 'Vimeo video'; $icon = 'bi-vimeo';
    } elseif (str_contains($host, 'tableau.com')) {
        $base = strtok($url, '?');
        $src = $base . '?:showVizHome=no&:embed=true'; $provider = 'Tableau dashboard'; $icon = 'bi-bar-chart-line';
    } elseif (str_contains($host, 'powerbi.com')) {
        $provider = 'Power BI report'; $icon = 'bi-bar-chart-steps';
    } elseif (str_contains($host, 'lookerstudio.google.com') || str_contains($host, 'datastudio.google.com')) {
        $src = preg_replace('#/reporting/#', '/embed/reporting/', $url, 1) ?? $url;
        $src = str_replace('/embed/embed/', '/embed/', $src);
        $provider = 'Looker Studio dashboard'; $icon = 'bi-graph-up';
    } elseif (str_contains($host, 'arcgis.com') || str_contains($host, 'arcgis.app')) {
        $provider = 'ArcGIS map / dashboard'; $icon = 'bi-globe-americas';
    } elseif (str_contains($host, 'earthengine.app')) {
        $provider = 'Google Earth Engine app'; $icon = 'bi-globe2';
    } elseif (str_contains($host, 'streamlit.app')) {
        $src = $url . (str_contains($url, '?') ? '&' : '?') . 'embed=true'; $provider = 'Streamlit app'; $icon = 'bi-app-indicator';
    } elseif (str_contains($host, 'hf.space') || str_contains($host, 'huggingface.co')) {
        $provider = 'Hugging Face Space'; $icon = 'bi-robot';
    } elseif (str_contains($host, 'observablehq.com')) {
        $provider = 'Observable notebook'; $icon = 'bi-journal-code';
    } elseif (preg_match('#chart-studio\.plotly\.com/~[^/]+/\d+#', $url, $m)) {
        $src = 'https://' . $m[0] . '.embed'; $provider = 'Plotly chart'; $icon = 'bi-graph-up-arrow';
    } elseif (str_contains($host, 'datawrapper') || str_contains($host, 'flourish.studio') || str_contains($host, 'felt.com')) {
        $provider = 'Interactive visualization'; $icon = 'bi-pie-chart';
    } elseif (str_contains($host, 'google.com') && str_contains($url, '/maps/')) {
        $provider = 'Google Map'; $icon = 'bi-map';
    } elseif ($host === 'github.com' || str_ends_with($host, '.github.io')) {
        $provider = str_ends_with($host, '.github.io') ? 'Web page (GitHub Pages)' : 'GitHub'; $icon = 'bi-github';
    }
    return ['src' => $src, 'open' => $url, 'provider' => $provider, 'icon' => $icon];
}

/** Delete a previously uploaded file (only inside uploads/). */
function delete_upload(?string $rel): void
{
    if (!$rel || !str_starts_with($rel, 'uploads/') || str_contains($rel, '..')) return;
    $path = rtrim(UPLOAD_DIR, '/') . '/' . substr($rel, strlen('uploads/'));
    if (is_file($path)) @unlink($path);
}

/** Icon for a project category. */
function category_icon(string $cat): string
{
    $c = strtolower($cat);
    return match (true) {
        str_contains($c, 'geo') || str_contains($c, 'remote') || str_contains($c, 'gis') => 'bi-globe-americas',
        str_contains($c, '3d') || str_contains($c, 'vision') => 'bi-box',
        str_contains($c, 'engineer') || str_contains($c, 'big data') => 'bi-diagram-3',
        str_contains($c, 'machine') || str_contains($c, 'ai') => 'bi-cpu',
        str_contains($c, 'web') || str_contains($c, 'software') => 'bi-code-slash',
        default => 'bi-bar-chart-line',
    };
}
