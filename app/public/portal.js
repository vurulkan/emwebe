'use strict';
// Portal text in the page language; layout.blade.php sends the dictionary as window.strings.
const __ = (text, values = {}) =>
    Object.entries(values).reduce((s, [key, value]) => s.replaceAll(':' + key, value), window.strings?.[text] ?? text);
const pageLanguage = document.documentElement.lang || 'en';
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
                button.textContent = __('Copied');
            } catch {
                button.textContent = __('Select and copy manually');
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
        document.getElementById('personCount').textContent = term ? __(shown === 1 ? ':count person shown.' : ':count people shown.', { count: shown }) : '';
    };
    const invite = document.getElementById('invite');
    const role = () => {
        const chosenRole = invite.elements.role.value;
        const schools = document.getElementById('inviteSchools');
        const languages = document.getElementById('inviteLanguages');
        schools.hidden = schools.disabled = chosenRole !== 'teacher';
        if (languages) languages.hidden = languages.disabled = chosenRole !== 'translator';
    };
    const language = document.getElementById('inviteLanguage');
    let chosen = false;
    language?.addEventListener('change', () => (chosen = true));
    invite.addEventListener('change', (e) => {
        const first = invite.querySelector('[name="schools[]"]:checked');
        if (language && !chosen && e.target.name === 'schools[]' && first) language.value = first.dataset.language;
        const firstLanguage = invite.querySelector('[name="languages[]"]:checked');
        if (language && !chosen && e.target.name === 'languages[]' && firstLanguage) language.value = firstLanguage.value;
    });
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
        saveState = el('saveState'),
        // A translation follows the English layout: photos and settings are read-only; files, videos and links can be replaced.
        locked = 'translation' in form.dataset;
    let replacing = null;
    if (matchMedia('(max-width: 800px)').matches) form.querySelectorAll('details.reference').forEach((d) => (d.open = false));
    document.querySelectorAll('[data-leave]').forEach(
        (link) => (link.onclick = (e) => form.dataset.unsaved && !confirm(__('Leave this page? Unsaved changes will be lost.')) && e.preventDefault()),
    );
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
            row.setAttribute('aria-label', __('Block :n of :total', { n: index + 1, total: blocks.children.length }));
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
        paragraph: __('Write a paragraph…'),
        heading: __('Section heading'),
        list: __('One item per line'),
        link: __('https://… (YouTube links appear as videos)'),
    };
    function hint(row) {
        row.querySelector('textarea').placeholder = hints[row.querySelector('select').value] || '';
        row.querySelector('textarea').rows = row.querySelector('select').value === 'heading' || row.querySelector('select').value === 'link' ? 1 : 4;
    }
    function videoNote(row) {
        let note = row.querySelector('.video-note');
        const show = row.querySelector('select').value === 'link' && !!youtubeId(row.querySelector('textarea').value);
        if (show && !note) {
            note = element('p', '▶ ' + __('YouTube video · The player will appear here'), 'hint video-note');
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
        remove.textContent = __('Remove cover');
        remove.onclick = () => {
            input.value = '';
            renderCover();
            changed();
        };
        view.append(__('Cover'), mediaPreview(window.postMedia[input.value]));
        if (!locked) view.append(remove);
    }
    renderCover();
    const syncMedia = setupMediaTexts(form, blocks, locked, changed);
    syncMedia();
    setupLibrary((items, mode) => {
        items.forEach((item) => (window.postMedia[item.id] = item));
        if (replacing) {
            const row = replacing,
                item = items[0],
                family = item.kind === 'file' ? 'file' : ['video', 'youtube'].includes(item.kind) ? 'video' : '';
            replacing = null;
            if (items.length !== 1 || mode !== 'media' || family !== row.querySelector('[data-replace]').dataset.replace) {
                alert(__('Choose one replacement of the same type as the original.'));
                return;
            }
            row.querySelector('textarea').value = item.id;
            row.querySelector('.media-strip').replaceChildren(mediaPreview(item));
            changed();
            return;
        }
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
        focusBlock(row, __('Restored'));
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
                el('blockUpdate').textContent = __('Added :type', { type: __(button.dataset.add[0].toUpperCase() + button.dataset.add.slice(1)) }) + '. ' + block.getAttribute('aria-label');
                changed();
            }),
    );
    blocks.onclick = (e) => {
        const swap = e.target.closest('[data-replace]');
        if (swap) {
            replacing = swap.closest('.block');
            el('openLibrary').click();
            // Runs after the library's own close handler: back to this button, and a cancelled choice is forgotten.
            el('library').addEventListener('close', () => ((replacing = null), swap.focus()), { once: true });
            return;
        }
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
        focusBlock(focus, __(op === 'remove' ? 'Block removed' : 'Moved'));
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
        el('count').textContent = __('Searching…');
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
                    ? `${page} / ${data.pages} · ` + __(data.total === 1 ? ':count result' : ':count results', { count: data.total })
                    : __('No matches. Try another title.');
                el('next').disabled = page >= data.pages;
                el('prev').disabled = page <= 1;
                if (paginating && document.activeElement === el('count')) {
                    (el('resultsList').querySelector('input') || search).focus();
                }
            } catch (e) {
                if (e.name !== 'AbortError') el('count').textContent = __('Unable to load. Search again.');
            }
        }, 220);
    }
    chosen.onclick = (e) => {
        if (locked) return;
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
    function changed(structure = true) {
        if (structure) syncMedia();
        form.dataset.unsaved = 1;
        if (!autosave) return;
        dirty++;
        saveState.textContent = __('Unsaved changes');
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
        saveState.textContent = __('Saving…');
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
                    document.querySelector('h1').textContent = __('Edit post');
                    const language = el('postLanguage');
                    if (language?.hidden) {
                        for (const link of language.querySelectorAll('a')) link.href = `/portal/new?translate=${saved.id}&lang=${link.hreflang}`;
                        language.hidden = false;
                    }
                }
                saveState.textContent = __('Saved :time', { time: new Date().toLocaleTimeString(pageLanguage) });
                failed = false;
                if (seq === dirty) delete form.dataset.unsaved;
            })
            .catch(() => {
                if (creating) kind.disabled = form.elements.school_id.disabled = false;
                failed = true;
                saveState.textContent = __('Save failed. Check your fields or reload the latest version.');
            });
        await pending;
        pending = null;
        if (seq !== dirty) changed();
    }
    form.addEventListener('input', (e) => {
        if (e.target !== search) changed(blocks.contains(e.target));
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

function youtubeId(value) {
    try {
        const url = new URL(value);
        if (url.protocol !== 'https:' || url.username || url.password || url.port) return;
        let id;
        if (url.hostname === 'youtu.be') id = url.pathname.slice(1);
        if (['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(url.hostname))
            id = url.pathname === '/watch' ? url.searchParams.get('v') : url.pathname.match(/^\/(?:embed|shorts)\/([^/]+)$/)?.[1];
        if (id && /^[\w-]{11}$/.test(id)) return id;
    } catch {
        // The link is still being typed.
    }
}

function textFields(box, item, values, language, required, id = null) {
    const fields = {};
    function add(key, title, limit, rows) {
        const label = element('label', title);
        const input = element('textarea');
        input.rows = rows;
        input.maxLength = limit;
        input.lang = language;
        input.required = required;
        input.name = id ? `media_texts[${id}][${key}]` : key;
        input.value = values[key] ?? '';
        label.append(input);
        box.append(label);
        fields[key] = input;
    }
    add('description', item.kind === 'image' ? __('Description for screen readers') : __('Short description'), 500, 2);
    if (['video', 'youtube'].includes(item.kind))
        add('transcript', __('Transcript or description of a video without sound'), 10000, 5);
    return fields;
}

function libraryFields(box, item, upload = false) {
    const tabs = element('div', '', 'media-languages');
    tabs.setAttribute('role', 'group');
    tabs.setAttribute('aria-label', __('Language'));
    const panels = new Map();
    const translations = {};
    box.append(tabs);
    function select(code) {
        for (const [language, { button, panel }] of panels) {
            panel.hidden = language !== code;
            button.setAttribute('aria-pressed', String(language === code));
        }
    }
    for (const [code, name] of Object.entries(window.mediaLanguages)) {
        const button = element('button', code.toUpperCase());
        button.type = 'button';
        button.lang = code;
        button.title = name;
        button.setAttribute('aria-label', name);
        button.onclick = () => select(code);
        tabs.append(button);
        const panel = element('div', '', 'stack');
        const heading = element('strong', name);
        heading.lang = code;
        panel.append(heading);
        box.append(panel);
        const english = code === 'en';
        const fields = textFields(panel, item, english ? item : item.translations?.[code] ?? {}, code, english);
        for (const input of Object.values(fields)) {
            if (upload || !english) input.removeAttribute('name');
            input.addEventListener('invalid', () => select(code));
        }
        if (!english) translations[code] = fields;
        panels.set(code, { button, panel, fields });
    }
    tabs.hidden = panels.size === 1;
    select('en');
    return {
        ...panels.get('en').fields,
        translations,
        disable: () => panels.forEach(({ fields }) => Object.values(fields).forEach(input => input.disabled = true)),
    };
}

function setupMediaTexts(form, blocks, translating, changed) {
    const panel = document.getElementById('mediaTexts');
    const list = document.getElementById('mediaFields');
    // Keep the actual inputs during removal/undo, but submit only the attached ones.
    const cache = new Map();
    let previous = '';
    function editor(id) {
        if (cache.has(id)) return cache.get(id);
        const link = id.startsWith('yt_');
        const item = link ? { kind: 'youtube', name: 'YouTube · ' + id.slice(3) } : window.postMedia[id];
        const box = element('section', '', 'stack media-text');
        const heading = element('h3', item.name);
        heading.id = 'media-heading-' + id;
        box.setAttribute('aria-labelledby', heading.id);
        box.append(heading);
        if (item.kind === 'image') {
            const preview = mediaPreview(item);
            preview.setAttribute('aria-hidden', 'true');
            box.append(preview);
        }
        if (translating) {
            const source = window.mediaSource[id] || item;
            if (source.description || source.transcript) {
                const reference = element('details', '', 'reference');
                reference.lang = 'en';
                reference.open = true;
                reference.append(element('summary', 'English'));
                for (const value of [source.description, source.transcript]) if (value) reference.append(element('p', value));
                box.append(reference);
            }
        }
        const defaults = () => translating ? window.postMedia[id]?.translations?.[panel.dataset.language] ?? {} : window.postMedia[id] ?? {};
        const values = window.mediaTexts[id] || defaults();
        const fields = textFields(box, item, values, panel.dataset.language, !translating && !link, id);
        if (!link) {
            const apply = element('button', __('Use library text'), 'soft');
            apply.type = 'button';
            const update = () => (apply.hidden = !Object.entries(fields).some(([key, input]) => defaults()[key] && input.value !== defaults()[key]));
            apply.onclick = () => {
                for (const [key, input] of Object.entries(fields)) if (defaults()[key]) input.value = defaults()[key];
                fields.description.focus();
                update();
                changed();
            };
            box.addEventListener('input', update);
            box.addEventListener('librarytext', update);
            box.append(apply);
            update();
        }
        cache.set(id, box);
        return box;
    }
    return () => {
        const ids = new Set();
        const add = (id) => { if (id && window.postMedia[id]) ids.add(id); };
        add(form.elements.cover.value);
        for (const row of blocks.children) {
            const type = row.querySelector('select').value;
            const text = row.querySelector('textarea').value;
            if (type === 'media' || type === 'gallery') text.split(',').forEach(add);
            if (type === 'link') {
                const id = youtubeId(text);
                if (id) ids.add('yt_' + id);
            }
        }
        const key = [...ids].join(',');
        if (key === previous) return;
        previous = key;
        panel.hidden = !ids.size;
        list.replaceChildren(...Array.from(ids, editor));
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
    if (!item) return element('span', __('Unavailable attachment'));
    if (item.kind === 'image' && item.usable !== false) {
        const img = element('img');
        img.src = '/media/' + item.id + '/thumb';
        img.alt = item.description;
        img.lang = 'en';
        img.loading = 'lazy';
        box.append(img);
    } else
        box.append(
            element('strong', item.kind === 'file' ? item.name.split('.').pop().toUpperCase() : kindLabel(item)),
        );
    box.append(element('span', item.name));
    return box;
}
if (!form && document.querySelector('#library')) setupLibrary();
function shortDate(value) {
    return new Date(value + 'T12:00:00').toLocaleDateString(pageLanguage, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
function consent(m) {
    if (!window.mediaPermissions) return m.revoked_at ? [__('Removed from website'), 'bad'] : null;
    if (m.revoked_at) return [__('Permission revoked'), 'bad'];
    if (!m.permission || !m.expires) return [__('No permission record'), 'bad'];
    const days = (new Date(m.expires + 'T23:59:59') - new Date()) / 864e5;
    if (days < 0) return [__('Permission expired :date', { date: shortDate(m.expires) }), 'bad'];
    if (days <= 30) return [__('Permission ends :date', { date: shortDate(m.expires) }), 'warn'];
    return [__('Permission until :date', { date: shortDate(m.expires) }), 'ok'];
}
function chip(text, tone = '') {
    return element('span', text, 'chip ' + tone);
}
function kindLabel(m) {
    return __({ image: 'Photo', video: 'Video', youtube: 'YouTube video', file: 'Document' }[m.kind] || 'File');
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
        el('insert').textContent = selected.size > 1 ? __('Insert :count items', { count: selected.size }) : __('Insert');
        el('selectionCount').textContent = selected.size
            ? __(selected.size === 1 ? ':count item selected' : ':count items selected', { count: selected.size })
            : __('Select one or more items.');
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
        open.setAttribute('aria-label', __(insert && m.usable ? 'Select :name' : 'Details · :name', { name: m.name }));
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
        const description = element('p', m.description, 'media-desc');
        description.lang = 'en';
        meta.append(element('strong', m.name, 'media-name'), description);
        const state = consent(m);
        const chips = element('div', '', 'chips');
        if (state) chips.append(chip(...state));
        chips.append(chip(m.uses.length ? __(m.uses.length === 1 ? 'Used in :count post' : 'Used in :count posts', { count: m.uses.length }) : __('Not used')));
        meta.append(chips);
        const more = element('button', __('Details'), 'textlink');
        more.type = 'button';
        more.setAttribute('aria-label', __('Details · :name', { name: m.name }));
        more.onclick = () => showDetail(m);
        meta.append(more);
        tile.append(meta);
        return tile;
    }
    function fact(list, term, value, language) {
        if (value === null || value === undefined || value === '') return;
        const text = element('dd', value);
        if (language) text.lang = language;
        list.append(element('dt', term), text);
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
            img.lang = 'en';
            view.append(img);
        } else if (m.usable && m.kind === 'video') {
            const video = element('video');
            video.src = '/media/' + m.id;
            video.controls = true;
            video.preload = 'metadata';
            view.append(video);
        } else view.append(mediaPreview(m));
        const facts = element('dl', '', 'facts');
        fact(facts, __('Type'), kindLabel(m) + (m.bytes ? ' · ' + Math.max(1, Math.round(m.bytes / 1024)) + ' KB' : ''));
        fact(facts, __('Description'), m.description, 'en');
        fact(facts, __('Uploaded'), (m.created_at ? shortDate(m.created_at.slice(0, 10)) : '') + (m.author ? ' · ' + m.author : ''));
        if (m.transcript) fact(facts, __('Transcript'), m.transcript, 'en');
        const info = element('div', '', 'stack');
        info.append(facts);
        if (m.canEdit) {
            const edit = element('details', '', 'edit-media');
            const fields = element('form', '', 'stack');
            edit.append(element('summary', __('Edit library text')), fields);
            fields.append(element('p', __('To update an existing post, choose “Use library text” in the post editor and submit it for review.'), 'hint'));
            const editor = libraryFields(fields, m);
            const save = element('button', __('Save text'), 'btn');
            const message = element('p', '', 'hint');
            message.setAttribute('role', 'status');
            fields.append(save, message);
            fields.onsubmit = async (event) => {
                event.preventDefault();
                const data = Object.fromEntries(new FormData(fields));
                data.translations = {};
                for (const [code, inputs] of Object.entries(editor.translations))
                    data.translations[code] = Object.fromEntries(Object.entries(inputs).map(([key, field]) => [key, field.value]));
                save.disabled = true;
                message.textContent = __('Saving…');
                try {
                    const result = await fetch('/portal/library/' + m.id, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                        body: JSON.stringify({ ...data, text_version: m.text_version }),
                    });
                    if (!result.ok) {
                        message.textContent = result.status === 409
                            ? __('The text has changed. Reopen the file to see the latest version.')
                            : __('Save failed. Check your fields or reload the latest version.');
                        if (result.status === 409) await load();
                        return;
                    }
                    const saved = await result.json();
                    Object.assign(m, saved);
                    if (selected.has(m.id)) Object.assign(selected.get(m.id), saved);
                    if (window.postMedia?.[m.id]) {
                        Object.assign(window.postMedia[m.id], saved);
                        document.getElementById('media-heading-' + m.id)?.parentElement.dispatchEvent(new Event('librarytext'));
                    }
                    if (body.contains(edit)) detail.close();
                    await load();
                    status(__('Saved'));
                } catch {
                    message.textContent = __('Could not update the file. Please try again.');
                } finally {
                    save.disabled = false;
                }
            };
            info.append(edit);
        }
        const state = consent(m);
        const asking = !!window.mediaPermissions;
        const permit = element('section', '', 'consent stack');
        permit.append(element('h3', __(asking ? 'Permission to publish' : 'On the website')));
        if (state) permit.append(chip(...state));
        if (asking) {
            const record = element('dl', '', 'facts');
            fact(record, __('Record'), m.permission || __('None'));
            fact(record, __('Valid until'), m.expires ? shortDate(m.expires) : '—');
            permit.append(
                record,
                element(
                    'p',
                    __('The school’s written permission for this material. Posts using it are hidden from the website when it ends or is revoked.'),
                    'hint',
                ),
            );
        } else if (!m.revoked_at)
            permit.append(element('p', __('Removing this file from the website immediately hides every published post that uses it.'), 'hint'));
        if (m.canRevoke) {
            const revoke = element('button', __(asking ? 'Revoke permission' : 'Remove from website'), 'soft danger');
            revoke.type = 'button';
            revoke.onclick = async () => {
                if (
                    !confirm(
                        __(asking ? 'Revoke permission for this file?' : 'Remove this file from the website?') +
                            ' ' + __('This cannot be undone. Every published post using it is hidden immediately.'),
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
                    status(__(asking ? 'Permission revoked.' : 'File removed from the website.') + ' ' + __('Posts using it are hidden.'));
                } catch {
                    status(__('Could not update the file. Please try again.'));
                }
            };
            permit.append(revoke);
        }
        if (asking || m.canRevoke || m.revoked_at) info.append(permit);
        const uses = element('section', '', 'stack');
        uses.append(element('h3', __('Used in')));
        if (!m.uses.length) uses.append(element('p', __('Not used in any post yet.'), 'hint'));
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
                item.append(' ', chip(use.state, use.live ? 'ok' : ''));
                list.append(item);
            }
            uses.append(list);
        }
        info.append(uses);
        body.append(view, info);
        if (m.usable) {
            const open = element('a', m.kind === 'file' ? __('Download') : __('Open in a new tab') + ' ↗', 'soft');
            open.href = m.youtube ? 'https://www.youtube.com/watch?v=' + m.youtube : '/media/' + m.id;
            open.target = '_blank';
            open.rel = 'noopener noreferrer';
            actions.append(open);
        }
        if (m.canDelete && !insert) {
            const remove = element('button', __('Delete'), 'soft danger');
            remove.type = 'button';
            remove.onclick = async () => {
                if (!confirm(__('Permanently delete this file from the library?'))) return;
                remove.disabled = true;
                try {
                    const response = await fetch('/portal/library/' + m.id, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                    });
                    if (response.status === 409) {
                        detail.close();
                        await load();
                        status(__('File in use. Remove it from its posts first.'));
                        return;
                    }
                    if (!response.ok) throw Error();
                    detail.close();
                    if (el('collection').children.length === 1 && page > 1) page--;
                    await load();
                    status(__('File deleted.'));
                } catch {
                    status(__('Could not delete the file. Refresh and try again.'));
                    remove.disabled = false;
                }
            };
            actions.append(remove);
        } else if (!insert && m.uses.length) {
            actions.append(element('span', __('Remove this file from all posts before deleting it.'), 'hint'));
        }
        if (insert && m.usable) {
            const pick = element('button', __(selected.has(m.id) ? 'Deselect' : 'Select'), 'btn');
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
        status(__('Loading…'));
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
                    ? __(data.total === 1 ? ':count item' : ':count items', { count: data.total })
                    : el('findMedia').value || el('fileKind').value
                      ? __('No matching media. Try another search.')
                      : __('No media yet. Choose Upload to add photos, videos or documents.'),
            );
            el('filePage').textContent = page + ' / ' + data.last_page;
            el('older').parentElement.hidden = data.last_page <= 1;
            el('older').disabled = page <= 1;
            el('newer').disabled = page >= data.last_page;
        } catch (e) {
            if (e.name !== 'AbortError') status(__('Library unavailable. Check your connection or sign in again.'));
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
            alert(__('Finish the upload and remove selected media before changing school.'));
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
                progress = element('progress'),
                message = element('span', '', 'hint');
            progress.max = 100;
            progress.value = 0;
            message.setAttribute('role', 'status');
            box.append(element('strong', url ? __('YouTube video') : file.name));
            const editor = libraryFields(box, { kind: video ? 'video' : file.type.startsWith('image/') ? 'image' : 'file' }, true);
            editor.description.placeholder = __('What does it show?');
            let captions;
            if (video) {
                captions = element('input');
                captions.type = 'checkbox';
                captions.required = true;
                const label = element('label', '', 'choice');
                label.append(captions, __('I checked the captions, or this video is silent.'));
                box.append(label);
            }
            box.append(progress, message);
            el('queue').append(box);
            return { file, url, ...editor, progress, message, captions };
        });
        el('startUpload').textContent = jobs.length > 1 ? __('Upload :count items', { count: jobs.length }) : __('Upload');
    }
    el('files').onchange = prepare;
    function send(job, schoolId) {
        const body = new FormData(upload);
        body.set('school_id', schoolId);
        body.set(job.url ? 'url' : 'file', job.file);
        if (job.captions?.checked) body.set('captions', 'yes');
        body.set('description', job.description.value);
        if (job.transcript?.value) body.set('transcript', job.transcript.value);
        for (const [code, inputs] of Object.entries(job.translations))
            for (const [key, input] of Object.entries(inputs))
                if (input.value.trim()) body.set(`translations[${code}][${key}]`, input.value);
        return new Promise((resolve) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/portal/library');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.responseType = 'json';
            xhr.timeout = 120000;
            job.message.textContent = __('Uploading…');
            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) job.progress.value = (e.loaded * 100) / e.total;
            };
            xhr.upload.onload = () => (job.message.textContent = __('Scanning and processing…'));
            xhr.onloadend = () => {
                job.done = xhr.status === 201;
                job.id = xhr.response?.id;
                job.message.textContent = job.done
                    ? __('Saved')
                    : xhr.response?.message || __('Upload interrupted. Retry this file.');
                if (job.done) {
                    if (job.captions) job.captions.disabled = true;
                    job.disable();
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
            alert(__('Choose one or more files.'));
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
        button.textContent = __(failed ? 'Retry failed uploads' : 'Upload');
        if (!failed) {
            upload.reset();
            jobs = [];
            el('queue').replaceChildren();
            uploadDialog.close();
        }
        page = 1;
        el('findMedia').value = el('fileKind').value = '';
        if (!insert || panel.open) await load();
        status(failed ? __('Some files were not saved. Check them and retry.') : __(saved === 1 ? ':count item uploaded.' : ':count items uploaded.', { count: saved }));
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

// Language menu (portal bar and sign-in pages): close on an outside click or Escape.
document.addEventListener('click', (e) => document.querySelectorAll('.lang-menu[open]').forEach((d) => d.contains(e.target) || (d.open = false)));
document.addEventListener('keydown', (e) => {
    const open = e.key === 'Escape' && document.querySelector('.lang-menu[open]');
    if (!open) return;
    open.open = false;
    open.querySelector('summary').focus();
});
