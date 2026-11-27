<?php
require __DIR__ . '/includes/bootstrap.php';

$isHome   = true;
$projects = published_projects();
$mediaSum = media_summary();
$categories = array_values(array_unique(array_filter(array_map(fn($p) => trim((string)$p['category']), $projects))));
sort($categories);
$roles = csv_list(setting('roles'));
$flashes = flashes();

require __DIR__ . '/includes/header.php';
?>
<main id="main">

<!-- ============ HERO ============ -->
<header class="hero" id="top">
    <div class="hero-contours" aria-hidden="true"></div>
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="container position-relative">
        <div class="row align-items-center gy-5">
            <div class="col-lg-7 order-2 order-lg-1">
                <?php if (setting('open_to_work') === '1'): ?>
                    <span class="status-pill reveal"><span class="pulse"></span><?= e(setting('availability')) ?></span>
                <?php endif; ?>
                <h1 class="hero-title reveal">
                    Hi, I'm <span class="text-gradient"><?= e(setting('short_name')) ?></span>.
                </h1>
                <p class="hero-role reveal">
                    <span class="mono-label">&gt;</span>
                    <span id="typed" data-roles='<?= e(json_encode($roles)) ?>'><?= e($roles[0] ?? '') ?></span><span class="caret">|</span>
                </p>
                <p class="hero-lead reveal"><?= e(setting('intro')) ?></p>
                <div class="d-flex flex-wrap gap-2 mt-4 reveal">
                    <a href="#projects" class="btn btn-accent btn-lg"><i class="bi bi-grid-1x2 me-2"></i>View projects</a>
                    <a href="#contact" class="btn btn-ghost btn-lg"><i class="bi bi-send me-2"></i>Get in touch</a>
                </div>
                <div class="hero-meta reveal">
                    <span><i class="bi bi-geo-alt"></i><?= e(setting('location')) ?></span>
                    <span><i class="bi bi-mortarboard"></i>M.S. Data Science, GVSU</span>
                </div>
                <div class="social-row mt-4 reveal">
                    <?php if (setting('github')): ?><a href="<?= e(setting('github')) ?>" target="_blank" rel="noopener" aria-label="GitHub"><i class="bi bi-github"></i></a><?php endif; ?>
                    <?php if (setting('linkedin')): ?><a href="<?= e(setting('linkedin')) ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a><?php endif; ?>
                    <?php if (setting('handshake')): ?><a href="<?= e(setting('handshake')) ?>" target="_blank" rel="noopener" aria-label="Handshake profile" title="Handshake"><i class="bi bi-person-badge"></i></a><?php endif; ?>
                    <a href="mailto:<?= e(setting('email')) ?>" aria-label="Email"><i class="bi bi-envelope"></i></a>
                </div>
            </div>
            <div class="col-lg-5 order-1 order-lg-2">
                <div class="portrait-wrap reveal">
                    <div class="portrait-ring ring-1"></div>
                    <div class="portrait-ring ring-2"></div>
                    <div class="portrait">
                        <img src="<?= e(url(setting('photo'))) ?>" alt="Portrait of <?= e(setting('name')) ?>" width="420" height="420">
                    </div>
                    <span class="chip-float chip-a"><i class="bi bi-cpu"></i> LLM Evaluation</span>
                    <span class="chip-float chip-b"><i class="bi bi-globe-americas"></i> Remote Sensing</span>
                    <span class="chip-float chip-c"><i class="bi bi-box"></i> LiDAR · Point Clouds</span>
                    <span class="coord-tag">42.9634° N, 85.8886° W</span>
                </div>
            </div>
        </div>
    </div>
    <a href="#about" class="scroll-cue" aria-label="Scroll to About"><i class="bi bi-chevron-down"></i></a>
</header>

<!-- ============ ABOUT ============ -->
<section class="section" id="about">
    <div class="container">
        <div class="row gy-5">
            <div class="col-lg-5">
                <p class="eyebrow">01 · About</p>
                <h2 class="section-title">Data science grounded in the physical world.</h2>
                <div class="highlight-grid mt-4">
                    <?php foreach (HIGHLIGHTS as $h): ?>
                        <div class="highlight reveal">
                            <div class="highlight-value"><?= e($h['value']) ?></div>
                            <div class="highlight-label"><?= e($h['label']) ?></div>
                        </div>
                    <?php endforeach; ?>
                    <div class="highlight reveal">
                        <div class="highlight-value"><?= count($projects) ?></div>
                        <div class="highlight-label">Projects &amp; research</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="about-text reveal"><?= format_text(setting('about')) ?></div>
                <div class="d-flex flex-wrap gap-2 mt-4 reveal">
                    <a class="btn btn-dark-soft" href="<?= e(url(setting('resume'))) ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-2"></i>Download résumé</a>
                    <?php if (setting('github')): ?><a class="btn btn-outline-dark-soft" href="<?= e(setting('github')) ?>" target="_blank" rel="noopener"><i class="bi bi-github me-2"></i>GitHub</a><?php endif; ?>
                    <?php if (setting('linkedin')): ?><a class="btn btn-outline-dark-soft" href="<?= e(setting('linkedin')) ?>" target="_blank" rel="noopener"><i class="bi bi-linkedin me-2"></i>LinkedIn</a><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ EXPERIENCE ============ -->
