'use strict';
// Local prototype. Sample accounts and content live in this tab only.
const teachers = ['Marta K.', 'Elif D.', 'Anna N.', 'Sofia P.', 'Eva V.', 'Lukas M.', 'Deniz A.'];
const accounts = teachers.map((name, i) => ({ name, school: i === 6 ? 1 : i }));
const revisions = new Map(),
  drafts = new Map(),
  library = [];
let account = null,
  nextId = 30,
  notice = '',
  mediaSchool = 1;
const admin = () => account === 'admin';
const authorOf = (p) => p.author ?? p.school;
const schoolName = (i) => countries()[schools[i][0]] + ' · ' + schools[i][2];
const opt = (v, text, current) =>
  `<option value="${v}" ${String(v) === String(current) ? 'selected' : ''}>${esc(text)}</option>`;
const canSee = (p) => p && (admin() ? p.status !== 'Draft' : authorOf(p) === account);
const pending = 'Pending review',
  changes = 'Changes requested';
const demo = 'Local demo · Use sample files only. Refreshing clears your changes.';
const titleOf = (p) => p.title || 'Untitled post';
const statusOf = (p) => p.status || 'Published';
const actionPath = (id) => `#portal/edit/${id}`;
const previewPath = (id) => `#portal/preview/${id}`;
const postById = (id) => {
  const r = revisions.get(id);
  return admin() && r?.status === 'Draft' ? published.get(id) : r || published.get(id);
};
const draftKey = (id) => `${account}:${id}`;
const pendingCount = () => [...revisions.values()].filter((p) => p.status === pending).length;
Object.assign(paths, {
  posts: 'M5 3h10l5 5v13H5zM14 3v6h6M9 13h7M9 17h5',
  media: 'M3 4h18v16H3zM3 17l5-5 4 4 4-6 5 6M9 8a1 1 0 1 1-2 0 1 1 0 1 1 2 0',
  exit: 'M10 4H4v16h6M10 12h11m-5-5 5 5-5 5',
  out: 'M14 3h7v7M21 3 11 13M9 5H4v15h15v-5',
  eye: 'M2 12Q12-4 22 12 12 28 2 12ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
  hide: 'M3 3l18 18M4 9l-2 3q7 10 14 6M9 6q7-3 13 6l-2 3',
  edit: 'M4 16 16 4q2-2 4 0t0 4L8 20l-5 1zM14 6l4 4',
  review: 'M8 5H4v16h16V5h-4M8 3h8v4H8zM8 14l3 3 5-6',
  upload: 'M12 16V3m-5 5 5-5 5 5M4 15v6h16v-6',
  up: 'm6 15 6-6 6 6',
  back: 'M20 12H4m7-7-7 7 7 7',
  video: 'M3 5h12v14H3zM15 10l6-4v12l-6-4',
  text: 'M4 7V4h16v3M12 4v16m-4 0h8',
  trash: 'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7',
  check: 'm4 13 5 5L20 6',
});
for (const [id, title, school, pic, kind, status, body] of [
  [
    25,
    'Listening to the garden',
    1,
    7,
    'activities',
    pending,
    'Take a quiet walk. Stop by the flowers and listen for three different sounds.',
  ],
  [
    26,
    'Our spring colour walk',
    1,
    4,
    'news',
    changes,
    'We used green cards to look for matching leaves in the school garden.',
  ],
  [
    27,
    'A class garden journal',
    1,
    8,
    'guidebook',
    'Draft',
    'Invite each child to draw or describe one detail from the garden.',
  ],
  [
    28,
    'Colour and rhythm',
    5,
    5,
    'course',
    pending,
    'Try using a different colour for each rhythm. Compare visual and sound cues.',
  ],
  [
    29,
    'Sharing the parachute',
    2,
    6,
    'activities',
    pending,
    'In a circle, take turns guiding a ball across the parachute.',
  ],
]) {
  revisions.set(id, {
    id,
    title,
    school,
    pic,
    kind,
    status,
    body,
    locale: 'en',
    ...(kind === 'activities' ? { topic: school === 1 ? 4 : 2, duration: 15 } : {}),
    ...(status === changes
      ? { reason: 'Please link the garden activity so other schools can try it.' }
      : {}),
  });
}
function loginPage() {
  document.title = 'Partner login · EmWeBe';
  main.innerHTML = `<div class="access">
 <div class="welcome">${logo}<div class="welcome-content"><img class="access-art" src="assets/play.webp" alt="">
 <p>Every child <em>belongs here.${scribble}</em></p></div></div>
 <div class="gateway"><a href="#home" class="back-link">${icon('back')}Back to website</a>
 <form id="signin">
 <h1>Partner portal</h1><p>Sign in to manage your school’s posts and media.</p>
 <fieldset class="roles"><legend class="sr">Demo role</legend>
 <label><input name="role" type="radio" value="teacher" checked><span>${icon('user')}Teacher</span></label>
 <label><input name="role" type="radio" value="admin"><span>${icon('review')}Administrator</span></label></fieldset>
 <label class="field">Demo account<select name="account"></select></label>
 <label class="field" for="demoPass">Password</label>
 <div class="pass"><input id="demoPass" name="password" type="password" value="demo" autocomplete="current-password" required aria-describedby="loginHint"><button type="button" id="reveal" aria-label="Show password">${icon('eye')}</button></div>
 <p id="loginHint">Sample password <strong>demo</strong></p>
 <button type="submit" class="btn">Log in ${icon('arrow')}</button>
 <p class="demo-caption">${demo}</p>
 </form></div></div>`;
  const f = $('#signin').elements;
  function pick() {
    const isAdmin = f.role.value === 'admin';
    f.account.innerHTML = isAdmin
      ? opt('admin', 'Alex R. · Administrator', 'admin')
      : accounts.map(({ name, school }, i) => opt(i, `${name} · ${schoolName(school)}`, 1)).join('');
    $('#signin>p').textContent = isAdmin
      ? 'Sign in to review and publish posts from all schools.'
      : 'Sign in to manage your school’s posts and media.';
  }
  pick();
  $('#signin').onchange = (e) => {
    if (e.target.name === 'role') pick();
  };
  $('#reveal').onclick = (e) => {
    const visible = f.password.type === 'text';
    f.password.type = visible ? 'password' : 'text';
    e.currentTarget.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
    e.currentTarget.innerHTML = icon(visible ? 'eye' : 'hide');
  };
  f.password.oninput = () => f.password.setCustomValidity('');
  $('#signin').onsubmit = (e) => {
    e.preventDefault();
    if (f.password.value !== 'demo') {
      f.password.setCustomValidity('Use demo for this sample account.');
      f.password.reportValidity();
      return;
    }
    account = f.account.value === 'admin' ? 'admin' : Number(f.account.value);
    mediaSchool = admin() ? 1 : accounts[account].school;
    go(admin() ? 'review' : 'posts', true);
  };
}
function go(path, replace = false) {
  const hash = path ? '#portal/' + path : '#portal';
  if (replace || location.hash === hash) {
    history.replaceState(null, '', hash);
    route();
  } else location.hash = hash;
}
function portalRoute() {
  const [, key, ref] = location.hash.slice(1).split('/');
  if (account === null) {
    if (key) history.replaceState(null, '', '#portal');
    loginPage();
    return;
  }
  const section = key || (admin() ? 'review' : 'posts');
  if (!key || (section === 'review' && !admin())) {
    go(admin() ? 'review' : 'posts', true);
    return;
  }
  const user = admin() ? { name: 'Alex R.' } : accounts[account];
  const navItem = (page, ic, name, count = '') =>
    `<a href="#portal/${page}" ${section === page ? 'aria-current="page"' : ''}>${icon(ic)}${name}${count !== '' ? `<b>${count}</b>` : ''}</a>`;
  main.innerHTML = `<div class="workspace">
 <aside class="rail"><div class="rail-brand">${logo}</div>
 <div class="rail-menu" role="navigation" aria-label="Portal navigation">
 ${admin() ? navItem('review', 'review', 'Review queue', pendingCount()) : ''}
 ${navItem('posts', 'posts', admin() ? 'All posts' : 'My posts')}
 ${navItem('media', 'media', 'Media library')}
 <a class="siteLink" href="#home">${icon('out')}View website</a>
 </div>
 <div class="rail-foot"><img src="assets/play.webp" alt=""><p>${demo}</p></div>
 </aside>
 <div class="desk">
 <div class="deskbar">
 <a class="miniBrand" href="#home">EmWeBe</a><strong>${admin() ? 'Admin panel' : 'Partner portal'}</strong>
 <div class="identity"><span class="initial">${user.name[0]}</span><div>${user.name}<small>${admin() ? 'Administrator' : schoolName(user.school)}</small></div></div>
 <button id="logout" aria-label="Log out">${icon('exit')}<span>Log out</span></button></div>
 <div class="workarea">
 ${notice ? `<p class="notice" role="status">${icon('check')}${esc(notice)}</p>` : ''}<div id="screen"></div>
 </div></div></div>`;
  notice = '';
  $('#logout').onclick = () => {
    account = null;
    go('', true);
  };
  if (section === 'posts' || section === 'review') dashboard(section);
  else if (section === 'media') libraryScreen();
  else if (section === 'new' && !admin())
    editor(drafts.get(draftKey('new')) || { school: user.school, author: account, kind: 'activities' });
  else {
    const id = ref === 'new' ? 'new' : Number(ref),
      post = drafts.get(draftKey(id)) || postById(id);
    if (
      !canSee(post) ||
      !['edit', 'preview'].includes(section) ||
      (section === 'preview' &&
        (!post.title.trim() || post.blocks?.some((b) => b.type === 'youtube' && !b.id)))
    ) {
      $('#screen').innerHTML =
        '<h1>Post unavailable</h1><a class="back-link" href="#portal/posts">Back to posts</a>';
    } else if (section === 'edit') editor(post);
    else preview(post);
  }
  document.title = `${$('#screen h1').textContent} · EmWeBe`;
}
const postThumb = (p) => {
  const image = p.files?.find((x) => x.type === 'image');
  return image?.pic
    ? photo(image.pic)
    : image
      ? `<img class="photo" alt="" src="${image.url}">`
      : p.pic
        ? photo(p.pic)
        : `<div class="cover-fallback">${icon('posts')}</div>`;
};
const badge = (p) => `<span class="state state-${statusOf(p).split(' ')[0]}">${statusOf(p)}</span>`;
const heading = (title, lead, action = '') =>
  `<div class="deskheading"><div><h1>${title}</h1>${lead ? `<p>${lead}</p>` : ''}</div>${action}</div>`;
