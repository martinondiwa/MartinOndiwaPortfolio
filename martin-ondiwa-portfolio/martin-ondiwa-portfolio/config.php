<?php
/**
 * Site configuration.
 *
 * Do NOT put secrets in this file: it is committed to GitHub.
 * Secrets (SETUP_KEY) go in config.local.php (git-ignored) or in an
 * environment variable on your host. See README.md.
 */

$__local = __DIR__ . '/config.local.php';
if (is_file($__local)) {
    require $__local;
}

// One-time key required to create the admin account at /admin/setup.php.
// Set it in config.local.php or as the SETUP_KEY environment variable.
defined('SETUP_KEY')      || define('SETUP_KEY', getenv('SETUP_KEY') ?: '');

// Where the SQLite database lives (folder must be writable by PHP).
defined('DB_PATH')        || define('DB_PATH', getenv('DB_PATH') ?: __DIR__ . '/data/portfolio.sqlite');

// Uploaded project images, photo and resume.
defined('UPLOAD_DIR')     || define('UPLOAD_DIR', __DIR__ . '/uploads');
defined('MAX_UPLOAD_MB')  || define('MAX_UPLOAD_MB', 10);   // per image
defined('MAX_PDF_MB')     || define('MAX_PDF_MB', 20);      // per PDF report / poster
defined('MAX_HTML_MB')    || define('MAX_HTML_MB', 20);     // per interactive HTML chart/map (Plotly, Folium...)
defined('MAX_IMAGE_PX')   || define('MAX_IMAGE_PX', 2400);  // larger images are resized automatically

// Lock admin login for 15 minutes after this many failed attempts per IP.
defined('MAX_LOGIN_ATTEMPTS') || define('MAX_LOGIN_ATTEMPTS', 5);

defined('APP_TIMEZONE')   || define('APP_TIMEZONE', 'America/Detroit');
