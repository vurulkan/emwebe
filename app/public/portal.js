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
            row.querySelector('select').name = `blocks[${index}][type]`;
            row.querySelector('textarea').name = `blocks[${index}][text]`;
            for (const button of row.querySelectorAll('button')) {
                button.disabled =
                    button.dataset.move === 'up'
                        ? index === 0
                        : button.dataset.move === 'down'
                          ? index === blocks.children.length - 1
                          : blocks.children.length === 1;
            }
        });
    }
    order();
    el('addBlock').onclick = () => {
        const block = blocks.firstElementChild.cloneNode(true);
        block.querySelector('textarea').value = '';
        block.querySelector('select').selectedIndex = 0;
        blocks.append(block);
        order();
        block.querySelector('select').focus();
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
            row.remove();
        }
        order();
        focus.querySelector('select').focus();
        changed();
    };
    function load() {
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
                    ? `${page} / ${data.pages} · ${data.total} results`
                    : 'No matches. Try another title.';
                el('next').disabled = page >= data.pages;
                el('prev').disabled = page <= 1;
            } catch (e) {
                if (e.name !== 'AbortError') el('count').textContent = 'Unable to load. Search again.';
            }
        }, 220);
    }
    chosen.onclick = (e) => {
        const chip = e.target.closest('button');
        if (!chip) return;
        const input = el('resultsList').querySelector(
            `input[value="${chip.querySelector('input').value}"]`,
        );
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
        load();
    };
    el('prev').onclick = () => {
        page--;
        load();
    };
    kind.onchange = () => {
        form.querySelectorAll('[data-kind]').forEach(
            (field) =>
                (field.disabled = field.hidden = !field.dataset.kind.split(' ').includes(kind.value)),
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