const searchBox = (text) =>
  `<label class="query">${icon('search')}<input type="search" id="query" placeholder="${text}" aria-label="${text}"></label>`;
function dashboard(section) {
  const queue = section === 'review';
  const submitted = [...revisions.values()];
  if (admin())
    for (let i = submitted.length - 1; i >= 0; i--) {
      if (submitted[i].status === 'Draft') submitted.splice(i, 1);
    }
  if (!queue) submitted.reverse();
  const all = [
    ...submitted,
    ...[...published.values()]
      .reverse()
      .filter((p) => !revisions.has(p.id) || (admin() && revisions.get(p.id).status === 'Draft')),
  ].filter((p) => canSee(p) && (!admin() || p.status !== 'Draft') && (!queue || p.status === pending));
  let status = 'All';
  const states = queue
    ? []
    : admin()
      ? ['All', pending, changes, 'Published']
      : ['All', 'Draft', pending, changes, 'Published'];
  const title = queue ? 'Review queue' : admin() ? 'All posts' : 'My posts';
  $('#screen').innerHTML =
    heading(
      title,
      queue
        ? 'Check submissions from partner schools before publishing.'
        : admin()
          ? 'Published posts and revisions from all six schools.'
          : esc(schools[accounts[account].school][1]),
      admin() ? '' : `<a class="btn" id="add" href="#portal/new">${icon('plus')}New post</a>`,
    ) +
    `
 <div class="post-list">
 ${states.length ? `<div class="status-tabs" role="group" aria-label="Post status">${states.map((s) => `<button data-status="${s}">${s === 'Draft' ? 'Drafts' : s} <span>${all.filter((p) => s === 'All' || statusOf(p) === s).length}</span></button>`).join('')}</div>` : ''}
 <div class="listbar">${searchBox('Search posts')}<select id="kindFilter" aria-label="Content type">${opt('', 'All types')}${Object.entries(
   types,
 )
   .map(([k, n]) => opt(k, n))
   .join('')}</select>
 ${
   admin()
     ? `<select id="schoolFilter" aria-label="Country">${opt('', 'All countries')}${Object.entries(
         countries(),
       )
         .map(([k, n]) => opt(k, n))
         .join('')}</select>`
     : ''
 }</div>
 <div id="rows"></div><p id="total" role="status"></p></div>`;
  const drawTable = () => {
    const term = $('#query').value.toLowerCase().trim(),
      kind = $('#kindFilter').value,
      cc = $('#schoolFilter')?.value;
    const results = all.filter(
      (p) =>
        (status === 'All' || statusOf(p) === status) &&
        (!kind || p.kind === kind) &&
        (!cc || countryOf(p) === cc) &&
        [titleOf(p), teachers[authorOf(p)], schools[p.school][2]].join(' ').toLowerCase().includes(term),
    );
    document
      .querySelectorAll('[data-status]')
      .forEach((b) => b.setAttribute('aria-pressed', b.dataset.status === status));
    $('#rows').innerHTML = results.length
      ? `<table><thead><tr><th>Post</th>${admin() ? '<th>Author</th>' : ''}<th>Type</th><th>Status</th><th><span class="sr">Action</span></th></tr></thead><tbody>${results
          .map((p) => {
            const review = admin() && p.status === pending;
            const url = review ? previewPath(p.id) : actionPath(p.id);
            return `<tr><td><a class="post-name" href="${url}">${postThumb(p)}<span>${esc(titleOf(p))}</span></a></td>
 ${admin() ? `<td>${flag(countryOf(p))} ${teachers[authorOf(p)]}</td>` : ''}<td>${types[p.kind]}</td><td>${badge(p)}</td>
 <td><a data-edit="${p.id}" class="row-link" href="${url}" aria-label="${review ? 'Review' : 'Edit'} ${esc(titleOf(p))}">${icon(review ? 'review' : 'edit')}${review ? 'Review' : 'Edit'}</a></td></tr>`;
          })
          .join('')}</tbody></table>`
      : `<div class="blank">${icon(queue ? 'review' : 'posts')}<h2>${!all.length && queue ? 'All caught up' : 'No posts found'}</h2><p>${!all.length ? (queue ? 'New submissions will appear here.' : 'Start with a new post.') : 'Try another search or filter.'}</p></div>`;
    $('#total').textContent = `${results.length} ${results.length === 1 ? 'post' : 'posts'} shown`;
  };
  $('#query').oninput = drawTable;
  $('#kindFilter').onchange = drawTable;
  if (admin()) $('#schoolFilter').onchange = drawTable;
  document.querySelectorAll('[data-status]').forEach(
    (b) =>
      (b.onclick = () => {
        status = b.dataset.status;
        drawTable();
      }),
  );
  drawTable();
}

