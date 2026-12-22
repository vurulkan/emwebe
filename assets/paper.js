'use strict';
Object.assign(paths, {
  shuffle: 'M3 6h3c5 0 7 12 12 12h3m-3-3 3 3-3 3M3 18h3c1.5 0 2.7-1 4-3m4-6q2-3 4-3h3m-3-3 3 3-3 3',
  calm: 'M12 20C4 19 2 15 2 9q10 1 10 11Zm0 0Q22 18 22 9q-9 1-10 11M7 10q1-4 5-7 4 3 5 7',
});
const site = window.publicSite;
if (site) {
  // Re-check publication and permissions when the browser restores an in-memory page.
  window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
  });
}
const logo = `<a class="logo" href="#home" aria-label="${L('Erasmus+ EmWeBe home')}">
 <img src="${site ? '/' : ''}erasmus-logo.png" alt="Erasmus+" width="283" height="235">
 <span class="children"><img src="${site ? '/' : ''}emwebe_logo.png" alt="" width="1386" height="1135"></span>
 <img class="project-logo" src="${site ? '/' : ''}assets/emwebe_logo_.png" alt="EmWeBe" width="1254" height="1254"></a>`;
const navPages = {
  home: L('Home'),
  project: L('Our project'),
  activities: L('Activities'),
  partners: L('Partners'),
  news: L('News'),
};
const resourceKeys = ['guidebook', 'course', 'padlet'];
const main = $('main');
let page,
  topic = 0,
  lastSelection = [];
$('header').innerHTML = `<a class="skip" href="#main">${L('Skip to content')}</a>
 <div class="bar wrap">${logo}
 <nav id="nav" aria-label="${L('Main navigation')}">
 ${Object.entries(navPages)
   .map(([id, name]) => `<a href="#${id}">${name}</a>`)
   .join('')}
 <div class="drop"><button id="resourceToggle" aria-expanded="false" aria-controls="links">${L('Resources')} ${icon('down')}</button>
 <div id="links" hidden>${resourceKeys.map((k) => `<a href="#${k}">${types[k]}</a>`).join('')}</div></div></nav>
 <div class="actions">${
   site?.user
     ? `<a href="/portal" class="btn login signed"><b class="who" aria-hidden="true"></b><span>${L('Go to portal')}</span></a>`
     : `<a href="${site?.portal || '#portal'}" class="btn login">${icon('user')}<span>${L('Partner portal')}</span></a>`
 }
 <button id="menu" aria-label="${L('Menu')}" aria-controls="nav" aria-expanded="false">${icon('menu')}</button></div></div>`;
if (site?.user) {
  const signed = $('.login.signed');
  signed.querySelector('.who').textContent = site.user.trim().charAt(0).toUpperCase();
  signed.title = L('Signed in as :name', { name: site.user });
  signed.setAttribute('aria-label', L('Go to portal, signed in as :name', { name: site.user }));
}
$('footer').innerHTML =
  `<div class="wrap">${logo}<span>${L('Empowering Schools to Promote SEN Students Wellbeing')}</span><a href="#home">${L('Home')} ${icon('arrow')}</a></div>`;
if (site?.detail) {
  document
    .querySelectorAll('header a[href^="#"]:not(.skip), footer a')
    .forEach((a) => (a.href = site.home + a.hash));
}
// The language menu sits beside the portal button; the mobile menu lists the same languages.
const languageMenu = $('#languageMenu')?.content;
if (languageMenu) {
  const list = languageMenu.querySelector('ul').cloneNode(true);
  list.className = 'nav-languages';
  list.setAttribute('aria-label', L('Language'));
  $('.actions').prepend(languageMenu.cloneNode(true));
  $('#nav').append(list);
}
// Remember the visitor's choice; the home page keeps its section (#news) in the new language.
document.querySelectorAll('[data-language]').forEach((link) => link.addEventListener('click', () => {
  document.cookie = `${site.cookie}=${link.dataset.language}; path=/; max-age=31536000; samesite=lax`;
  if (!site.detail) link.hash = location.hash;
}));
const menu = $('#menu'),
  drop = $('.drop'),
  trigger = $('#resourceToggle');
