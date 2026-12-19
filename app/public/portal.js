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
    for (const block of blocks.children) decorate(block);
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
        el('undo').disabled = !trash.length;
        order();
        focusBlock(row, 'Restored');
        changed();
    };
    order();
    el('addBlock').onclick = () => {
        const block = template.cloneNode(true);
        block.querySelector('textarea').value = '';
        block.querySelector('select').selectedIndex = 0;
        blocks.append(block);
        order();
        focusBlock(block, 'Added');
        changed();
    };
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
            el('undo').disabled = false;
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
function setupLibrary(insert) {
    const el = (id) => document.getElementById(id),
        panel = el('library'),
        school = insert ? form.elements.school_id : el('librarySchool'),
        selected = new Map(),
        upload = el('upload'),
        csrf = upload.elements._token.value;
    let page = 1,
        timer,
        request,
        jobs = [],
        busy = false,
        schoolId = school.value;
    function status(text) {
        el('mediaStatus').textContent = text;
    }
    function update() {
        if (!insert) return;
        const photos = [...selected.values()].every((m) => m.kind === 'image');
        el('insert').disabled = !selected.size;
        el('insert').textContent = 'Insert selected (' + selected.size + ')';
        el('setCover').disabled = !photos || selected.size !== 1;
        el('groupPhotos').disabled = !photos || selected.size < 2 || selected.size > 30;
    }
    function close() {
        panel.hidden = true;
        selected.clear();
        update();
        el('openLibrary').focus();
    }
    if (insert) {
        el('openLibrary').onclick = () => {
            panel.hidden = false;
            load();
            el('findMedia').focus();
            panel.scrollIntoView({ block: 'start' });
        };
        el('closeLibrary').onclick = close;
        for (const [id, mode] of Object.entries({
            insert: 'media',
            groupPhotos: 'gallery',
            setCover: 'cover',
        })) {
            el(id).onclick = () => {
                insert([...selected.values()], mode);
                close();
            };
        }
    }
    function card(m) {
        const tile = element('article', '', 'media-card');
        tile.append(mediaPreview(m), element('p', m.description));
        if (m.usable) {
            const link = element(
                'a',
                m.kind === 'file'
                    ? 'Download · ' + Math.max(1, Math.round(m.bytes / 1024)) + ' KB'
                    : 'Preview ↗',
            );
            link.href = m.youtube ? 'https://www.youtube.com/watch?v=' + m.youtube : '/media/' + m.id;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            tile.append(link);
            if (insert) {
                const check = element('input'),
                    label = element('label', '', 'choice');
                check.type = 'checkbox';
                check.checked = selected.has(m.id);
                check.onchange = () => {
                    if (check.checked) selected.set(m.id, m);
                    else selected.delete(m.id);
                    update();
                };
                label.append(check, 'Select');
                tile.append(label);
            }
        } else tile.append(element('strong', m.revoked_at ? 'Permission revoked' : 'Permission expired'));
        const info = element('details');
        info.append(element('summary', 'Permission'), element('p', m.permission + ' · ' + m.expires));
        if (m.canRevoke) {
            const button = element('button', 'Revoke permission', 'soft');
            button.onclick = async () => {
                if (
                    !confirm(
                        'Permanently revoke permission? Every published post using this item will be hidden immediately.',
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
                    update();
                    load();
                } catch {
                    status('Could not revoke permission. Please try again.');
                }
            };
            info.append(button);
        }
        const uses = element('details');
        uses.append(element('summary', m.uses.length ? 'Used in ('+m.uses.length+')' : 'Not in use'));
        for (const use of m.uses) {
            const line = element(use.url ? 'a' : 'span',use.title+' · '+use.state);
            if (use.url) line.href=use.url;
            const row=element('p');row.append(line);uses.append(row);
        }
        tile.append(uses,info);
        if(m.canDelete && !insert){
            const remove=element('button','Delete media','soft danger');
            remove.onclick=async()=>{
                if(!confirm('Permanently delete this unused item?'))return;
                remove.disabled=true;
                try{
                    const response=await fetch('/portal/library/'+m.id,{method:'DELETE',headers:{'X-CSRF-TOKEN':csrf,Accept:'application/json'}});
                    if(response.status===409){await load();status('File in use. Remove it from its posts first.');return;}
                    if(!response.ok)throw Error();
                    if(el('collection').children.length===1 && page>1)page--;
                    await load();
                }catch{status('Could not delete media. Refresh and try again.');remove.disabled=false}
            };
            tile.append(remove);
        }
        return tile;
    }
    async function load() {
        request?.abort();
        request = new AbortController();
        status('Loading…');
        el('collection').replaceChildren();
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
            el('collection').replaceChildren(...data.data.map(card));
            status(data.total ? data.total + ' items' : 'No matching media yet.');
            el('filePage').textContent = page + ' / ' + data.last_page;
            el('older').disabled = page <= 1;
            el('newer').disabled = page >= data.last_page;
        } catch (e) {
            if (e.name !== 'AbortError')
                status('Library unavailable. Check your connection or sign in again.');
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
        load();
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
        jobs = [...files, ...(el('youtube').value ? [el('youtube').value] : [])].map((file) => {
            const url = typeof file === 'string',
                video = url || /\.mp4$/i.test(file.name);
            const box = element('div', '', 'stack block'),
                description = element('input'),
                transcript = element('textarea'),
                progress = element('progress'),
                message = element('span');
            progress.max = 100;
            progress.value = 0;
            message.setAttribute('role', 'status');
            box.append(element('strong', url ? 'YouTube' : file.name));
            function field(input, title, max) {
                const label = element('label', title);
                input.maxLength = max;
                input.required = true;
                label.append(input);
                box.append(label);
            }
            field(description, 'Description or photo alt text', 500);
            let captions;
            if (video) {
                field(transcript, 'Transcript or description of silent video', 10000);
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
    }
    el('files').onchange = prepare;
    el('youtube').oninput = prepare;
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
    upload.onsubmit = async (e) => {
        e.preventDefault();
        if (busy) return;
        if (!jobs.length) {
            status('Choose files or enter a YouTube link.');
            return;
        }
        busy = true;
        const target = school.value;
        const button = el('startUpload');
        button.disabled = el('files').disabled = el('youtube').disabled = true;
        for (const job of jobs) if (!job.done) await send(job, target);
        const failed = jobs.some((j) => !j.done);
        button.disabled = el('files').disabled = el('youtube').disabled = busy = false;
        button.textContent = failed ? 'Retry failed uploads' : 'Save to library';
        if (!failed) {
            upload.reset();
            jobs = [];
            upload.closest('details').open = false;
            el('queue').replaceChildren();
        }
        page = 1;
        el('findMedia').value = el('fileKind').value = '';
        await load();
        if (failed) status('Check the marked files and retry. Saved files will be skipped.');
    };
    if (!insert) load();
}