function mediaView(m, preload = 'metadata') {
  if (m.pic) return photo(m.pic);
  const name = esc(m.name);
  if (m.type === 'image')
    return `<img class="attachment" loading="lazy" decoding="async" alt="${name}" src="${m.url}">`;
  if (m.type === 'video')
    return `<video class="attachment" aria-label="${name}" src="${m.url}" controls preload="${preload}"></video>`;
  return `<a class="external" download="${name}" href="${m.url}">${icon('book')} ${name}</a>`;
}
function addFiles(input, school) {
  const items = [];
  for (const file of input.files) {
    const ext = file.name.split('.').pop().toLowerCase();
    const type = /^(png|jpe?g|webp|gif)$/.test(ext)
      ? 'image'
      : /^(mp4|webm|mov)$/.test(ext)
        ? 'video'
        : /^(pdf|docx?|pptx?)$/.test(ext)
          ? 'file'
          : null;
    if (!type) {
      input.setCustomValidity('Choose images, MP4, MOV, WebM, PDF, Word or PowerPoint files.');
      input.reportValidity();
      return [];
    }
    items.push({ type, name: file.name, school, file });
  }
  items.forEach((m) => {
    m.url = URL.createObjectURL(m.file);
    m.index = library.length;
    library.push(m);
  });
  input.value = '';
  return items;
}
function youtubeId(text) {
  if (!text) return '';
  try {
    const url = new URL(text);
    if (url.protocol !== 'https:') return null;
    const host = url.hostname.replace(/^(www|m)\./, '');
    const id =
      host === 'youtu.be'
        ? url.pathname.slice(1)
        : host === 'youtube.com'
          ? url.pathname === '/watch'
            ? url.searchParams.get('v')
            : url.pathname.match(/^\/(?:embed|shorts)\/([^/]+)$/)?.[1]
          : null;
    return /^[\w-]{11}$/.test(id || '') ? id : null;
  } catch {
    return null;
  }
}