function dropdown(open) {
  $('#links').hidden = !open;
  trigger.setAttribute('aria-expanded', open);
}
function navigation(open) {
  $('#nav').classList.toggle('open', open);
  menu.setAttribute('aria-expanded', open);
  menu.innerHTML = icon(open ? 'close' : 'menu');
  if (!open) {
    dropdown(false);
    fitHeader();
  }
}
$('.skip').onclick = (event) => {
  event.preventDefault();
  navigation(false);
  main.focus();
};
menu.onclick = () => {
  navigation(!$('#nav').classList.contains('open'));
  if ($('#nav').classList.contains('open')) $('#nav a').focus();
};
trigger.onclick = (e) =>
  dropdown(
    $('#links').hidden ||
      Boolean(
        e.detail &&
        !$('#nav').classList.contains('open') &&
        drop.matches(':hover') &&
        matchMedia('(hover:hover)').matches,
      ),
  );
drop.onpointerenter = (e) => {
  if (e.pointerType === 'mouse' && !$('#nav').classList.contains('open')) dropdown(true);
};
drop.onpointerleave = (e) => {
  if (e.pointerType === 'mouse' && !$('#nav').classList.contains('open')) dropdown(false);
};
drop.onfocusout = (e) => {
  if (!drop.contains(e.relatedTarget)) dropdown(false);
};
document.addEventListener('click', (e) => {
  if (!drop.contains(e.target)) dropdown(false);
  document.querySelectorAll('.lang-menu[open]').forEach((d) => d.contains(e.target) || (d.open = false));
  if (e.target.closest('a') || !e.target.closest('header')) navigation(false);
  const card = e.target.closest('[data-card]');
  if (card && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey && !e.defaultPrevented) {
    e.preventDefault();
    followCard(card);
  }
});
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return;
  const language = document.querySelector('.lang-menu[open]');
  if (language) {
    language.open = false;
    language.querySelector('summary').focus();
  } else if (!$('#links').hidden) {
    dropdown(false);
    trigger.focus();
  } else if ($('#nav').classList.contains('open')) {
    navigation(false);
    menu.focus();
  }
});
function card(p) {
  const country = countryOf(p),
    image = p.files?.find((m) => m.type === 'image');
  const cover = p.coverId
    ? `<img class="photo" loading="lazy" src="/published-media/${Number(p.coverId)}/thumb" alt="">`
    : p.illustration
    ? `<div class="photo pic${p.illustration}" aria-hidden="true"></div>`
    : image?.pic
      ? photo(image.pic)
      : image
        ? `<img class="photo" loading="lazy" decoding="async" src="${image.url}" alt="">`
        : p.pic
          ? photo(p.pic)
          : `<div class="photo fallback">${icon('book')}</div>`;
  return `<article>${cover}<div class="caption"><div class="meta">${flag(country)}${esc(countries()[country])}<span>${p.topic ? L(topics[p.topic]) : esc(schools[p.school][2])}${p.duration ? ' · ' + L(':n min', { n: p.duration }) : ''}</span></div>
 <h3${p.english ? ' lang="en"' : ''}><a href="${detailLink(p)}" data-card="${p.id}">${esc(p.title)}${icon('arrow')}</a></h3></div></article>`;
}

const detailLink = (p) => p.href || `#${p.kind}/${p.id}`;
const sectionName = (kind) => navPages[kind] || types[kind];
history.scrollRestoration = 'manual';

