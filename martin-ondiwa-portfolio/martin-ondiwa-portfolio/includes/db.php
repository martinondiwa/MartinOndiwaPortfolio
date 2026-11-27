<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);

    try {
        $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database error: make sure the "data" folder exists and is writable by PHP.');
    }
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL;');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            last_login TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            summary TEXT,
            description TEXT,
            category TEXT,
            tags TEXT,
            organization TEXT,
            role TEXT,
            start_date TEXT,
            end_date TEXT,
            is_ongoing INTEGER NOT NULL DEFAULT 0,
            github_url TEXT,
            demo_url TEXT,
            image TEXT,
            featured INTEGER NOT NULL DEFAULT 0,
            published INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS project_media (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
            type TEXT NOT NULL,              -- image | embed | html | pdf
            path TEXT,                       -- stored file (image, html, pdf)
            url TEXT,                        -- link (embed)
            caption TEXT,
            aspect TEXT NOT NULL DEFAULT '16x9',
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX IF NOT EXISTS idx_media_project ON project_media(project_id, sort_order);
        CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT,
            message TEXT NOT NULL,
            ip TEXT,
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT
        );
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip TEXT NOT NULL,
            attempted_at INTEGER NOT NULL
        );
    ");

    // Seed default settings (only missing keys are added).
    $ins = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach (default_settings() as $k => $v) {
        $ins->execute([$k, $v]);
    }

    // Seed starter projects once.
    $seeded = $pdo->query("SELECT value FROM settings WHERE key = '_seeded'")->fetchColumn();
    if (!$seeded) {
        seed_projects($pdo);
        $pdo->exec("INSERT OR REPLACE INTO settings (key, value) VALUES ('_seeded', '1')");
    }
}

/* ---------- Settings ---------- */

function default_settings(): array
{
    return [
        'name'          => 'Martin Sure Ondiwa',
        'short_name'    => 'Martin Ondiwa',
        'headline'      => 'Data Scientist · GenAI Evaluation · Geospatial Data Engineering',
        'roles'         => 'Data Scientist, Geospatial Data Engineer, GenAI & LLM Evaluator, Spatial Data Analyst',
        'intro'         => 'I build automated data pipelines, evaluate LLM applications, and turn satellite, LiDAR and sonar data into decisions people can act on.',
        'about'         => "I'm a data scientist with hands-on experience in machine learning, generative AI and geospatial data engineering. I design automated data pipelines, evaluate large language model applications, and deliver scalable analytics with Python, SQL, OpenCV and ArcGIS.\n\nMy background in geospatial engineering means I'm at home with messy, real-world data: LiDAR scans of apartment complexes, telecom and infrastructure networks for the World Bank, sonar point clouds from the bottom of Lake Superior. I'm currently pursuing an M.S. in Data Science and Analytics at Grand Valley State University, expanding into cloud-based AI and large language models.\n\nWhat drives me is translating complex data into clear insight that supports strategic decisions and better operations.",
        'email'         => 'ondiwam@mail.gvsu.edu',
        'phone'         => '616-264-1243',
        'show_phone'    => '0',
        'location'      => 'Allendale, Michigan, USA',
        'open_to_work'  => '1',
        'availability'  => 'Open to data science, ML & geospatial roles',
        'github'        => 'https://github.com/martinondiwa',
        'linkedin'      => 'https://www.linkedin.com/in/martin-sure',
        'handshake'     => 'https://app.joinhandshake.com/profiles/nbq6ax',
        'photo'         => 'assets/img/martin.jpg',
        'resume'        => 'assets/docs/Martin_Ondiwa_Resume.pdf',
    ];
}

function settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = default_settings();
        foreach (db()->query('SELECT key, value FROM settings') as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    return (string)(settings()[$key] ?? $default);
}

function save_setting(string $key, string $value): void
{
    db()->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)')->execute([$key, $value]);
}

/* ---------- Projects ---------- */

function unique_slug(string $title, ?int $ignoreId = null): string
{
    $base = slugify($title);
    $slug = $base;
    $i = 2;
    $stmt = db()->prepare('SELECT id FROM projects WHERE slug = ? AND id != ?');
    while (true) {
        $stmt->execute([$slug, $ignoreId ?? 0]);
        if (!$stmt->fetchColumn()) return $slug;
        $slug = $base . '-' . $i++;
    }
}

function published_projects(): array
{
    return db()->query(
        'SELECT * FROM projects WHERE published = 1
         ORDER BY featured DESC, sort_order ASC, is_ongoing DESC, COALESCE(end_date, start_date) DESC, id DESC'
    )->fetchAll();
}

/* ---------- Project media (gallery, dashboards, visualizations, reports) ---------- */

const MEDIA_ASPECTS = ['16x9' => 'Wide (16:9)', '4x3' => 'Standard (4:3)', '1x1' => 'Square', 'tall' => 'Tall (dashboards)'];