const upload = `<label class="upload">${icon('upload')}Add files<input type="file" name="upload" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mov,.pdf,.doc,.docx,.ppt,.pptx"></label>`;
const accepts = 'Photos, MP4, WebM, MOV, PDF, Word and PowerPoint';
for (const p of [...published.values(), ...revisions.values()]) {
  if (p.pic && !library.some((m) => m.pic === p.pic && m.school === p.school)) {
    library.push({
      index: library.length,
      school: p.school,
      pic: p.pic,
      type: 'image',
      name: photos[p.pic],
    });
  }
}
function mediaGrid(files, insert = false) {
  if (!files.length) return '<p>No files to display.</p>';
  return files
    .map((m) => {
      const action = insert
        ? `<button type="button" class="insert" data-asset="${m.index}">${icon('plus')}Insert</button>`
        : `<small>${m.pic ? 'Sample photo' : m.type + ' · ' + Math.max(1, Math.round(m.file.size / 1024)) + ' KB'}</small>`;
      return `<div class="media-item"><div class="frame">${m.type === 'file' ? icon('posts') : mediaView(m)}</div>
 <div class="file-name">${esc(m.name)}</div>${action}</div>`;
    })
    .join('');
}
function bindUpload(school, onAdded) {
  const input = $('[name=upload]');
  input.onchange = () => {
    input.setCustomValidity('');
    const files = addFiles(input, school);
    if (files.length) onAdded(files);
    else {
      input.value = '';
      input.setCustomValidity('');
    }
  };
}
function libraryScreen() {
  $('#screen').innerHTML =
    heading('Media library', accepts, upload) +
    `
 <div class="post-list"><div class="listbar">${searchBox('Search files')}
 <select id="filetype" aria-label="File type">${opt('', 'All files')}${opt('image', 'Photos')}${opt('video', 'Videos')}${opt('file', 'Documents')}</select>
 ${admin() ? `<select id="mediaSchool" aria-label="School">${schools.map((_, i) => opt(i, schoolName(i), mediaSchool)).join('')}</select>` : ''}</div>
 <div id="assets" class="asset-grid"></div><p id="total" role="status"></p></div>`;
  const drawGrid = () => {
    const q = $('#query').value.trim().toLowerCase(),
      type = $('#filetype').value;
    const files = library
      .filter(
        (m) =>
          m.school === mediaSchool && (!type || type === m.type) && m.name.toLowerCase().includes(q),
      )
      .reverse();
    $('#assets').innerHTML = mediaGrid(files);
    $('#total').textContent = `${files.length} ${files.length === 1 ? 'file' : 'files'}`;
  };
  function connect() {
    bindUpload(mediaSchool, () => {
      $('#query').value = $('#filetype').value = '';
      drawGrid();
    });
    drawGrid();
  }
  if (admin())
    $('#mediaSchool').onchange = (e) => {
      mediaSchool = Number(e.target.value);
      connect();
    };
  $('#query').oninput = drawGrid;
  $('#filetype').onchange = drawGrid;
  connect();
}
const backToPosts = () =>
  `<a class="back-link" href="#portal/posts">${icon('back')}${admin() ? 'All posts' : 'My posts'}</a>`;