function followCard(link) {
  const current = location.hash || '#home';
  const state = {
    ...history.state,
    topic,
    country: $('#country')?.value,
    search: $('#search')?.value,
    age: $('#age')?.value,
    duration: $('#duration')?.value,
    selection: lastSelection,
    scroll: window.scrollY,
    focus: link.dataset.card,
  };
  history.replaceState(state, '');
  if (!link.hash) {
    try {
      sessionStorage.setItem('catalogueReturn', JSON.stringify({
        detail: link.href, archive: location.href, page,
      }));
    } catch { /* Browser history still works without session storage. */ }
    location.assign(link.href);
    return;
  }
  history.pushState({ origin: current }, '', link.hash);
  route();
}
function detailsFor(p, previewMode = false) {
  const related = (p.related || [])
    .map((id) => published.get(id))
    .filter((x) => x?.kind === 'activities');
  const media = detailMedia(p);
  const section = (title, html) => `<section><h2>${title}</h2>${html}</section>`;
  const paragraphs = p.blocks
    ? media.body
    : p.body
        .split(/\n\s*\n/)
        .map((part) => `<p class="story">${esc(part)}</p>`)
        .join('');
  return `<div class="reading">
    ${media.cover}
    ${p.collection ? `<p>${L('Board :n', { n: p.collection })} · ${L(p.collection === 1 ? 'Classroom ideas' : 'Wellbeing outdoors')}</p>` : ''}
    ${p.kind === 'activities' ? section(L('How to take part'), paragraphs) : paragraphs}
    ${p.adapt ? section(L('Ways to adapt'), `<p>${esc(p.adapt)}</p>`) : ''}
    ${p.padlet ? `<a class="external" target="_blank" rel="noopener noreferrer" href="${esc(p.padlet)}">${L('Open Padlet')} ${icon('arrow')}</a>` : ''}
    ${media.sections}
    ${!previewMode ? `<a class="external end-link" href="#${p.kind}">${L('Browse :section', { section: esc(sectionName(p.kind)) })} ${icon('arrow')}</a>` : ''}
    ${
      related.length
        ? `<section class="related-activities">
      <h2>${L('Related activities')}</h2>
      ${previewMode ? related.map((x) => `<p>${esc(x.title)}</p>`).join('') : `<div class="cards">${related.map(card).join('')}</div>`}
    </section>`
        : ''
    }
   </div>`;
}
function factSheet(p) {
  const [code, school, city] = schools[p.school];
  return `<aside class="sheet" aria-label="${L('Contribution details')}">
    <div class="meta">${flag(code)}${esc(city)}, ${countries()[code]}</div>
    <p>${esc(school)}</p>
    ${p.topic ? `<div class="quick">${icon(['', 'art', 'ball', 'calm', 'leaf'][p.topic])}${L(topics[p.topic])} ${p.duration ? `${icon('clock')}${L(':n min', { n: p.duration })}` : ''}</div>` : ''}
    ${p.materials ? `<h2>${L('What you need')}</h2><p>${esc(p.materials)}</p>` : ''}
    </aside>`;
}
function showPage(p) {
  const origin = history.state?.origin,
    back = origin || `#${p.kind}`;
  const from = back.slice(1).split('/');
  const label = from[1] ? published.get(Number(from[1]))?.title : sectionName(from[0]);
  document.title = `${p.title} · EmWeBe`;
  main.innerHTML = `<div class="wrap detail">
    <div class="trail">
      <a class="more" id="backList" href="${esc(back)}">${icon('arrow')}${L('Back to :section', { section: esc(label || sectionName(p.kind)) })}</a>
      <button class="textbtn" id="print">${icon('print')}${L('Print')}</button>
    </div>
    <h1>${esc(p.title)}</h1>
    <div class="spread">${factSheet(p)}${detailsFor(p)}</div>
  </div>`;
  if (origin)
    $('#backList').onclick = (e) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      history.back();
    };
  $('#print').onclick = () => window.print();
}
function shuffle(items) {
  const a = items.slice();
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
}
// Give every eligible country one slot per round before a country gets another.
function balanced(items) {
  const groups = new Map();
  for (const p of shuffle(items)) {
    const code = countryOf(p);
    if (!groups.has(code)) groups.set(code, []);
    groups.get(code).push(p);
  }
  const selected = [];
  while (groups.size && selected.length < 6) {
    for (const code of shuffle([...groups.keys()])) {
      const bucket = groups.get(code);
      selected.push(bucket.pop());
      if (!bucket.length) groups.delete(code);
      if (selected.length === 6) break;
    }
  }
  return shuffle(selected);
}

// Animate each block once. Never hide content while waiting for the observer.
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
const reveals =
  'IntersectionObserver' in window &&
  new IntersectionObserver((entries, observer) => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      observer.unobserve(entry.target);
      if (!reduceMotion.matches && entry.target.isConnected) entry.target.classList.add('arriving');
    }
  });
function revealOnScroll(selector) {
  if (!reveals || reduceMotion.matches) return;
  main.querySelectorAll(selector).forEach((el) => reveals.observe(el));
}

