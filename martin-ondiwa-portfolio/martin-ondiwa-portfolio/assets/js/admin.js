(() => {
    'use strict';

    // Confirm dangerous actions
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', ev => {
            if (!confirm(el.dataset.confirm)) ev.preventDefault();
        });
    });

    // Character counters
    document.querySelectorAll('[data-counter]').forEach(el => {
        const out = document.getElementById(el.dataset.counter);
        const update = () => { if (out) out.textContent = el.value.length; };
        el.addEventListener('input', update);
        update();
    });

    // "Still working on it" disables end date
    const ongoing = document.getElementById('is_ongoing');
    const endDate = document.getElementById('end_date');
    if (ongoing && endDate) {
        ongoing.addEventListener('change', () => {
            endDate.disabled = ongoing.checked;
            if (ongoing.checked) endDate.value = '';
        });
    }

    // Image picker with preview + drag & drop
    const input = document.getElementById('image');
    const zone = document.getElementById('dropzone');
    const preview = document.getElementById('imgPreview');
    const empty = document.getElementById('dzEmpty');
    const showPreview = file => {
        if (!file || !file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.classList.remove('d-none');
            empty && empty.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    };
    if (input && zone) {
        input.addEventListener('change', () => showPreview(input.files[0]));
        ['dragenter', 'dragover'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); zone.classList.add('dragover'); }));
        ['dragleave', 'drop'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); zone.classList.remove('dragover'); }));
        zone.addEventListener('drop', e => {
            if (e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                showPreview(input.files[0]);
            }
        });
    }

    const form = document.getElementById('projectForm');

    // Multi-file pickers: show what was chosen, flag files that are too big, allow drag & drop
    const limits = { gallery: window.ADMIN_LIMITS?.image, viz_files: window.ADMIN_LIMITS?.html, doc_files: window.ADMIN_LIMITS?.pdf };
    document.querySelectorAll('.file-picker').forEach(inp => {
        const list = document.getElementById(inp.dataset.list);
        const tile = document.querySelector('label[for="' + inp.id + '"]');
        const render = () => {
            list.innerHTML = '';
            const maxMb = limits[inp.id] || 9999;
            Array.from(inp.files).forEach(f => {
                const chip = document.createElement('span');
                chip.className = 'pick' + (f.size > maxMb * 1048576 ? ' bad' : '');
                if (f.type.startsWith('image/')) {
                    const im = document.createElement('img');
                    im.src = URL.createObjectURL(f);
                    chip.appendChild(im);
                }
                const t = document.createElement('span');
                t.textContent = f.name + (f.size > maxMb * 1048576 ? ' (too big)' : '');
                chip.title = f.name + ' — ' + (f.size / 1048576).toFixed(1) + ' MB';
                chip.appendChild(t);
                list.appendChild(chip);
            });
        };
        inp.addEventListener('change', render);
        if (tile) {
            ['dragenter', 'dragover'].forEach(ev => tile.addEventListener(ev, e => { e.preventDefault(); tile.classList.add('dragover'); }));
            ['dragleave', 'drop'].forEach(ev => tile.addEventListener(ev, e => { e.preventDefault(); tile.classList.remove('dragover'); }));
            tile.addEventListener('drop', e => {
                if (e.dataTransfer.files.length) { inp.files = e.dataTransfer.files; render(); }
            });
        }
    });

    // Add more dashboard/video link rows
    const addEmbed = document.getElementById('addEmbed');
    if (addEmbed) {
        addEmbed.addEventListener('click', () => {
            const rows = document.getElementById('embedRows');
            const clone = rows.querySelector('.embed-row').cloneNode(true);
            clone.querySelectorAll('input').forEach(i => { i.value = ''; });
            clone.querySelector('select').selectedIndex = 0;
            rows.appendChild(clone);
            clone.querySelector('input').focus();
        });
    }

    // Drag to reorder existing media; mark items for removal
    const mediaList = document.getElementById('mediaList');
    if (mediaList) {
        let dragged = null;
        const renumber = () => mediaList.querySelectorAll('.media-item').forEach((li, i) => { li.querySelector('.sort-input').value = i + 1; });
        mediaList.addEventListener('dragstart', e => {
            dragged = e.target.closest('.media-item');
            if (!dragged || e.target.closest('input, select, a')) { e.preventDefault(); return; }
            dragged.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        });
        mediaList.addEventListener('dragover', e => {
            e.preventDefault();
            const over = e.target.closest('.media-item');
            mediaList.querySelectorAll('.drop-target').forEach(x => x.classList.remove('drop-target'));
            if (over && over !== dragged) over.classList.add('drop-target');
        });
        mediaList.addEventListener('drop', e => {
            e.preventDefault();
            const over = e.target.closest('.media-item');
            if (dragged && over && over !== dragged) {
                const items = Array.from(mediaList.children);
                mediaList.insertBefore(dragged, items.indexOf(dragged) < items.indexOf(over) ? over.nextSibling : over);
                renumber();
                form && form.dispatchEvent(new Event('input'));
            }
        });
        mediaList.addEventListener('dragend', () => {
            mediaList.querySelectorAll('.drop-target, .dragging').forEach(x => x.classList.remove('drop-target', 'dragging'));
        });
        mediaList.querySelectorAll('.media-delete input').forEach(cb => cb.addEventListener('change', () => {
            cb.closest('.media-item').classList.toggle('marked', cb.checked);
        }));
    }

    // Warn about unsaved changes on the project form
    if (form) {
        let dirty = false;
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('submit', () => { dirty = false; });
        window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    }
})();