const tool = (name, label, attr) =>
  `<button type="button" ${attr} title="${label}" aria-label="${label}">${icon(name)}</button>`;

function blockEditor(p, blocks, remember) {
  function paint(focus) {
    $('#blocks').innerHTML = blocks
      .map(
        (b, i) => `<div class="piece">
 <div class="piece-bar"><strong>${i + 1} · ${b.type === 'text' ? 'Paragraph' : b.type === 'youtube' ? 'YouTube video' : esc(b.file.name)}</strong>
 ${tool('up', 'Move up', `data-up="${i}" ${i === 0 ? 'disabled' : ''}`)}
 ${tool('down', 'Move down', `data-down="${i}" ${i === blocks.length - 1 ? 'disabled' : ''}`)}
 ${tool('trash', 'Remove block', `data-remove="${i}"`)}</div>
 ${b.type === 'text' ? `<textarea rows="5" aria-label="Paragraph ${i + 1}" data-index="${i}" placeholder="Write your story…">${esc(b.text)}</textarea>` : b.type === 'youtube' ? `<input data-index="${i}" type="url" aria-label="YouTube video link" required value="${esc(b.url ?? (b.id ? 'https://youtu.be/' + b.id : ''))}" placeholder="https://youtu.be/…">` : mediaView(b.file)}
 </div>`,
      )
      .join('');
    if (focus !== undefined) {
      const target = $('#blocks').children[focus];
      (
        target?.querySelector('[data-index]') ||
        target?.querySelector('[data-remove]') ||
        $('#paragraph')
      ).focus();
      target?.scrollIntoView({ block: 'nearest' });
    }
  }
  paint();
  $('#blocks').onclick = (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const i = Number(b.dataset.up ?? b.dataset.down ?? b.dataset.remove);
    const to = i + (b.hasAttribute('data-up') ? -1 : 1);
    if (b.hasAttribute('data-remove')) {
      const removed = blocks.splice(i, 1)[0];
      paint(Math.min(i, blocks.length - 1));
      remember();
      $('#saveHint').innerHTML =
        'Block removed. <button class="textbtn" type="button" id="undo">Undo</button>';
      $('#undo').onclick = () => {
        blocks.splice(i, 0, removed);
        paint(i);
        remember();
      };
    } else {
      [blocks[i], blocks[to]] = [blocks[to], blocks[i]];
      paint(to);
      remember();
    }
  };
  function append(...items) {
    blocks.push(...items);
    paint(blocks.length - 1);
    remember();
  }
  $('#paragraph').onclick = () => append({ type: 'text', text: '' });
  $('#youtube').onclick = () => append({ type: 'youtube', url: '', id: '' });
  function togglePicker(open) {
    $('#picker').hidden = !open;
    $('#mediaToggle').setAttribute('aria-expanded', open);
  }
  $('#mediaToggle').onclick = () => {
    togglePicker($('#picker').hidden);
    $('#assets').innerHTML = mediaGrid(library.filter((m) => m.school === p.school).reverse(), true);
    if (!$('#picker').hidden) $('#picker').scrollIntoView({ block: 'nearest' });
  };
  function addMedia(files) {
    togglePicker(false);
    append(...files.map((file) => ({ type: 'media', file })));
  }
  $('#assets').onclick = (e) => {
    const b = e.target.closest('[data-asset]');
    if (b) addMedia([library[Number(b.dataset.asset)]]);
  };
  bindUpload(p.school, addMedia);
}