function draw(refresh = false, restore) {
  const term = $('#search')?.value.trim().toLowerCase() || '',
    country = $('#country').value,
    age = $('#age')?.value,
    duration = Number($('#duration')?.value);
  const rows = list(page === 'home' ? 'activities' : page).filter(
    (p) =>
      (!topic || p.topic === topic) &&
      (!country || countryOf(p) === country) &&
      (!age || p.age === age) &&
      (!duration || p.duration <= duration) &&
      [
        p.title,
        p.body,
        p.also,
        p.materials,
        p.adapt,
        schools[p.school][2],
        countries()[countryOf(p)],
        topics[p.topic],
        L(topics[p.topic]),
      ]
        .join(' ')
        .toLowerCase()
        .includes(term),
  );
  let selection = rows;
  if (page === 'home') {
    const saved = restore?.selection?.map((id) => rows.find((row) => row.id === id));
    // Fill the six picks from the visitor's language first, then from English fallbacks.
    const own = balanced(rows.filter((p) => !p.english));
    selection = saved?.length && saved.every(Boolean) ? saved : own.concat(balanced(rows.filter((p) => p.english))).slice(0, 6);
    if (refresh && selection.length > 1 && selection.every((p, i) => lastSelection[i] === p.id))
      selection.push(selection.shift());
    lastSelection = selection.map((p) => p.id);
    $('#shuffle').disabled = rows.length < 2;
  }
  if (reveals) main.querySelectorAll('.cards article').forEach((el) => reveals.unobserve(el));
  $('.cards').innerHTML = selection.map(card).join('');
  if (restore?.scroll == null) revealOnScroll('.cards article');
  $('#results').innerHTML = rows.length
    ? `<span class="sr">${refresh ? L('Selection updated.') + ' ' : ''}${L(selection.length === 1 ? ':count item shown.' : ':count items shown.', { count: selection.length })} ${selection.map((p) => esc(p.title)).join(', ')}</span>`
    : !list(page === 'home' ? 'activities' : page).length
      ? `<p>${L('Our partner schools will share their first posts here soon.')}</p>`
      : !$('#clearFilters') ? `<p>${L('No matches. Try another country or topic.')}</p><button class="btn" id="reset">${L('Clear filters')}</button>` : `<p>${L('No matches. Change or clear your filters.')}</p>`;
  if ($('#reset'))
    $('#reset').onclick = () => {
      topic = 0;
      filters();
      $('#country').focus();
    };
  document
    .querySelectorAll('[data-topic]')
    .forEach((b) => b.setAttribute('aria-pressed', Number(b.dataset.topic) === topic));
}
function filters(saved) {
  const home = page === 'home',
    activities = home || page === 'activities';
  $('.tools').innerHTML =
    `${home ? `<div class="shelf"><h2 id="activity-title">${L('Activities from our schools')}</h2><div class="random"><span>${L('A random selection from across the partner countries')}</span><button id="shuffle">${icon('shuffle')}${L('Shuffle')}</button></div></div>` : ''}
 <div class="controls">${activities ? `<div class="filters" role="group" aria-label="${L('Filter by topic')}">${topics.map((name, i) => `<button data-topic="${i}">${icon(['all', 'art', 'ball', 'calm', 'leaf'][i])}${L(name)}</button>`).join('')}</div>` : ''}
 ${home ? '' : `<label class="search">${icon('search')}<input type="search" id="search" aria-label="${L('Search')}" placeholder="${L(page === 'activities' ? 'Search activities' : 'Search this section')}"></label>`}
 <select id="country" aria-label="${L('Country')}"><option value="">${L('All countries')}</option>${Object.entries(
   countries(),
 )
   .map(([id, n]) => `<option value="${id}">${esc(n)}</option>`)
   .join('')}</select>
 ${page === 'activities' && site ? `<select id="age" aria-label="${L('Age group')}"><option value="">${L('All ages')}</option>${site.ages.map(a => `<option value="${a}">${L('Ages :age', { age: a })}</option>`).join('')}</select>
 <select id="duration" aria-label="${L('Maximum duration')}"><option value="">${L('Any duration')}</option>${[15,30,45,60,90].map(n => `<option value="${n}">${L('Up to :n min', { n })}</option>`).join('')}</select>` : ''}
 ${home ? '' : `<button id="clearFilters" class="more">${L('Clear filters')}</button>`}</div>`;
  if ($('#clearFilters')) $('#clearFilters').onclick = () => {
    topic = 0;
    filters();
    $('#search').focus();
  };
  for (const field of ['age', 'duration']) {
    const control = $('#' + field);
    if (control) {
      control.value = saved?.[field] || '';
      control.onchange = () => draw();
    }
  }
  if (home) $('#shuffle').onclick = () => draw(true);
  else $('#search').oninput = () => draw();
  $('#country').onchange = () => draw();
  if (activities)
    $('.filters').onclick = (e) => {
      const b = e.target.closest('button');
      if (b) {
        topic = Number(b.dataset.topic);
        draw();
      }
    };
  if (saved) {
    $('#country').value = saved.country || '';
    if ($('#search')) $('#search').value = saved.search || '';
  }
  draw(false, saved);
}

