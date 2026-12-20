'use strict';
document
    .querySelectorAll('[data-confirm]')
    .forEach((button) => (button.onclick = () => confirm(button.dataset.confirm)));
if (!matchMedia('(prefers-reduced-motion: reduce)').matches && window.IntersectionObserver) {
    const watch = new IntersectionObserver((entries) => {
        for (const entry of entries)
            if (entry.isIntersecting) {
                entry.target.classList.add('arriving');
                watch.unobserve(entry.target);
            }
    });
    document.querySelectorAll('.tiles a,.reader > p,.reader > h2').forEach((el) => watch.observe(el));
}
document.querySelectorAll('.post-filters select').forEach((select) => (select.onchange = () => select.form.requestSubmit()));
document.querySelectorAll('[data-copy]').forEach(
    (button) =>
        (button.onclick = async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                button.textContent = 'Copied';
            } catch {
                button.textContent = 'Select and copy manually';
            }
        }),
);
const people = document.getElementById('peopleList');
if (people) {
    const find = document.getElementById('findPerson');
    find.oninput = () => {
        const term = find.value.trim().toLocaleLowerCase();
        let shown = 0;
        for (const person of people.children) {
            person.hidden = !!term && !person.dataset.search.includes(term);
            if (!person.hidden) shown++;
        }
        document.getElementById('noPerson').hidden = shown > 0;
        document.getElementById('personCount').textContent = term ? `${shown} ${shown === 1 ? 'person' : 'people'} shown.` : '';
    };
    const invite = document.getElementById('invite');
    const role = () => {
        const teacher = invite.elements.role.value === 'teacher';
        const schools = document.getElementById('inviteSchools');
        schools.hidden = schools.disabled = !teacher;
    };
    invite.addEventListener('change', role);
    role();
}
const form = document.querySelector('#composer');
if (form) setup(form);
function setup(form) {
    const el = (id) => document.getElementById(id);
    const blocks = el('blocks'),
        kind = el('kind'),
        search = el('lookup'),
        chosen = el('chosen'),
        saveState = el('saveState');
    let timer,
        request,
        page = 1,
        saveTimer,
        pending,
        dirty = 0,
        failed = false;
    function order() {
        Array.from(blocks.children).forEach((row, index) => {
            row.setAttribute('role', 'group');
            row.setAttribute('aria-label', `Block ${index + 1} of ${blocks.children.length}`);
            row.querySelector('select').name = `blocks[${index}][type]`;
            row.querySelector('textarea').name = `blocks[${index}][text]`;
            for (const button of row.querySelectorAll('button')) {
                button.disabled =
                    button.dataset.move === 'up'
                        ? index === 0
                        : button.dataset.move === 'down'
                          ? index === blocks.children.length - 1
                          : blocks.children.length === 1 && !row.querySelector('select').hidden;
            }
        });
    }
    const hints = {
        paragraph: 'Write a paragraph…',
        heading: 'Section heading',
        list: 'One item per line',
        link: 'https://… (a YouTube link plays here as a video)',
    };
    function hint(row) {
        row.querySelector('textarea').placeholder = hints[row.querySelector('select').value] || '';
        row.querySelector('textarea').rows = row.querySelector('select').value === 'heading' || row.querySelector('select').value === 'link' ? 1 : 4;
    }
    const youtubeLink = /(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)[\w-]{11}/;
    function videoNote(row) {
        let note = row.querySelector('.video-note');
        const show = row.querySelector('select').value === 'link' && youtubeLink.test(row.querySelector('textarea').value);
        if (show && !note) {
            note = element('p', '▶ YouTube video · plays at this point on the page', 'hint video-note');
            row.querySelector('textarea').after(note);
        }
        if (note) note.hidden = !show;
    }
    blocks.addEventListener('change', (e) => {
        if (e.target.matches('select')) hint(e.target.closest('.block'));
        if (e.target.closest('.block')) videoNote(e.target.closest('.block'));
    });
    blocks.addEventListener('input', (e) => {
        if (e.target.matches('textarea')) videoNote(e.target.closest('.block'));
    });
    function focusBlock(row, action) {
        row.querySelector('select:not([hidden]),button:not(:disabled)')?.focus();
        el('blockUpdate').textContent = action + '. ' + row.getAttribute('aria-label');
    }
    const template = blocks.firstElementChild.cloneNode(true);
    const trash = [];
    function decorate(block) {
        const select = block.querySelector('select'),
            field = block.querySelector('textarea');
        if (!['media', 'gallery'].includes(select.value)) return;
        select.hidden = field.hidden = true;
        const preview = document.createElement('div');
        preview.className = 'media-strip';
        for (const id of field.value.split(',')) preview.append(mediaPreview(window.postMedia[id]));
        block.append(preview);
        if (field.value.split(',').every((id) => window.postMedia[id]?.kind === 'file')) {
            block.append(element('p', 'Files appear in the Files list at the end of the page.', 'hint'));
        }
    }
    for (const block of blocks.children) {
        decorate(block);
        hint(block);
        videoNote(block);
    }
    function renderCover() {
        const view = el('coverView'),
            input = form.elements.cover;
        view.replaceChildren();
        if (!input.value) return;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'soft';
        remove.textContent = 'Remove cover';
        remove.onclick = () => {
            input.value = '';
            renderCover();
            changed();
        };
        view.append('Cover', mediaPreview(window.postMedia[input.value]), remove);
    }
    renderCover();
    setupLibrary((items, mode) => {
        items.forEach((item) => (window.postMedia[item.id] = item));
        if (mode === 'cover') {
            form.elements.cover.value = items[0].id;
            renderCover();
        } else {
            if (blocks.children.length === 1 && !blocks.querySelector('textarea').value.trim())
                blocks.replaceChildren();
            for (const group of mode === 'gallery' ? [items] : items.map((m) => [m])) {
                const row = template.cloneNode(true);
                row.querySelector('select').value = mode;
                row.querySelector('textarea').value = group.map((m) => m.id).join(',');
                decorate(row);
                blocks.append(row);
            }
            order();
        }
        changed();
    });
    el('undo').onclick = () => {
        const { row, index, placeholder } = trash.pop();
        if (placeholder && !placeholder.querySelector('textarea').value) placeholder.remove();
        blocks.insertBefore(row, blocks.children[index] || null);
        el('undo').disabled = el('undo').hidden = !trash.length;
        order();
        focusBlock(row, 'Restored');
        changed();
    };
    order();
    form.querySelectorAll('[data-add]').forEach(
        (button) =>
            (button.onclick = () => {
                const block = template.cloneNode(true);
                block.querySelector('textarea').value = '';
                block.querySelector('select').value = button.dataset.add;
                hint(block);
                blocks.append(block);
                order();
                block.querySelector('textarea').focus();
                el('blockUpdate').textContent = 'Added ' + button.dataset.add + '. ' + block.getAttribute('aria-label');
                changed();
            }),
    );
    blocks.onclick = (e) => {
        const op = e.target.dataset.move;
        if (!op) return;
        const row = e.target.closest('.block');
        let focus = row;
        if (op === 'up') blocks.insertBefore(row, row.previousElementSibling);
        if (op === 'down') blocks.insertBefore(row.nextElementSibling, row);
        if (op === 'remove') {
            focus = row.nextElementSibling || row.previousElementSibling;
            trash.push({ row, index: [...blocks.children].indexOf(row) });
            el('undo').disabled = el('undo').hidden = false;
            row.remove();
            if (!focus) {
                el('addBlock').click();
                focus = blocks.firstElementChild;
                trash.at(-1).placeholder = focus;
            }
        }
        order();
        focusBlock(focus, op === 'remove' ? 'Removed. Now on the next available block' : 'Moved');
        changed();
    };
    function load(paginating = false) {
        if (paginating) {
            el('count').tabIndex = -1;
            el('count').focus();
        }
        clearTimeout(timer);
        request?.abort();
        request = new AbortController();
        el('count').textContent = 'Searching…';
        el('next').disabled = el('prev').disabled = true;
        el('resultsList').replaceChildren();
        timer = setTimeout(async () => {
            try {
                const res = await fetch(
                    '/portal/activities?' + new URLSearchParams({ q: search.value, page }),
                    { signal: request.signal, headers: { Accept: 'application/json' } },
                );
                if (!res.ok) throw Error();
                const data = await res.json();
                for (const item of data.items) {
                    const label = document.createElement('label'),
                        box = document.createElement('input');
                    label.className = 'choice';
                    box.type = 'checkbox';
                    box.value = item.id;
                    box.checked = !!chosen.querySelector(`input[value="${item.id}"]`);
                    label.append(box, `${item.title} · ${item.country} · ${item.topic}`);
                    box.onchange = () => {
                        if (box.checked) {
                            const chip = document.createElement('button'),
                                input = document.createElement('input');
                            input.name = 'related[]';
                            input.type = 'hidden';
                            input.value = item.id;
                            chip.type = 'button';
                            chip.className = 'soft';
                            chip.append(item.title + ' ×', input);
                            chosen.append(chip);
                        } else chosen.querySelector(`input[value="${item.id}"]`)?.parentElement.remove();
                        changed();
                    };
                    el('resultsList').append(label);
                }
                el('count').textContent = data.total
                    ? `${page} / ${data.pages} · ${data.total} ${data.total === 1 ? 'result' : 'results'}`
                    : 'No matches. Try another title.';
                el('next').disabled = page >= data.pages;
                el('prev').disabled = page <= 1;
                if (paginating && document.activeElement === el('count')) {
                    (el('resultsList').querySelector('input') || search).focus();
                }
            } catch (e) {
                if (e.name !== 'AbortError') el('count').textContent = 'Unable to load. Search again.';
            }
        }, 220);
    }
    chosen.onclick = (e) => {
        const chip = e.target.closest('button');
        if (!chip) return;
        const input = el('resultsList').querySelector(`input[value="${chip.querySelector('input').value}"]`);
        if (input) input.checked = false;
        chip.remove();
        search.focus();
        changed();
    };
    search.oninput = () => {
        page = 1;
        load();
    };
    search.onkeydown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            el('resultsList').querySelector('input')?.focus();
        }
    };
    el('next').onclick = () => {
        page++;
        load(true);
    };
    el('prev').onclick = () => {
        page--;
        load(true);
    };
    kind.onchange = () => {
        form.querySelectorAll('[data-kind]').forEach(
            (field) => (field.disabled = field.hidden = !field.dataset.kind.split(' ').includes(kind.value)),
        );
        if (kind.value === 'news') load();
    };
    kind.onchange();
    const autosave = form.querySelector('[value="draft"]');
    function changed() {
        if (!autosave) return;
        dirty++;
        saveState.textContent = 'Unsaved changes';
        clearTimeout(saveTimer);
        saveTimer = setTimeout(save, 1800);
    }
    async function save() {
        if (pending || !form.checkValidity()) return;
        const seq = dirty,
            data = new FormData(form);
        const creating = !kind.disabled;
        if (creating) kind.disabled = form.elements.school_id.disabled = true;
        data.set('intent', 'draft');
        saveState.textContent = 'Saving…';
        pending = fetch(form.action, {
            method: 'POST',
            body: data,
            headers: { Accept: 'application/json' },
        })
            .then(async (r) => {
                if (!r.ok) throw Error();
                const saved = await r.json();
                form.elements.version.value = saved.version;
                if (creating) {
                    form.action = '/portal/posts/' + saved.id;
                    history.replaceState(null, '', form.action);
                    document.querySelector('h1').textContent = 'Edit post';
                    const language = el('postLanguage');
                    if (language?.hidden) {
                        language.querySelector('a').href = '/portal/new?translate=' + saved.id;
                        language.hidden = false;
                    }
                }
                saveState.textContent = 'Saved ' + new Date().toLocaleTimeString();
                failed = false;
            })
            .catch(() => {
                if (creating) kind.disabled = form.elements.school_id.disabled = false;
                failed = true;
                saveState.textContent = 'Save failed. Check your fields or reload the latest version.';
            });
        await pending;
        pending = null;
        if (seq !== dirty) changed();
    }
    form.addEventListener('input', (e) => {
        if (e.target !== search) changed();
    });
    form.onsubmit = async (e) => {
        clearTimeout(saveTimer);
        if (pending) {
            e.preventDefault();
            await pending;
            if (!failed) form.requestSubmit(e.submitter);
        }
    };
}

