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
const logo = `<a class="logo" href="#home" aria-label="Erasmus+ EmWeBe home">
 <img src="${site ? '/' : ''}erasmus-logo.png" alt="Erasmus+" width="283" height="235">
 <span class="children"><img src="${site ? '/' : ''}emwebe_logo.png" alt="" width="1386" height="1135"></span>
 <b><span>Em</span><span>We</span><span>Be</span></b></a>`;
const navPages = {
  home: 'Home',
  project: 'Our project',
  activities: 'Activities',
  partners: 'Partners',
  news: 'News',
};
const resourceKeys = ['guidebook', 'course', 'padlet'];
const main = $('main');
let page,
  topic = 0,
  lastSelection = [];
$('header').innerHTML = `<a class="skip" href="#main">Skip to content</a>
 <div class="bar wrap">${logo}
 <nav id="nav" aria-label="Main">
 ${Object.entries(navPages)
   .map(([id, name]) => `<a href="#${id}">${name}</a>`)
   .join('')}
 <div class="drop"><button id="resourceToggle" aria-expanded="false" aria-controls="links">Resources ${icon('down')}</button>
 <div id="links" hidden>${resourceKeys.map((k) => `<a href="#${k}">${types[k]}</a>`).join('')}</div></div></nav>
 <div class="actions">${
   site?.user
     ? `<a href="/portal" class="btn login signed"><b class="who" aria-hidden="true"></b><span>Go to portal</span></a>`
     : `<a href="${site?.portal || '#portal'}" class="btn login">${icon('user')}<span>Partner portal</span></a>`
 }
 <button id="menu" aria-label="Menu" aria-controls="nav" aria-expanded="false">${icon('menu')}</button></div></div>`;
if (site?.user) {
  const signed = $('.login.signed');
  signed.querySelector('.who').textContent = site.user.trim().charAt(0).toUpperCase();
  signed.title = `Signed in as ${site.user}`;
  signed.setAttribute('aria-label', `Go to portal, signed in as ${site.user}`);
}
$('footer').innerHTML =
  `<div class="wrap">${logo}<span>Empowering Schools to Promote SEN Students Wellbeing</span><a href="#home">Home ${icon('arrow')}</a></div>`;
