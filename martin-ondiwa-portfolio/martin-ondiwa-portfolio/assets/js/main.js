(() => {
    'use strict';

    // Navbar background on scroll + back-to-top button
    const nav = document.getElementById('mainNav');
    const toTop = document.getElementById('toTop');
    const onScroll = () => {
        const y = window.scrollY;
        nav && nav.classList.toggle('scrolled', y > 40);
        toTop && toTop.classList.toggle('show', y > 600);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    toTop && toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    // Close mobile menu after clicking a link
    document.querySelectorAll('#navLinks .nav-link').forEach(link => {
        link.addEventListener('click', () => {
            const menu = document.getElementById('navLinks');
            if (menu && menu.classList.contains('show') && window.bootstrap) {
                bootstrap.Collapse.getOrCreateInstance(menu).hide();
            }
        });
    });

    // Reveal-on-scroll
    const items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(en => {
                if (en.isIntersecting) {
                    en.target.classList.add('in');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        items.forEach((el, i) => {
            el.style.transitionDelay = (i % 4) * 70 + 'ms';
            io.observe(el);
        });
    } else {
        items.forEach(el => el.classList.add('in'));
    }

    // Typed roles in hero
    const typed = document.getElementById('typed');
    if (typed && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        let roles = [];
        try { roles = JSON.parse(typed.dataset.roles || '[]'); } catch (e) { roles = []; }
        if (roles.length > 1) {
            let r = 0, c = roles[0].length, deleting = true;
            const tick = () => {
                const word = roles[r];
                typed.textContent = word.slice(0, c);
                if (deleting) {
                    c--;
                    if (c < 0) { deleting = false; r = (r + 1) % roles.length; c = 0; }
                    setTimeout(tick, 35);
                } else {
                    c++;
                    if (c > roles[r].length) { deleting = true; c = roles[r].length; setTimeout(tick, 2200); return; }
                    setTimeout(tick, 70);
                }
            };
            setTimeout(tick, 2500);
        }
    }

    // Project filters
    const filterBtns = document.querySelectorAll('.filter-btn');
    filterBtns.forEach(btn => btn.addEventListener('click', () => {
        filterBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const f = btn.dataset.filter;
        document.querySelectorAll('.project-col').forEach(col => {
            col.classList.toggle('is-hidden', f !== 'all' && col.dataset.cat !== f);
        });
    }));

    // Project gallery lightbox
    const lb = document.getElementById('lightbox');
    if (lb && window.bootstrap) {
        const modal = bootstrap.Modal.getOrCreateInstance(lb);
        const carouselEl = document.getElementById('lightboxCarousel');
        const carousel = bootstrap.Carousel.getOrCreateInstance(carouselEl, { interval: false, ride: false, keyboard: true });
        document.querySelectorAll('.gallery-item').forEach(btn => {
            btn.addEventListener('click', () => {
                carousel.to(parseInt(btn.dataset.index, 10) || 0);
                modal.show();
            });
        });
        lb.addEventListener('keydown', e => {
            if (e.key === 'ArrowLeft') carousel.prev();
            if (e.key === 'ArrowRight') carousel.next();
        });
    }

    // Hide "loading…" once an embedded dashboard has loaded
    document.querySelectorAll('.viz-frame iframe').forEach(fr => {
        fr.addEventListener('load', () => {
            const l = fr.parentElement.querySelector('.viz-loading');
            if (l) l.remove();
        });
    });

    // Contact form (AJAX with graceful fallback)
    const form = document.getElementById('contactForm');
    if (form && window.fetch) {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const alertBox = document.getElementById('formAlert');
            const btn = form.querySelector('button[type=submit]');
            const show = (type, msg) => {
                alertBox.innerHTML = '';
                const div = document.createElement('div');
                div.className = 'alert alert-' + type;
                div.textContent = msg;
                alertBox.appendChild(div);
            };
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                show('warning', 'Please fill in your name, a valid email and a message.');
                return;
            }
            btn.disabled = true;
            btn.querySelector('.spinner-border').classList.remove('d-none');
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                const data = await res.json();
                show(data.ok ? 'success' : 'danger', data.message);
                if (data.ok) { form.reset(); form.classList.remove('was-validated'); }
            } catch (e) {
                show('danger', 'Something went wrong. Please email me directly instead.');
            } finally {
                btn.disabled = false;
                btn.querySelector('.spinner-border').classList.add('d-none');
            }
        });
    }
})();