function activityPicker(initial, remember) {
  const search = $('#activitySearch');
  const chosen = new Set((initial || []).filter((id) => published.get(id)?.kind === 'activities'));
  const size = 5;
  let offset = 0;
  const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');
  const choices = [...published.values()]
    .filter((item) => item.kind === 'activities')
    .map((item) => {
      const info = `${countries()[countryOf(item)]} · ${topics[item.topic] || schools[item.school][2]}`;
      return { item, info, text: normalize(`${item.title} ${info} ${schools[item.school][2]}`) };
    });
  function selections() {
    $('#chosenActivities').innerHTML = Array.from(chosen, (id) => {
      const title = esc(published.get(id).title);
      return `<button type="button" data-remove-activity="${id}" aria-label="Remove ${title}"><span>${title}</span>${icon('close')}</button>`;
    }).join('');
    $('#chosenCount').textContent = `${chosen.size} selected`;
  }
  function results() {
    const terms = normalize(search.value).trim().split(/\s+/);
    const matches = choices.filter((c) => terms.every((term) => c.text.includes(term)));
    const rows = matches.slice(offset, offset + size);
    $('#activityMatches').innerHTML = rows
      .map(
        ({ item, info }) => `<label>
      <input type="checkbox" name="related" value="${item.id}" ${chosen.has(item.id) ? 'checked' : ''}>
      <span>${esc(item.title)}<small>${esc(info)}</small></span></label>`,
      )
      .join('');
    $('#activityRange').textContent = rows.length
      ? `${offset + 1}–${offset + rows.length} of ${matches.length}`
      : 'No matches. Try a different title or country.';
    $('#nextActivities').disabled = offset + size >= matches.length;
    $('#prevActivities').disabled = offset === 0;
    $('#activityPages').hidden = matches.length <= size;
  }
  function turn(delta) {
    offset += size * delta;
    results();
    $('#activityMatches input').focus();
  }
  $('#prevActivities').onclick = () => turn(-1);
  $('#nextActivities').onclick = () => turn(1);
  search.oninput = () => {
    offset = 0;
    results();
  };
  search.onkeydown = (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      $('#activityMatches input')?.focus();
    }
  };
  $('#activityMatches').onchange = (e) => {
    const id = Number(e.target.value);
    if (e.target.checked) chosen.add(id);
    else chosen.delete(id);
    selections();
    remember();
  };
  $('#chosenActivities').onclick = (e) => {
    const button = e.target.closest('button');
    if (!button) return;
    const id = Number(button.dataset.removeActivity);
    const next = button.nextElementSibling || button.previousElementSibling;
    chosen.delete(id);
    const box = $(`#activityMatches input[value="${id}"]`);
    if (box) box.checked = false;
    (next || search).focus();
    button.remove();
    $('#chosenCount').textContent = `${chosen.size} selected`;
    remember();
  };
  selections();
  results();
  return chosen;
}