if (site?.detail) {
  document
    .querySelectorAll('header a[href^="#"]:not(.skip), footer a')
    .forEach((a) => (a.href = (site.language === 'tr' ? '/?lang=tr' : '/') + a.hash));
}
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
  if (!open) dropdown(false);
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
  if (e.target.closest('a') || !e.target.closest('header')) navigation(false);
  const card = e.target.closest('[data-card]');
  if (card && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey && !e.defaultPrevented) {
    e.preventDefault();
    followCard(card);
  }
});
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return;
  if (!$('#links').hidden) {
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
  return `<article>${cover}<div class="caption"><div class="meta">${flag(country)}${esc(countries()[country])}<span>${p.topic ? topics[p.topic] : esc(schools[p.school][2])}${p.duration ? ' · ' + p.duration + ' min' : ''}</span></div>
 <h3><a href="${detailLink(p)}" data-card="${p.id}">${esc(p.title)}${icon('arrow')}</a></h3></div></article>`;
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
    ${p.collection ? `<p>Board ${p.collection} · ${p.collection === 1 ? 'Classroom ideas' : 'Wellbeing outdoors'}</p>` : ''}
    ${p.kind === 'activities' ? section('How to take part', paragraphs) : paragraphs}
    ${p.adapt ? section('Ways to adapt', `<p>${esc(p.adapt)}</p>`) : ''}
    ${p.padlet ? `<a class="external" target="_blank" rel="noopener noreferrer" href="${esc(p.padlet)}">Open Padlet ${icon('arrow')}</a>` : ''}
    ${media.sections}
    ${!previewMode ? `<a class="external end-link" href="#${p.kind}">Browse ${esc(sectionName(p.kind))} ${icon('arrow')}</a>` : ''}
    ${
      related.length
        ? `<section class="related-activities">
      <h2>Related activities</h2>
      ${previewMode ? related.map((x) => `<p>${esc(x.title)}</p>`).join('') : `<div class="cards">${related.map(card).join('')}</div>`}
    </section>`
        : ''
    }
   </div>`;
}
function factSheet(p) {
  const [code, school, city] = schools[p.school];
  return `<aside class="sheet" aria-label="Contribution details">
    <div class="meta">${flag(code)}${esc(city)}, ${countries()[code]}</div>
    <p>${esc(school)}</p>
    ${p.topic ? `<div class="quick">${icon(['', 'art', 'ball', 'calm', 'leaf'][p.topic])}${topics[p.topic]} ${p.duration ? `${icon('clock')}${p.duration} min` : ''}</div>` : ''}
    ${p.materials ? `<h2>What you need</h2><p>${esc(p.materials)}</p>` : ''}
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
      <a class="more" id="backList" href="${esc(back)}">${icon('arrow')}Back to ${esc(label || sectionName(p.kind))}</a>
      <button class="textbtn" id="print">${icon('print')}Print</button>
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
        p.materials,
        p.adapt,
        schools[p.school][2],
        countries()[countryOf(p)],
        topics[p.topic],
      ]
        .join(' ')
        .toLowerCase()
        .includes(term),
  );
  let selection = rows;
  if (page === 'home') {
    const saved = restore?.selection?.map((id) => rows.find((row) => row.id === id));
    selection = saved?.length && saved.every(Boolean) ? saved : balanced(rows);
    if (refresh && selection.length > 1 && selection.every((p, i) => lastSelection[i] === p.id))
      selection.push(selection.shift());
    lastSelection = selection.map((p) => p.id);
    $('#shuffle').disabled = rows.length < 2;
  }
  if (reveals) main.querySelectorAll('.cards article').forEach((el) => reveals.unobserve(el));
  $('.cards').innerHTML = selection.map(card).join('');
  if (restore?.scroll == null) revealOnScroll('.cards article');
  $('#results').innerHTML = rows.length
    ? `<span class="sr">${refresh ? 'Shuffled. ' : ''}${selection.length} ${selection.length === 1 ? 'item' : 'items'} shown.${selection.map((p) => esc(p.title)).join(', ')}</span>`
    : !list(page === 'home' ? 'activities' : page).length
      ? '<p>Our partner schools will share their first posts here soon.</p>'
      : !$('#clearFilters') ? '<p>No matches. Try another country or topic.</p><button class="btn" id="reset">Clear filters</button>' : '<p>No matches. Change or clear your filters.</p>';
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
    `${home ? `<div class="shelf"><h2 id="activity-title">Activities from our schools</h2><div class="random"><span>Random picks, balanced by country</span><button id="shuffle">${icon('shuffle')}Shuffle</button></div></div>` : ''}
 <div class="controls">${activities ? `<div class="filters" role="group" aria-label="Filter by topic">${topics.map((name, i) => `<button data-topic="${i}">${icon(['all', 'art', 'ball', 'calm', 'leaf'][i])}${name}</button>`).join('')}</div>` : ''}
 ${home ? '' : `<label class="search">${icon('search')}<input type="search" id="search" aria-label="Search" placeholder="Search ${page === 'activities' ? 'activities' : 'this section'}"></label>`}
 <select id="country" aria-label="Country"><option value="">All countries</option>${Object.entries(
   countries(),
 )
   .map(([id, n]) => `<option value="${id}">${esc(n)}</option>`)
   .join('')}</select>
 ${page === 'activities' && site ? `<select id="age" aria-label="Age group"><option value="">All ages</option>${site.ages.map(a => `<option value="${a}">Ages ${a}</option>`).join('')}</select>
 <select id="duration" aria-label="Maximum duration"><option value="">Any duration</option>${[15,30,45,60,90].map(n => `<option value="${n}">Up to ${n} min</option>`).join('')}</select>` : ''}
 ${home ? '' : '<button id="clearFilters" class="more">Clear filters</button>'}</div>`;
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
  $('.intro').innerHTML = `<h1>Every child<br><em>belongs here.${scribble}</em>${decoration}</h1>
 <p>Six schools in five countries support children with special educational needs through art, sport, relaxation and outdoor learning.</p>
 <div class="cta"><a class="btn" href="#activities">Explore activities ${icon('arrow')}</a><a class="more" href="#project">${icon('book')}About the project</a></div>
 <a class="facts" href="#partners"><span>${Object.keys(countries()).map(flag).join('')}</span>5 countries · 6 schools <b>Erasmus+</b></a>`;
  $('.note').innerHTML = `<a class="more" href="#activities">View all activities ${icon('arrow')}</a>`;
  $('#project').innerHTML =
    `<h2>About EmWeBe</h2><div><p>How can a child join a painting activity without holding a brush? What makes a team game work for children who play seated? Teachers in five countries are exploring these questions together.</p>
 <p>EmWeBe aims to improve the wellbeing of students with special educational needs. Teachers will try activities in their classrooms, listen to students and share what works.</p><p class="small">Erasmus+ KA220-SCH · Proposed period 2026–2029</p></div>`;
  const resources = [
    ['guidebook', 'Teacher guidebook', 'Activity instructions, adaptations and ideas for inclusive lessons.'],
    ['course', '36-hour teacher course', 'Training modules on wellbeing, creative expression and movement.'],
    ['padlet', 'Two Padlet collections', 'Presentations, activity descriptions, photos and videos from partner schools.'],
    ['activities', 'Activities at home', 'Simple routines that children and their families can try together.'],
  ];
  $('#resources').innerHTML = `<div class="wrap split"><div><h2 id="resources-title">Resources</h2><p>Planned materials for teachers and families.</p></div>
 <div class="res-list">${resources
   .map(
     ([key, title, text], i) => `<div class="res${i ? '' : ' open'}"><h3><button type="button" id="res-${key}-title" aria-expanded="${!i}" aria-controls="res-${key}">${title}${icon('plus')}</button></h3>
 <div class="res-panel" id="res-${key}" role="region" aria-labelledby="res-${key}-title"${i ? ' inert' : ''}><div><p>${text}<a class="go" href="#${key}" aria-label="Open ${title}">${icon('arrow')}</a></p></div></div></div>`,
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
    `<h2>Our partner schools</h2><ul>${schools.map(([id, name, city, schoolId]) => `<li>${flag(id)}<div><strong>${esc(countries()[id])} · ${esc(city)}</strong><br>${site ? `<a class="school-link" href="#partners/${schoolId}">${esc(name)}</a>` : esc(name)}<p>${specialties[id]}</p></div></li>`).join('')}</ul>`;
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
  const switchLanguage = document.querySelector('[hreflang]');
  if (switchLanguage) switchLanguage.hash = location.hash;
  const item = id ? published.get(Number(id)) : null;
  const active = Object.hasOwn(navPages, key) || resourceKeys.includes(key) ? key : 'home';
  page = ['project', 'partners'].includes(active) ? 'home' : active;
  const name = navPages[active] || types[active];
  document.title = 'EmWeBe · ' + name;
  navigation(false);
  document.querySelectorAll('nav a').forEach((a) => {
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
    const heading = active === 'project' ? 'About EmWeBe' : 'Our partner schools';
    section.querySelector('h2').remove();
    section.removeAttribute('id');
    section.classList.remove('wrap');
    const container = document.createElement('section');
    container.className = 'archive wrap';
    main.replaceChildren(container);
    if (active === 'partners' && id) {
      document.title = (partner?.name || 'School unavailable') + ' · EmWeBe';
      container.innerHTML = `<a class="more" href="#partners">← Our partner schools</a>
        <h1>${esc(partner?.name || 'School unavailable')}</h1>`;
      if (partner) {
        container.insertAdjacentHTML('beforeend', `<p>${flag(partner.code)} ${esc(partner.city)} · ${esc(partner.country)}</p>
          <h2>${specialties[partner.code]}</h2>
          <p>Our focus guides our work. We can contribute to every topic across the project.</p>`);
        const rows = list('activities').filter(p => p.schoolId === partner.id);
        if (rows.length) container.insertAdjacentHTML('beforeend', `<h2>School activities</h2><div class="cards">${rows.map(card).join('')}</div>`);
      }
    } else {
      container.innerHTML = `<h1>${heading}</h1>`;
      if (active === 'partners') section.id = 'partners';
      container.append(section);
      if (active === 'project') container.insertAdjacentHTML('beforeend',
        '<p>Empowering Schools to Promote SEN Students Wellbeing brings six schools together. Teachers and families can explore activities, a teacher guidebook, a 36-hour course and two Padlet collections.</p><a class="btn" href="#partners">Meet our schools</a>');
    }
  } else if (id) {
    if (item?.href && item.kind === key) return location.replace(item.href);
    if (item?.kind === key) showPage(item);
    else
      main.innerHTML =
        '<section class="wrap detail"><h1>Page unavailable</h1><p>This demo entry may have expired.</p><a class="external" href="#home">Return home</a></section>';
  } else if (page === 'home') homepage();
  else {
    const description = {
      activities:
        'Find ideas to try with your class. Open a card for materials, steps and ways to adapt.',
      guidebook: 'Practical chapters from our schools on making activities inclusive.',
      course: 'Explore teaching modules and materials for the 36-hour programme.',
      padlet: 'Explore our two shared boards and contributions from partner schools.',
      news: 'School visits, workshops and stories from the partnership.',
    };
    main.innerHTML = `<section class="archive"><div class="wrap">
 <h1>${name}</h1><p>${description[page]}</p>
 <div class="tools"></div><h2 class="sr">Results</h2><div id="results" aria-live="polite"></div><div class="cards"></div>
 </div></section>`;
  }
  if (!id && !information) filters(saved);
  if (!site || site.samples)
    main.insertAdjacentHTML(
      'beforeend',
      '<p class="sample-note">Demo · Stories, activities and resources are examples. Images are AI-generated.</p>',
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