function project_media(int $projectId): array
{
    $stmt = db()->prepare('SELECT * FROM project_media WHERE project_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$projectId]);
    return $stmt->fetchAll();
}

/** Media grouped by type for display. */
function project_media_grouped(int $projectId): array
{
    $g = ['image' => [], 'embed' => [], 'html' => [], 'pdf' => []];
    foreach (project_media($projectId) as $m) {
        $g[$m['type']][] = $m;
    }
    return $g;
}

/** [project_id => ['image'=>n, 'visual'=>n, 'pdf'=>n, 'first_image'=>path]] for project cards. */
function media_summary(): array
{
    $out = [];
    $rows = db()->query('SELECT project_id, type, path FROM project_media ORDER BY sort_order ASC, id ASC')->fetchAll();
    foreach ($rows as $r) {
        $pid = (int)$r['project_id'];
        $out[$pid] ??= ['image' => 0, 'visual' => 0, 'pdf' => 0, 'first_image' => null];
        if ($r['type'] === 'image') {
            $out[$pid]['image']++;
            $out[$pid]['first_image'] ??= $r['path'];
        } elseif ($r['type'] === 'pdf') {
            $out[$pid]['pdf']++;
        } else {
            $out[$pid]['visual']++;
        }
    }
    return $out;
}

function delete_media_files(array $m): void
{
    if ($m['type'] === 'html') delete_viz($m['path']);
    elseif (in_array($m['type'], ['image', 'pdf'], true)) delete_upload($m['path']);
}

function next_media_sort(int $projectId): int
{
    $stmt = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM project_media WHERE project_id = ?');
    $stmt->execute([$projectId]);
    return (int)$stmt->fetchColumn() + 1;
}

function seed_projects(PDO $pdo): void
{
    $projects = [
        [
            'title' => 'Mapping Urban Heat Islands and Environmental Inequity in West Michigan',
            'summary' => 'A geospatial framework that maps urban heat exposure and environmental inequity across Grand Rapids, Muskegon and Holland.',
            'description' => "This pilot study is developing a geospatial framework to map urban heat exposure and environmental inequity across Grand Rapids, Muskegon and Holland, Michigan.\n\n- Combines NASA Landsat 8–9 and ECOSTRESS thermal data with Sentinel-2 imagery and U.S. Census demographics\n- Analyzes land-surface temperature, vegetation, impervious surfaces and neighborhood vulnerability\n- Applies remote sensing, time-series analysis, deep learning and Bayesian networks\n- Identifies priority areas to support equitable urban planning",
            'category' => 'Geospatial & Remote Sensing',
            'tags' => 'Remote Sensing, Landsat, ECOSTRESS, Sentinel-2, Census Data, Deep Learning, Bayesian Networks, Data Mining',
            'organization' => 'Grand Valley State University',
            'role' => 'Graduate Researcher',
            'start_date' => '2026-09', 'end_date' => '', 'is_ongoing' => 1, 'featured' => 1, 'sort_order' => 1,
        ],
        [
            'title' => '3D Surface Reconstruction of Lake Superior Bathymetry Using Sonar Point Clouds',
            'summary' => 'A pipeline that turns raw EdgeTech sonar files into accurate 3D lakebed meshes for scientific visualization and terrain analysis.',
            'description' => "A 3D bathymetric reconstruction pipeline for Lake Superior built from sonar-derived point clouds (EdgeTech JSF files).\n\n- Parses raw sonar datasets with **MB-System**\n- Transforms geographic coordinates into UTM projections\n- Generates bathymetric point clouds and applies **Poisson Surface Reconstruction** with Open3D\n- Produces accurate 3D lakebed meshes for scientific visualization and terrain analysis\n\nThe work brings together geospatial data engineering, computational geometry, 3D modeling and Python-based point-cloud processing.",
            'category' => '3D & Computer Vision',
            'tags' => 'Point Clouds, Open3D, MB-System, Poisson Reconstruction, UTM, Python, Bathymetry',
            'organization' => 'Grand Valley State University',
            'role' => 'Developer',
            'start_date' => '2026-03', 'end_date' => '', 'is_ongoing' => 1, 'featured' => 1, 'sort_order' => 2,
        ],
        [
            'title' => 'MovieLens Big Data Analytics & Data Quality Verification',
            'summary' => 'Advanced SQL analytics and data-quality audits on the MovieLens dataset with Apache Spark.',
            'description' => "Designed and implemented SQL analytics and data-quality verification workflows on the MovieLens dataset using Apache Spark.\n\n- Analytical queries for movie ratings, genre performance, release-era trends and ranking systems\n- Schema validation and data-integrity audits across large-scale datasets\n- Query optimization and exploratory data analysis for a real-world recommendation dataset",
            'category' => 'Data Engineering',
            'tags' => 'SQL, Apache Spark, Spark SQL, Data Quality, Big Data, EDA',
            'organization' => 'Grand Valley State University',
            'role' => 'Data Engineer',
            'start_date' => '2026-02', 'end_date' => '2026-04', 'is_ongoing' => 0, 'featured' => 0, 'sort_order' => 3,
        ],
        [
            'title' => 'Healthcare Analytics Pipeline with PySpark and Spark SQL',
            'summary' => 'An ETL pipeline that cleans clinical screening data and publishes Gold-layer BMI and obesity-prevalence metrics.',
            'description' => "Developed a healthcare analytics pipeline with PySpark and Spark SQL to clean, transform and analyze clinical screening data for BMI and obesity-prevalence reporting.\n\n- Handled missing clinical measurements and engineered features\n- Generated aggregated healthcare metrics by age group\n- Published curated **Gold-layer Parquet** outputs for downstream analytics and reporting",
            'category' => 'Data Engineering',
            'tags' => 'PySpark, Spark SQL, ETL, Parquet, Medallion Architecture, Healthcare Analytics',
            'organization' => 'Grand Valley State University',
            'role' => 'Data Engineer',
            'start_date' => '2026-01', 'end_date' => '2026-03', 'is_ongoing' => 0, 'featured' => 0, 'sort_order' => 4,
        ],
    ];

    $stmt = $pdo->prepare('INSERT INTO projects
        (title, slug, summary, description, category, tags, organization, role, start_date, end_date, is_ongoing, featured, published, sort_order)
        VALUES (:title, :slug, :summary, :description, :category, :tags, :organization, :role, :start_date, :end_date, :is_ongoing, :featured, 1, :sort_order)');
    foreach ($projects as $p) {
        $p['slug'] = slugify($p['title']);
        $stmt->execute($p);
    }
}