function editor(p) {
  const key = draftKey(p.id || 'new');
  const blocks = p.blocks?.map((b) => ({ ...b })) || [
    { type: 'text', text: p.body || '' },
    ...(p.files || []).map((file) => ({ type: 'media', file })),
    ...(p.youtube ? [{ type: 'youtube', id: p.youtube }] : []),
  ];
  $('#screen').innerHTML = `${backToPosts()}
 ${heading(p.id ? 'Edit post' : 'New post', schoolName(p.school))}
 ${p.reason ? `<p class="feedback-note"><strong>Changes requested</strong><br>${esc(p.reason)}</p>` : ''}
 <form id="composer"><div class="edit-main surface">
 <label class="field">Post title<input name="heading" placeholder="Give your post a title" value="${esc(p.title)}" maxlength="120" required pattern=".*\\S.*"></label>
 <h2>Content</h2><p class="hint">Add text and media in reading order. Use the arrows to move a block.</p>
 <div id="blocks"></div>
 <div class="block-tools">
 <button type="button" id="paragraph">${icon('text')}Text</button>
 <button type="button" id="mediaToggle" aria-expanded="false" aria-controls="picker">${icon('media')}Media</button>
 <button type="button" id="youtube">${icon('video')}YouTube</button>
 </div>
 <div id="picker" hidden><div class="pickerbar"><h3>Media library</h3>${upload}</div><p class="hint">${accepts}</p><div class="asset-grid" id="assets"></div></div>
 <p id="validation" role="alert"></p>
 </div>
 <div class="settings surface">
 <h2>Post settings</h2>
 <label class="field">Content type<select name="kind" ${p.id ? 'disabled' : ''}>${Object.entries(types)
   .map(([k, t]) => opt(k, t, p.kind))
   .join('')}</select></label>
 <div id="activityFields">
 <label class="field">Category<select name="topic">${topics
   .slice(1)
   .map((v, i) => opt(i + 1, v, p.topic))
   .join('')}</select></label>
 <label class="field">Duration in minutes<input name="duration" value="${esc(p.duration || '')}" type="number" min="1" max="1440"></label>
 <label class="field">Materials<textarea name="materials" rows="2">${esc(p.materials)}</textarea></label>
 <label class="field">Ways to adapt<textarea name="adapt" rows="3">${esc(p.adapt)}</textarea></label></div>
 <div id="board"><label class="field">Collection<select name="collection">${opt(1, 'Board 1 · Classroom ideas', p.collection)}${opt(2, 'Board 2 · Wellbeing outdoors', p.collection)}</select></label>
 <label class="field">Padlet link<input name="padlet" type="url" placeholder="https://padlet.com/…" value="${esc(p.padlet)}"></label></div>
 <fieldset id="relations"><legend>Related activities</legend>
 <div id="chosenCount" role="status"></div>
 <div id="chosenActivities"></div>
 <label class="activity-search">${icon('search')}<input type="search" id="activitySearch" autocomplete="off" aria-label="Search by activity title, country or category" placeholder="Title, country or category"></label>
 <div id="activityMatches"></div>
 <div class="activity-footer"><span id="activityRange" role="status"></span>
 <div id="activityPages"><button type="button" id="prevActivities" aria-label="Previous activities">${icon('back')}</button><button type="button" id="nextActivities" aria-label="Next activities">${icon('arrow')}</button></div></div>
 </fieldset>
 </div>
 <div class="edit-actions surface"><span id="saveHint" role="status">Changes stay in this tab.</span>
 ${admin() ? '' : '<button type="button" class="secondary" id="saveDraft">Save draft</button>'}
 <button class="btn" type="submit" id="previewPost">${icon('eye')}Preview</button></div></form>`;
  const form = $('#composer'),
    f = form.elements;
  let selectedActivities;
  function updateType() {
    if (f.kind.value === 'news') selectedActivities ??= activityPicker(p.related, remember);
    for (const [id, kind] of Object.entries({
      activityFields: 'activities',
      board: 'padlet',
      relations: 'news',
    })) {
      const group = $('#' + id);
      group.hidden = f.kind.value !== kind;
      group.querySelectorAll('input,select,textarea').forEach((x) => (x.disabled = group.hidden));
    }
  }
  function record() {
    const data = new FormData(form);
    return {
      ...p,
      kind: f.kind.value,
      locale: 'en',
      title: f.heading.value.trim(),
      body: blocks
        .filter((b) => b.type === 'text')
        .map((b) => b.text)
        .join('\n\n'),
      blocks: blocks.map((b) => ({ ...b })),
      files: blocks.filter((b) => b.type === 'media').map((b) => b.file),
      youtube: '',
      related: f.kind.value === 'news' ? [...selectedActivities] : [],
      padlet: data.get('padlet'),
      collection: Number(data.get('collection')),
      adapt: data.get('adapt'),
      materials: data.get('materials'),
      topic: Number(data.get('topic')),
      duration: Number(data.get('duration')),
    };
  }
  function remember() {
    drafts.set(key, record());
    $('#saveHint').textContent = 'Saved in this tab';
    $('#validation').textContent = '';
  }
  f.kind.onchange = () => {
    updateType();
    remember();
  };
  updateType();
  form.oninput = (e) => {
    // The type change and the activity picker save after updating their own state.
    if (e.target === f.kind || e.target.closest('#relations')) return;
    const idx = e.target.dataset.index;
    if (idx !== undefined) {
      const b = blocks[idx];
      if (b.type === 'text') b.text = e.target.value;
      else {
        b.url = e.target.value;
        b.id = youtubeId(b.url);
      }
    }
    if (e.target.setCustomValidity) e.target.setCustomValidity('');
    remember();
  };
  blockEditor(p, blocks, remember);
  if ($('#saveDraft'))
    $('#saveDraft').onclick = () => {
      const saved = record();
      saved.id ??= nextId++;
      saved.status = 'Draft';
      revisions.set(saved.id, saved);
      drafts.delete(key);
      notice = 'Draft saved in this tab.';
      go('posts', true);
    };
  form.onsubmit = (e) => {
    e.preventDefault();
    const item = record();
    function error(field, msg) {
      field.setCustomValidity(msg);
      field.reportValidity();
    }
    const invalid = blocks.findIndex((b) => b.type === 'youtube' && !b.id);
    if (invalid !== -1) return error($(`[data-index="${invalid}"]`), 'Enter a YouTube video link.');
    if (!item.body.trim() && !blocks.some((b) => b.type !== 'text')) {
      $('#validation').textContent = 'Add text, a file or a video before previewing.';
      $('#paragraph').focus();
      return;
    }
    if (item.padlet && !/^https:\/\/(?:[\w-]+\.)*padlet\.com\/.+/i.test(item.padlet))
      return error(f.padlet, 'Enter an HTTPS link to a Padlet board.');
    drafts.set(key, item);
    go('preview/' + (p.id || 'new'));
  };
}
function preview(p) {
  $('#screen').innerHTML = `${backToPosts()}
 ${heading(esc(titleOf(p)), `${admin() ? 'Review' : 'Preview'} · ${types[p.kind]} · ${teachers[authorOf(p)]}`, `<a class="secondary" id="edit" href="${p.id ? actionPath(p.id) : '#portal/new'}">${icon('edit')}Edit post</a>`)}
 <div class="review-layout">
 <div class="surface review-text">${detailsFor(p, true)}</div>
 <div class="surface review-side">${factSheet(p)}
 ${
   admin()
     ? `<label class="field">Feedback for the author<textarea id="feedback" rows="4" placeholder="Explain what needs to change…">${esc(p.reason)}</textarea></label>
 <button class="secondary" id="returnPost">Request changes</button>`
     : '<p>Only administrators can publish. You can check the status under My posts.</p>'
 }
 <button class="btn" id="send">${icon('check')}${admin() ? 'Publish' : 'Send for review'}</button>
 </div></div>`;
  function submit(reason) {
    const post = { ...p, id: p.id ?? nextId++ };
    drafts.delete(draftKey(p.id || 'new'));
    drafts.delete(`admin:${post.id}`);
    if (!admin()) {
      revisions.delete(post.id);
      revisions.set(post.id, { ...post, status: pending, reason: '' });
      notice = 'Sent for review. Log out and choose Administrator to review your post.';
    } else if (reason) {
      revisions.set(post.id, { ...post, status: changes, reason });
      notice = 'Returned to the author for changes.';
    } else {
      delete post.status;
      delete post.reason;
      published.set(post.id, post);
      revisions.delete(post.id);
      notice = 'Published. You can now view this post on the website.';
    }
    go(admin() ? 'review' : 'posts', true);
  }
  $('#send').onclick = () => submit();
  if (admin()) {
    const feedback = $('#feedback');
    feedback.oninput = () => feedback.setCustomValidity('');
    $('#returnPost').onclick = () => {
      const reason = feedback.value.trim();
      if (reason) submit(reason);
      else {
        feedback.setCustomValidity('Explain what the author should change.');
        feedback.reportValidity();
      }
    };
  }
}