function element(tag, text = '', cls = '') {
    const node = document.createElement(tag);
    node.textContent = text;
    node.className = cls;
    return node;
}
function mediaPreview(item) {
    const box = element('div', '', 'media-preview');
    if (!item) return element('span', 'Unavailable attachment');
    if (item.kind === 'image' && item.usable !== false) {
        const img = element('img');
        img.src = '/media/' + item.id + '/thumb';
        img.alt = item.description;
        img.loading = 'lazy';
        box.append(img);
    } else
        box.append(
            element('strong', item.kind === 'file' ? item.name.split('.').pop().toUpperCase() : item.kind),
        );
    box.append(element('span', item.name));
    return box;
}
if (!form && document.querySelector('#library')) setupLibrary();
function shortDate(value) {
    return new Date(value + 'T12:00:00').toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
function consent(m) {
    if (!window.mediaPermissions) return m.revoked_at ? ['Removed from website', 'bad'] : null;
    if (m.revoked_at) return ['Permission revoked', 'bad'];
    if (!m.permission || !m.expires) return ['No permission record', 'bad'];
    const days = (new Date(m.expires + 'T23:59:59') - new Date()) / 864e5;
    if (days < 0) return ['Permission expired ' + shortDate(m.expires), 'bad'];
    if (days <= 30) return ['Permission ends ' + shortDate(m.expires), 'warn'];
    return ['Permission until ' + shortDate(m.expires), 'ok'];
}
function chip(text, tone = '') {
    return element('span', text, 'chip ' + tone);
}
function kindLabel(m) {
    return { image: 'Photo', video: 'Video', youtube: 'YouTube video', file: 'Document' }[m.kind] || 'File';
}
document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('click', (e) => {
        if (e.target.closest('[data-close]')) dialog.close();
    });
});
function setupLibrary(insert) {
    const el = (id) => document.getElementById(id),
        panel = el('library'),
        school = insert ? form.elements.school_id : el('librarySchool'),
        selected = new Map(),
        upload = el('upload'),
        uploadDialog = el('uploadDialog'),
        detail = el('mediaDetail'),
        csrf = upload.elements._token.value;
    let page = 1,
        timer,
        request,
        jobs = [],
        busy = false,
        schoolId = school.value,
        items = [];
    function status(text) {
        el('mediaStatus').textContent = text;
    }
    function update() {
        for (const card of el('collection').children) {
            const on = selected.has(+card.dataset.id);
            card.classList.toggle('is-selected', on);
            const box = card.querySelector('input[type=checkbox]');
            if (box) box.checked = on;
        }
        if (!insert) return;
        const photos = [...selected.values()].every((m) => m.kind === 'image');
        el('insert').disabled = !selected.size;
        el('insert').textContent = selected.size > 1 ? 'Insert ' + selected.size + ' items' : 'Insert';
        el('selectionCount').textContent = selected.size
            ? selected.size + (selected.size === 1 ? ' item selected' : ' items selected')
            : 'Select one or more items.';
        el('setCover').disabled = !photos || selected.size !== 1;
        el('groupPhotos').disabled = !photos || selected.size < 2 || selected.size > 30;
    }
    function toggle(m) {
        if (selected.has(m.id)) selected.delete(m.id);
        else selected.set(m.id, m);
        update();
    }
    if (insert) {
        el('openLibrary').onclick = () => {
            panel.showModal();
            load();
            el('findMedia').focus();
        };
        el('closeLibrary').onclick = () => panel.close();
        panel.addEventListener('close', () => {
            selected.clear();
            update();
            el('openLibrary').focus();
        });
        for (const [id, mode] of Object.entries({
            insert: 'media',
            groupPhotos: 'gallery',
            setCover: 'cover',
        })) {
            el(id).onclick = () => {
                insert([...selected.values()], mode);
                panel.close();
            };
        }
    }
    el('openUpload').onclick = () => {
        uploadDialog.showModal();
        el('files').focus();
    };
    function card(m) {
        const tile = element('article', '', 'media-card');
        tile.dataset.id = m.id;
        const open = element('button', '', 'media-thumb');
        open.type = 'button';
        open.setAttribute('aria-label', (insert && m.usable ? 'Select ' : 'Details · ') + m.name);
        open.append(mediaPreview(m));
        open.onclick = () => (insert && m.usable ? toggle(m) : showDetail(m));
        tile.append(open);
        if (insert && m.usable) {
            const box = element('input');
            box.type = 'checkbox';
            box.className = 'pick';
            box.tabIndex = -1;
            box.setAttribute('aria-hidden', 'true');
            box.onchange = () => toggle(m);
            tile.append(box);
        }
        const meta = element('div', '', 'media-meta');
        meta.append(element('strong', m.name, 'media-name'), element('p', m.description, 'media-desc'));
        const state = consent(m);
        const chips = element('div', '', 'chips');
        if (state) chips.append(chip(...state));
        chips.append(chip(m.uses.length ? 'Used in ' + m.uses.length + (m.uses.length === 1 ? ' post' : ' posts') : 'Not used'));
        meta.append(chips);
        const more = element('button', 'Details', 'textlink');
        more.type = 'button';
        more.setAttribute('aria-label', 'Details · ' + m.name);
        more.onclick = () => showDetail(m);
        meta.append(more);
        tile.append(meta);
        return tile;
    }
    function fact(list, term, value) {
        if (value === null || value === undefined || value === '') return;
        list.append(element('dt', term), element('dd', value));
    }
    function showDetail(m) {
        el('detailTitle').textContent = m.name;
        const body = el('detailBody'),
            actions = el('detailActions');
        body.replaceChildren();
        actions.replaceChildren(element('span'));
        const view = element('div', '', 'detail-preview');
        if (m.usable && m.kind === 'image') {
            const img = element('img');
            img.src = '/media/' + m.id;
            img.alt = m.description;
            view.append(img);
        } else if (m.usable && m.kind === 'video') {
            const video = element('video');
            video.src = '/media/' + m.id;
            video.controls = true;
            video.preload = 'metadata';
            view.append(video);
        } else view.append(mediaPreview(m));
        const facts = element('dl', '', 'facts');
        fact(facts, 'Type', kindLabel(m) + (m.bytes ? ' · ' + Math.max(1, Math.round(m.bytes / 1024)) + ' KB' : ''));
        fact(facts, 'Description', m.description);
        fact(facts, 'Uploaded', (m.created_at ? shortDate(m.created_at.slice(0, 10)) : '') + (m.author ? ' by ' + m.author : ''));
        if (m.transcript) fact(facts, 'Transcript', m.transcript);
        const info = element('div', '', 'stack');
        info.append(facts);
        const state = consent(m);
        const asking = !!window.mediaPermissions;
        const permit = element('section', '', 'consent stack');
        permit.append(element('h3', asking ? 'Permission to publish' : 'On the website'));
        if (state) permit.append(chip(...state));
        if (asking) {
            const record = element('dl', '', 'facts');
            fact(record, 'Record', m.permission || 'None');
            fact(record, 'Valid until', m.expires ? shortDate(m.expires) : '—');
            permit.append(
                record,
                element(
                    'p',
                    'The school’s written permission for this material. Posts using it are hidden from the website when it ends or is revoked.',
                    'hint',
                ),
            );
        } else if (!m.revoked_at)
            permit.append(element('p', 'Posts using this file show it on the website. Remove it to hide those posts at once.', 'hint'));
        if (m.canRevoke) {
            const revoke = element('button', asking ? 'Revoke permission' : 'Remove from website', 'soft danger');
            revoke.type = 'button';
            revoke.onclick = async () => {
                if (
                    !confirm(
                        (asking ? 'Revoke permission for this file?' : 'Remove this file from the website?') +
                            ' This cannot be undone. Every published post using it is hidden immediately.',
                    )
                )
                    return;
                try {
                    const res = await fetch('/portal/library/' + m.id + '/revoke', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    });
                    if (!res.ok) throw Error();
                    selected.delete(m.id);
                    detail.close();
                    await load();
                    status((asking ? 'Permission revoked.' : 'File removed from the website.') + ' Posts using it are hidden.');
                } catch {
                    status('Could not update the file. Please try again.');
                }
            };
            permit.append(revoke);
        }
        if (asking || m.canRevoke || m.revoked_at) info.append(permit);
        const uses = element('section', '', 'stack');
        uses.append(element('h3', 'Used in'));
        if (!m.uses.length) uses.append(element('p', 'Not used in any post yet.', 'hint'));
        else {
            const list = element('ul', '', 'use-list');
            for (const use of m.uses) {
                const item = element('li');
                if (use.url) {
                    const link = element('a', use.title + ' ↗');
                    link.href = use.url;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    item.append(link);
                } else item.append(element('span', use.title));
                item.append(' ', chip(use.state, use.state === 'Published' ? 'ok' : ''));
                list.append(item);
            }
            uses.append(list);
        }
        info.append(uses);
        body.append(view, info);
        if (m.usable) {
            const open = element('a', m.kind === 'file' ? 'Download' : 'Open in new tab ↗', 'soft');
            open.href = m.youtube ? 'https://www.youtube.com/watch?v=' + m.youtube : '/media/' + m.id;
            open.target = '_blank';
            open.rel = 'noopener noreferrer';
            actions.append(open);
        }
        if (m.canDelete && !insert) {
            const remove = element('button', 'Delete', 'soft danger');
            remove.type = 'button';
            remove.onclick = async () => {
                if (!confirm('Permanently delete this file from the library?')) return;
                remove.disabled = true;
                try {
                    const response = await fetch('/portal/library/' + m.id, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    });
                    if (response.status === 409) {
                        detail.close();
                        await load();
                        status('File in use. Remove it from its posts first.');
                        return;
                    }
                    if (!response.ok) throw Error();
                    detail.close();
                    if (el('collection').children.length === 1 && page > 1) page--;
                    await load();
                    status('File deleted.');
                } catch {
                    status('Could not delete the file. Refresh and try again.');
                    remove.disabled = false;
                }
            };
            actions.append(remove);
        } else if (!insert && m.uses.length) {
            actions.append(element('span', 'Remove it from its posts before deleting.', 'hint'));
        }
        if (insert && m.usable) {
            const pick = element('button', selected.has(m.id) ? 'Deselect' : 'Select', 'btn');
            pick.type = 'button';
            pick.onclick = () => {
                toggle(m);
                detail.close();
            };
            actions.append(pick);
        }
        detail.showModal();
    }
    async function load() {
        request?.abort();
        request = new AbortController();
        status('Loading…');
        try {
            const result = await fetch(
                '/portal/library?' +
                    new URLSearchParams({
                        school_id: school.value,
                        q: el('findMedia').value,
                        kind: el('fileKind').value,
                        page,
                    }),
                { headers: { Accept: 'application/json' }, signal: request.signal },
            );
            if (!result.ok) throw Error();
            const data = await result.json();
            items = data.data;
            el('collection').replaceChildren(...items.map(card));
            update();
            status(
                data.total
                    ? `${data.total} ${data.total === 1 ? 'item' : 'items'}`
                    : el('findMedia').value || el('fileKind').value
                      ? 'No matching media. Try another search.'
                      : 'No media yet. Choose Upload to add photos, videos or documents.',
            );
            el('filePage').textContent = page + ' / ' + data.last_page;
            el('older').parentElement.hidden = data.last_page <= 1;
            el('older').disabled = page <= 1;
            el('newer').disabled = page >= data.last_page;
        } catch (e) {
            if (e.name !== 'AbortError') status('Library unavailable. Check your connection or sign in again.');
        }
    }
    el('older').onclick = () => {
        page--;
        load();
    };
    el('newer').onclick = () => {
        page++;
        load();
    };
    school.addEventListener('change', () => {
        if (
            busy ||
            jobs.length ||
            (insert && (form.elements.cover.value || el('blocks').querySelector('select[hidden]')))
        ) {
            school.value = schoolId;
            alert('Finish the upload and remove selected media before changing school.');
            return;
        }
        schoolId = school.value;
        selected.clear();
        update();
        page = 1;
        if (!insert || panel.open) load();
    });
    el('findMedia').oninput = () => {
        clearTimeout(timer);
        page = 1;
        timer = setTimeout(load, 240);
    };
    el('fileKind').onchange = () => {
        page = 1;
        load();
    };
    function prepare() {
        el('queue').replaceChildren();
        const files = [...el('files').files];
        jobs = files.map((file) => {
            const url = typeof file === 'string',
                video = url || /\.mp4$/i.test(file.name);
            const box = element('div', '', 'stack queue-item'),
                description = element('input'),
                transcript = element('textarea'),
                progress = element('progress'),
                message = element('span', '', 'hint');
            progress.max = 100;
            progress.value = 0;
            message.setAttribute('role', 'status');
            box.append(element('strong', url ? 'YouTube video' : file.name));
            function field(input, title, max, hint) {
                const label = element('label', title);
                input.maxLength = max;
                input.required = true;
                if (hint) input.placeholder = hint;
                label.append(input);
                box.append(label);
            }
            field(description, video ? 'Short description' : 'Description (read aloud to blind visitors)', 500, 'What does it show?');
            let captions;
            if (video) {
                field(transcript, 'Transcript, or what happens in a silent video', 10000);
                captions = element('input');
                captions.type = 'checkbox';
                captions.required = true;
                const label = element('label', '', 'choice');
                label.append(captions, 'I checked the captions, or this video is silent.');
                box.append(label);
            }
            box.append(progress, message);
            el('queue').append(box);
            return { file, url, description, transcript, progress, message, captions };
        });
        el('startUpload').textContent = jobs.length > 1 ? 'Upload ' + jobs.length + ' items' : 'Upload';
    }
    el('files').onchange = prepare;
    function send(job, schoolId) {
        const body = new FormData(upload);
        body.set('school_id', schoolId);
        body.set(job.url ? 'url' : 'file', job.file);
        if (job.captions?.checked) body.set('captions', 'yes');
        body.set('description', job.description.value);
        if (job.transcript.value) body.set('transcript', job.transcript.value);
        return new Promise((resolve) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/portal/library');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.responseType = 'json';
            xhr.timeout = 120000;
            job.message.textContent = 'Uploading…';
            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) job.progress.value = (e.loaded * 100) / e.total;
            };
            xhr.upload.onload = () => (job.message.textContent = 'Scanning and processing…');
            xhr.onloadend = () => {
                job.done = xhr.status === 201;
                job.id = xhr.response?.id;
                job.message.textContent = job.done
                    ? 'Saved'
                    : xhr.response?.message || 'Upload interrupted. Retry this file.';
                if (job.done) {
                    if (job.captions) job.captions.disabled = true;
                    job.description.disabled = job.transcript.disabled = true;
                } else job.progress.value = 0;
                resolve();
            };
            xhr.send(body);
        });
    }
    uploadDialog.addEventListener('cancel', (e) => busy && e.preventDefault());
    upload.onsubmit = async (e) => {
        e.preventDefault();
        if (busy) return;
        if (!jobs.length) {
            alert('Choose one or more files.');
            return;
        }
        busy = true;
        const target = school.value;
        const button = el('startUpload');
        button.disabled = el('files').disabled = true;
        for (const job of jobs) if (!job.done) await send(job, target);
        const failed = jobs.some((j) => !j.done);
        const saved = jobs.filter((j) => j.done).length;
        button.disabled = el('files').disabled = busy = false;
        button.textContent = failed ? 'Retry failed uploads' : 'Upload';
        if (!failed) {
            upload.reset();
            jobs = [];
            el('queue').replaceChildren();
            uploadDialog.close();
        }
        page = 1;
        el('findMedia').value = el('fileKind').value = '';
        if (!insert || panel.open) await load();
        status(failed ? 'Some files were not saved. Check them and retry.' : saved + (saved === 1 ? ' item uploaded.' : ' items uploaded.'));
    };
    if (!insert) load();
}

// Close any open dialog when a click starts and ends outside it. Dialogs that must stay open cancel the "cancel" event.
if (!window.dialogOutsideClose) {
  window.dialogOutsideClose = true;
  const outside = (dialog, e) => {
    const box = dialog.getBoundingClientRect();
    return e.clientX < box.left || e.clientX > box.right || e.clientY < box.top || e.clientY > box.bottom;
  };
  let pressed = null;
  document.addEventListener('pointerdown', (e) => {
    pressed = e.target instanceof HTMLDialogElement && e.target.open && outside(e.target, e) ? e.target : null;
  });
  document.addEventListener('click', (e) => {
    const dialog = e.target;
    if (!(dialog instanceof HTMLDialogElement) || !dialog.open || dialog !== pressed || !outside(dialog, e)) return;
    pressed = null;
    if (dialog.dispatchEvent(new Event('cancel', { cancelable: true }))) dialog.close();
  });
}