function homepage() {
  main.replaceChildren($('#homepage').content.cloneNode(true));
  $('.intro').innerHTML = `<h1><span class="first">${L('Every child')}${decoration}</span><br><em>${L('belongs here.')}${scribble}</em></h1>
 <p>${L('Six schools in five countries support children with special educational needs through art, sport, relaxation and outdoor learning.')}</p>
 <div class="cta"><a class="btn" href="#activities">${L('Explore activities')} ${icon('arrow')}</a><a class="more" href="#project">${icon('book')}${L('About the project')}</a></div>
 <a class="facts" href="#partners"><span>${Object.keys(countries()).map(flag).join('')}</span>${L('5 countries · 6 schools')} <b>Erasmus+</b></a>`;
  $('.note').innerHTML = `<a class="more" href="#activities">${L('View all activities')} ${icon('arrow')}</a>`;
  $('#project').innerHTML =
    `<div class="project-signature">
      <img src="${site ? '/' : ''}assets/emwebe_logo_.png" alt="" width="1254" height="1254">
      <div>
        <strong>EmWeBe</strong>
        <p>${L('A wellbeing-friendly school for every learner.')}</p>
        <p class="project-name">${L('Empowering Schools to Promote SEN Students Wellbeing')}</p>
        <div class="project-period"><span>Erasmus+</span>2026–2029</div>
      </div>
    </div>
    <h2>${L('About EmWeBe')}</h2><div><p>${L('How can a child paint without holding a brush? How can we adapt a team game so children can play sitting down? Teachers in five countries are exploring these questions together.')}</p>
 <p>${L('EmWeBe helps schools support the wellbeing of students with special educational needs. Teachers will try activities in class, listen to students and share what works.')}</p><p class="small">${L('Erasmus+ KA220-SCH · Proposed period 2026–2029')}</p></div>`;
  const resources = [
    ['guidebook', L('Teacher guidebook'), L('Activity instructions, adaptations and ideas for inclusive lessons.')],
    ['course', L('36-hour course for teachers'), L('Training modules on wellbeing, creative expression and movement.')],
    ['padlet', L('Two Padlet collections'), L('Presentations, activity descriptions, photos and videos from partner schools.')],
    ['activities', L('Activities at home'), L('Simple routines that children and their families can try together.')],
  ];
  $('#resources').innerHTML = `<div class="wrap split"><div><h2 id="resources-title">${L('Resources')}</h2><p>${L('Planned materials for teachers and families.')}</p></div>
 <div class="res-list">${resources
   .map(
     ([key, title, text]) => `<div class="res"><h3><button type="button" id="res-${key}-title" aria-expanded="false" aria-controls="res-${key}">${title}${icon('plus')}</button></h3>
 <div class="res-panel" id="res-${key}" role="region" aria-labelledby="res-${key}-title" inert><div><p>${text}<a class="go" href="#${key}" aria-label="${L('Open :title', { title })}">${icon('arrow')}</a></p></div></div></div>`,
   )
   .join('')}</div></div>`;
  $('.res-list').addEventListener('click', (event) => {
    const button = event.target.closest('.res button');
    if (!button) return;
    const opening = button.getAttribute('aria-expanded') !== 'true';
    document.querySelectorAll('.res').forEach((item) => {
      const open = opening && item.contains(button);
      item.classList.toggle('open', open);
      item.querySelector('button').setAttribute('aria-expanded', open);
      item.querySelector('.res-panel').inert = !open;
    });
  });
  reserveResources();
  document.fonts?.ready.then(reserveResources);
  $('#partners').innerHTML =
    `<h2>${L('Our partner schools')}</h2><ul>${schools.map(([id, name, city, schoolId]) => `<li>${flag(id)}<div><strong>${esc(countries()[id])} · ${esc(city)}</strong><br>${site ? `<a class="school-link" href="#partners/${schoolId}">${esc(name)}</a>` : esc(name)}<p>${L(specialties[id])}</p></div></li>`).join('')}</ul>`;
}
/** Keep the resources band the same height whichever item is open, so the background never grows. */
function reserveResources() {
  const list = $('.res-list');
  if (!list) return;
  let closed = 0,
    tallest = 0;
  list.querySelectorAll('.res').forEach((item) => {
    const panel = item.querySelector('.res-panel');
    closed += item.offsetHeight - panel.offsetHeight;
    tallest = Math.max(tallest, panel.firstElementChild.scrollHeight);
  });
  list.style.minHeight = closed + tallest + 'px';
}
addEventListener('resize', reserveResources);
function route() {
  $('#photoViewer')?.close();
  if (reveals) reveals.disconnect();
  main.classList.toggle('restoring', history.state?.scroll != null);
  const [key, id] = location.hash.slice(1).split('/');
  document.body.classList.toggle('in-portal', key === 'portal');
  if (key === 'portal' && site) return location.replace(site.portal);
  if (key === 'portal') {
    navigation(false);
    portalRoute();
    main.focus({ preventScroll: true });
    window.scrollTo({ top: 0, behavior: 'instant' });
    return;
  }
  const saved = history.state;
  const item = id ? published.get(Number(id)) : null;
  const active = Object.hasOwn(navPages, key) || resourceKeys.includes(key) ? key : 'home';
  page = ['project', 'partners'].includes(active) ? 'home' : active;
  const name = navPages[active] || types[active];
  document.title = 'EmWeBe · ' + name;
  navigation(false);
  document.querySelectorAll('nav a:not([data-language])').forEach((a) => {
    if (a.hash === '#' + active) a.setAttribute('aria-current', 'page');
    else a.removeAttribute('aria-current');
  });
  trigger.classList.toggle('active', resourceKeys.includes(active));
  topic = saved?.topic || 0;
  const information = site && ['project', 'partners'].includes(active);
  if (information) {
    homepage();
    const section = document.getElementById(active);
    const partner = site.partners.find(s => String(s.id) === id);
    const heading = L(active === 'project' ? 'About EmWeBe' : 'Our partner schools');
    section.querySelector('h2').remove();
    if (active === 'project') section.classList.add('project-overview');
    section.removeAttribute('id');
    section.classList.remove('wrap');
    const container = document.createElement('section');
    container.className = 'archive wrap';
    main.replaceChildren(container);
    if (active === 'partners' && id) {
      document.title = (partner?.name || L('School unavailable')) + ' · EmWeBe';
      container.innerHTML = `<a class="more" href="#partners">← ${L('Our partner schools')}</a>
        <h1>${esc(partner?.name || L('School unavailable'))}</h1>`;
      if (partner) {
        container.insertAdjacentHTML('beforeend', `<p>${flag(partner.code)} ${esc(partner.city)} · ${esc(L(partner.country))}</p>
          <h2>${L(specialties[partner.code])}</h2>
          <p>${L('This is our school’s main focus, but we can contribute to any topic in the project.')}</p>`);
        const rows = list('activities').filter(p => p.schoolId === partner.id);
        if (rows.length) container.insertAdjacentHTML('beforeend', `<h2>${L('School activities')}</h2><div class="cards">${rows.map(card).join('')}</div>`);
      }
    } else {
      container.innerHTML = `<h1>${heading}</h1>`;
      if (active === 'partners') section.id = 'partners';
      container.append(section);
      if (active === 'project') container.insertAdjacentHTML('beforeend',
        `<p>${L('EmWeBe brings together six schools in five countries. They plan to share activities, a teacher guidebook, a 36-hour course and two Padlet collections with teachers and families.')}</p><a class="btn" href="#partners">${L('Meet our schools')}</a>`);
    }
  } else if (id) {
    if (item?.href && item.kind === key) return location.replace(item.href);
    if (item?.kind === key) showPage(item);
    else
      main.innerHTML =
        `<section class="wrap detail"><h1>${L('Page unavailable')}</h1><p>${L('This demo entry may have expired.')}</p><a class="external" href="#home">${L('Return home')}</a></section>`;
  } else if (page === 'home') homepage();
  else {
    const description = {
      activities: L('Find ideas to try with your class. Open a card for materials, steps and ways to adapt.'),
      guidebook: L('Our schools share practical ways to help every child take part in activities.'),
      course: L('Explore teaching modules and materials for the 36-hour programme.'),
      padlet: L('Explore our two shared boards and contributions from partner schools.'),
      news: L('School visits, workshops and stories from the partnership.'),
    };
    main.innerHTML = `<section class="archive"><div class="wrap">
 <h1>${name}</h1><p>${description[page]}</p>
 <div class="tools"></div><h2 class="sr">${L('Results')}</h2><div id="results" aria-live="polite"></div><div class="cards"></div>
 </div></section>`;
  }
  if (!id && !information) filters(saved);
  if (!site || site.samples)
    main.insertAdjacentHTML(
      'beforeend',
      `<p class="sample-note">${L('Demo · Stories, activities and resources are examples. Images are AI-generated.')}</p>`,
    );
  const focusTarget = saved?.focus && main.querySelector('[data-card="' + saved.focus + '"]');
  (focusTarget || main).focus({ preventScroll: true });
  if (saved?.scroll != null) window.scrollTo({ top: saved.scroll, behavior: 'instant' });
  else if (!site && (active === 'project' || active === 'partners'))
    document.getElementById(active).scrollIntoView({ behavior: 'instant' });
  else window.scrollTo({ top: 0, behavior: 'instant' });
  if (saved?.scroll == null)
    revealOnScroll(
      '#project, #partners h2, #partners li, .detail .reading > :not(section), .detail .reading section > :not(.cards), .detail .cards article',
    );
}
if (!site?.detail) {
  window.addEventListener('hashchange', route);
  route();
} else {
  $('#print').onclick = () => window.print();
  try {
    const previous = JSON.parse(sessionStorage.getItem('catalogueReturn'));
    if (previous?.detail === location.href && previous.archive === document.referrer + new URL(previous.archive).hash) {
      document.querySelectorAll('.trail a, .end-link').forEach(link => {
        if (link.hash !== '#' + previous.page) return;
        link.addEventListener('click', event => {
          if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || history.length < 2) return;
          event.preventDefault();
          history.back();
        });
      });
    }
  } catch { /* Keep ordinary archive links if storage is disabled. */ }
  const relatedLinks = [...document.querySelectorAll('.related-activities a')];
  relatedLinks.forEach((link, index) => link.addEventListener('click', () => {
    history.replaceState({ scroll: scrollY, related: index }, '');
  }));
  if (history.state?.scroll != null) {
    relatedLinks[history.state.related]?.focus({preventScroll:true});
    window.scrollTo({top:history.state.scroll,behavior:'instant'});
  } else revealOnScroll('.reading > p, .reading > h2, .related-activities');
}

// Longer translations of the title shrink until they fit beside the picture instead of running over it.
function fitTitle() {
  const title = $('.intro h1');
  if (!title) return;
  title.style.fontSize = '';
  const room = title.parentElement.clientWidth;
  for (let size = parseFloat(getComputedStyle(title).fontSize); title.scrollWidth > room && size > 24; size -= 2) title.style.fontSize = size - 2 + 'px';
}
document.fonts?.ready.then(fitTitle);
addEventListener('resize', fitTitle);
// Measure one row first. Only phones and narrow tablets use the collapsible menu.
function fitHeader() {
  const header = $('header'),
    bar = $('header .bar'),
    nav = $('#nav');
  header.classList.remove('stacked');
  if (matchMedia('(max-width: 1000px)').matches) return;
  if (nav.classList.contains('open')) {
    nav.classList.remove('open');
    menu.setAttribute('aria-expanded', 'false');
    menu.innerHTML = icon('menu');
    dropdown(false);
  }
  header.classList.toggle('stacked', bar.scrollWidth > bar.clientWidth);
}
fitHeader();
document.fonts?.ready.then(fitHeader);
addEventListener('resize', fitHeader);
new MutationObserver(fitTitle).observe(main, { childList: true });