<section class="section section-alt" id="experience">
    <div class="container">
        <p class="eyebrow">02 · Experience</p>
        <h2 class="section-title mb-5">Where I've done the work.</h2>
        <div class="timeline">
            <?php foreach (EXPERIENCE as $job): ?>
                <article class="timeline-item reveal">
                    <div class="timeline-dot <?= $job['current'] ? 'is-current' : '' ?>"></div>
                    <div class="exp-card">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
                            <h3 class="exp-role"><?= e($job['role']) ?></h3>
                            <span class="exp-period"><?= e($job['period']) ?></span>
                        </div>
                        <div class="exp-company">
                            <?= e($job['company']) ?> <span class="sep">·</span> <span class="text-secondary"><?= e($job['location']) ?></span>
                            <?php if ($job['current']): ?><span class="badge badge-current ms-2">Current</span><?php endif; ?>
                        </div>
                        <ul class="exp-points">
                            <?php foreach ($job['points'] as $pt): ?><li><?= e($pt) ?></li><?php endforeach; ?>
                        </ul>
                        <div class="tag-row">
                            <?php foreach ($job['tags'] as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ PROJECTS ============ -->
<section class="section" id="projects">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <p class="eyebrow">03 · Projects</p>
                <h2 class="section-title mb-0">Selected projects &amp; research.</h2>
            </div>
            <?php if (count($categories) > 1): ?>
                <div class="filter-bar" role="group" aria-label="Filter projects">
                    <button class="filter-btn active" data-filter="all">All</button>
                    <?php foreach ($categories as $c): ?>
                        <button class="filter-btn" data-filter="<?= e(slugify($c)) ?>"><?= e($c) ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$projects): ?>
            <div class="empty-state">Projects are coming soon.</div>
        <?php endif; ?>

        <div class="row g-4" id="projectGrid">
            <?php foreach ($projects as $p): ?>
                <?php $ms = $mediaSum[(int)$p['id']] ?? null; $cover = $p['image'] ?: ($ms['first_image'] ?? ''); ?>
                <div class="col-md-6 col-xl-4 project-col" data-cat="<?= e(slugify((string)$p['category'])) ?>">
                    <article class="project-card reveal">
                        <a class="project-media" href="<?= e(url('project.php?slug=' . urlencode($p['slug']))) ?>" aria-label="<?= e($p['title']) ?>">
                            <?php if ($cover): ?>
                                <img src="<?= e(url($cover)) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <div class="project-placeholder"><i class="bi <?= e(category_icon((string)$p['category'])) ?>"></i></div>
                            <?php endif; ?>
                            <?php if ($p['featured']): ?><span class="ribbon"><i class="bi bi-star-fill me-1"></i>Featured</span><?php endif; ?>
                            <?php if ($ms && ($ms['visual'] || $ms['image'] > 1 || $ms['pdf'])): ?>
                                <span class="media-badges">
                                    <?php if ($ms['visual']): ?><span title="Interactive dashboards & visualizations"><i class="bi bi-bar-chart-line"></i><?= $ms['visual'] ?></span><?php endif; ?>
                                    <?php if ($ms['image']): ?><span title="Images"><i class="bi bi-images"></i><?= $ms['image'] ?></span><?php endif; ?>
                                    <?php if ($ms['pdf']): ?><span title="Reports"><i class="bi bi-file-earmark-pdf"></i><?= $ms['pdf'] ?></span><?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <div class="project-body">
                            <div class="project-meta">
                                <span><?= e($p['category'] ?: 'Project') ?></span>
                                <span><?= e(project_period($p)) ?></span>
                            </div>
                            <h3 class="project-title">
                                <a href="<?= e(url('project.php?slug=' . urlencode($p['slug']))) ?>"><?= e($p['title']) ?></a>
                            </h3>
                            <p class="project-summary"><?= e($p['summary'] ?: excerpt($p['description'])) ?></p>
                            <div class="tag-row">
                                <?php foreach (array_slice(csv_list($p['tags']), 0, 4) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?>
                            </div>
                        </div>
                        <div class="project-foot">
                            <a href="<?= e(url('project.php?slug=' . urlencode($p['slug']))) ?>" class="link-arrow">Read more <i class="bi bi-arrow-right"></i></a>
                            <div class="d-flex gap-3">
                                <?php if ($p['github_url']): ?><a href="<?= e($p['github_url']) ?>" target="_blank" rel="noopener" aria-label="Source code"><i class="bi bi-github"></i></a><?php endif; ?>
                                <?php if ($p['demo_url']): ?><a href="<?= e($p['demo_url']) ?>" target="_blank" rel="noopener" aria-label="Live demo"><i class="bi bi-box-arrow-up-right"></i></a><?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (setting('github')): ?>
            <div class="text-center mt-5">
                <a href="<?= e(setting('github')) ?>" class="btn btn-outline-dark-soft" target="_blank" rel="noopener"><i class="bi bi-github me-2"></i>More on GitHub</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============ SKILLS ============ -->
<section class="section section-dark" id="skills">
    <div class="section-contours" aria-hidden="true"></div>
    <div class="container position-relative">
        <p class="eyebrow eyebrow-light">04 · Skills</p>
        <h2 class="section-title text-white mb-5">A toolkit that spans pixels, points and models.</h2>
        <div class="row g-4">
            <?php foreach (SKILLS as $s): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="skill-card reveal">
                        <div class="skill-icon"><i class="bi <?= e($s['icon']) ?>"></i></div>
                        <h3 class="skill-title"><?= e($s['group']) ?></h3>
                        <div class="tag-row">
                            <?php foreach ($s['items'] as $it): ?><span class="tag tag-dark"><?= e($it) ?></span><?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ EDUCATION ============ -->
<section class="section" id="education">
    <div class="container">
        <p class="eyebrow">05 · Education</p>
        <h2 class="section-title mb-5">Always learning, formally and otherwise.</h2>
        <div class="row g-4">
            <?php foreach (EDUCATION as $ed): ?>
                <div class="col-md-6">
                    <div class="edu-card reveal">
                        <div class="edu-icon"><i class="bi <?= e($ed['icon']) ?>"></i></div>
                        <div>
                            <span class="exp-period"><?= e($ed['period']) ?></span>
                            <h3 class="edu-degree"><?= e($ed['degree']) ?></h3>
                            <div class="edu-school"><?= e($ed['school']) ?> <span class="sep">·</span> <span class="text-secondary"><?= e($ed['location']) ?></span></div>
                            <p class="edu-details"><?= e($ed['details']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-5 mt-2">
            <div class="col-lg-6">
                <h3 class="sub-title"><i class="bi bi-patch-check me-2"></i>Training &amp; workshops</h3>
                <ul class="list-clean">
                    <?php foreach (TRAINING as $t): ?>
                        <li class="reveal">
                            <span class="list-year"><?= e($t['year']) ?></span>
                            <div>
                                <strong><?= e($t['title']) ?></strong> — <?= e($t['org']) ?>
                                <div class="small text-secondary"><?= e($t['note']) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-lg-6">
                <h3 class="sub-title"><i class="bi bi-journal-text me-2"></i>Publications</h3>
                <?php foreach (PUBLICATIONS as $pub): ?>
                    <div class="pub-card reveal">
                        <div class="small text-secondary mb-1"><?= e($pub['authors']) ?> (<?= e($pub['year']) ?>)</div>
                        <div class="pub-title"><?= e($pub['title']) ?></div>
                        <div class="small fst-italic"><?= e($pub['venue']) ?></div>
                        <?php if ($pub['url']): ?><a class="link-arrow small mt-2 d-inline-block" href="<?= e($pub['url']) ?>" target="_blank" rel="noopener">Read paper <i class="bi bi-arrow-right"></i></a><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ============ CONTACT ============ -->
<section class="section section-alt" id="contact">
    <div class="container">
        <div class="row gy-5">
            <div class="col-lg-5">
                <p class="eyebrow">06 · Contact</p>
                <h2 class="section-title">Let's build something with your data.</h2>
                <p class="text-secondary mt-3">Whether it's a role, a research collaboration or a project idea, I'd be glad to hear from you. I usually reply within a couple of days.</p>
                <ul class="contact-list mt-4">
                    <li><i class="bi bi-envelope"></i><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
                    <?php if (setting('show_phone') === '1' && setting('phone')): ?>
                        <li><i class="bi bi-telephone"></i><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li>
                    <?php endif; ?>
                    <li><i class="bi bi-geo-alt"></i><?= e(setting('location')) ?></li>
                    <?php if (setting('linkedin')): ?><li><i class="bi bi-linkedin"></i><a href="<?= e(setting('linkedin')) ?>" target="_blank" rel="noopener">linkedin.com/in/martin-sure</a></li><?php endif; ?>
                    <?php if (setting('handshake')): ?><li><i class="bi bi-person-badge"></i><a href="<?= e(setting('handshake')) ?>" target="_blank" rel="noopener">Handshake profile</a></li><?php endif; ?>
                </ul>
            </div>
            <div class="col-lg-7">
                <form class="contact-form reveal" id="contactForm" method="post" action="<?= e(url('contact.php')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="hp-field" aria-hidden="true">
                        <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>
                    <div id="formAlert">
                        <?php foreach ($flashes as $f): ?>
                            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="cName">Name</label>
                            <input class="form-control" id="cName" name="name" required maxlength="100" autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cEmail">Email</label>
                            <input class="form-control" id="cEmail" name="email" type="email" required maxlength="150" autocomplete="email">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="cSubject">Subject</label>
                            <input class="form-control" id="cSubject" name="subject" maxlength="150">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="cMessage">Message</label>
                            <textarea class="form-control" id="cMessage" name="message" rows="5" required maxlength="5000"></textarea>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-accent btn-lg w-100" type="submit">
                                <span class="btn-label"><i class="bi bi-send me-2"></i>Send message</span>
                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
