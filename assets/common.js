'use strict';
const $ = (selector) => document.querySelector(selector);

const tr = false;

const t = (en, turkish) => (tr ? turkish : en);
// Visitor text in the page language. Laravel sends the lang/{code}.json dictionary; the prototype stays English.
const L = (text, values = {}) =>
  Object.entries(values).reduce((s, [key, value]) => s.replaceAll(':' + key, value), (window.publicSite?.strings ?? window.strings)?.[text] ?? text);
const paths = {
  arrow: 'M4 12h16m-7-7 7 7-7 7',
  globe: 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M2 12h20M12 2q-9 10 0 20 9-10 0-20',
  down: 'm6 9 6 6 6-6',
  user: 'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1',
  menu: 'M3 6h18M3 12h18M3 18h18',
  close: 'm5 5 14 14M5 19 19 5',
  clock: 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2',
  search: 'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-2 6 6 6',
  book: 'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
  art: 'M10 21a10 10 0 1 1 12-10q0 5-5 5h-2q-2 0-1 2 2 5-4 3M7 10h.3M11 6.5h.3M16 8h.3M7 14h.3',
  leaf: 'M20 3C14 7 4 3 4 14c0 8 18 11 16-11ZM3 21l12-11',
  ball: 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM5 5l14 14M5 19 19 5M2 11q10 1 11 11M11 2q1 10 11 11',
  all: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
  print: 'M6 9V3h12v6M6 17H2V9h20v8h-4M6 14h12v7H6z',
  plus: 'M12 4v16M4 12h16',
};
const icon = (name) =>
  `<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path d="${paths[name]}"/></svg>`;
const decoration = `<svg class="heart" viewBox="0 0 65 62" aria-hidden="true"><path d="M22 53C-15 10 12-9 25 21 42-10 75 4 43 35L22 53C10 39 5 26 6 20M24 50Q66 21 53 10" fill="none" stroke="#ff6862" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
const scribble = `<svg class="line" viewBox="0 0 350 28" aria-hidden="true" preserveAspectRatio="none"><path fill="#ffcb38" d="M1 18Q130-10 333 8L343 11Q226 4 83 17Q215 4 349 17L343 22Q207 11 28 27L17 24L39 19L4 23Z"/></svg>`;
const flags = {
  lv: '<path fill="#9e2642" d="M0 0h30v20H0z"/><path stroke="white" stroke-width="4" d="M0 10h30"/>',
  pl: '<path fill="#dc143c" d="M0 10h30v10H0z"/>',
  tr: '<path fill="#e30a17" d="M0 0h30v20H0z"/><circle cx="11" cy="10" r="5.5" fill="white"/><circle cx="12.6" cy="10" r="4.45" fill="#e30a17"/><path fill="white" d="m15.6 10 4.9-1.6-3 4.2v-5.2l3 4.2z"/>',
  gr: '<path stroke="#1267ae" stroke-width="2.23" d="M0 1.1h30M0 5.55h30M0 10h30M0 14.45h30M0 18.9h30"/><path fill="#1267ae" d="M0 0h11v11H0z"/><path stroke="white" stroke-width="2.2" d="M5.5 0v11M0 5.5h11"/>',
  sk: '<path fill="#1246a0" d="M0 6.66h30v7H0z"/><path fill="#e52039" d="M0 13.33h30V20H0z"/><path fill="#df2039" stroke="white" stroke-width=".6" d="M6 5h9q1 9-4.5 11Q5 14 6 5"/><path stroke="white" d="M10.5 6v7M8 10h5M9 8h3"/><path fill="#1246a0" d="M7.3 13q3-3.2 6.4 0l-3.2 2.4"/>',
};
const flag = (id) => `<svg class="flag" aria-hidden="true" viewBox="0 0 30 20">${flags[id]}</svg>`;
const schools = window.publicSite?.partners?.map(s => [s.code, s.name, s.city, s.id]) ?? [
  ['lv', 'Tukuma novada pamatskola “Spārni”', 'Tukums'],
  ['tr', 'İBB Barbaros Hayrettin Paşa Ortaokulu', 'İstanbul'],
  ['pl', 'Ośrodek Szkolno-Wychowawczy im. Zbigniewa Tylewicza', 'Poznań'],
  ['gr', 'Enieo Eidiko Epaggelmatiko Gymnasio – Lykeio Katerinis', 'Katerini'],
  ['sk', 'Spojená škola internátna, M. Urbana 160/45', 'Námestovo'],
  ['sk', 'Spojená škola Piešťany', 'Piešťany'],
];
function countries() {
  if (window.publicSite?.partners) return Object.fromEntries(window.publicSite.partners.map(s => [s.code, L(s.country)]));
  return {
    lv: t('Latvia', 'Letonya'),
    tr: 'Türkiye',
    pl: t('Poland', 'Polonya'),
    gr: t('Greece', 'Yunanistan'),
    sk: t('Slovakia', 'Slovakya'),
  };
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
