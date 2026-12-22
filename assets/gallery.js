'use strict';

paths.back = 'M20 12H4m7-7-7 7 7 7';
paths.expand = 'M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5';
paths.download = 'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5';

// Preserve the author's block order and list each attachment once per section.
function detailMedia(post) {
  const images = new Map(),
    videos = new Map(),
    files = new Map();

  function imageIndex(m) {
    const key = m.pic || m.url;
    if (!images.has(key)) images.set(key, { m, index: images.size });
    return images.get(key).index;
  }
  function picture(m, style = '') {
    const index = imageIndex(m);
    const label = esc(m.pic ? photos[m.pic] : m.name);
    const img = m.pic
      ? `<span role="img" class="photo pic${m.pic}" aria-label="${label}"></span>`
      : mediaView(m);
    return `<button type="button" class="photo-link ${style}" data-photo-index="${index}"
      aria-label="Enlarge photo ${index + 1} – ${label}" aria-haspopup="dialog">
      ${img}${icon('expand')}</button>`;
  }
  function collect(m) {
    if (m.type === 'image') imageIndex(m);
    if (m.type === 'video') videos.set(m.url, m);
    if (m.type === 'file') files.set(m.url, m);
  }
  function youtube(id) {
    if (!id) return '';
    const link = `<a class="external" target="_blank" rel="noopener noreferrer" href="https://www.youtube.com/watch?v=${esc(id)}">${icon('video')} ${L('Watch on YouTube')} ${icon('out')}</a>`;
    videos.set(id, { link });
    return link;
  }
  const first = post.pic
    ? { pic: post.pic }
    : !post.blocks && post.files?.find((m) => m.type === 'image');
  const cover = first ? picture(first, 'cover') : '';
  for (const pic of post.gallery || []) imageIndex({ pic });
  const body = (post.blocks || [])
    .map((b) => {
      if (b.type === 'text') return `<p class="story">${esc(b.text)}</p>`;
      if (b.type === 'youtube') return youtube(b.id);
      collect(b.file);
      return b.file.type === 'image' ? picture(b.file) : mediaView(b.file);
    })
    .join('');
  for (const m of post.files || []) collect(m);
  youtube(post.youtube);
  function group(title, className, items, render) {
    if (!items.size) return '';
    return `<section><h2>${title}</h2><div class="${className}">${Array.from(items.values(), render).join('')}</div></section>`;
  }
  const sections =
    group(L('Photo gallery'), 'gallery', images, ({ m }) => picture(m)) +
    group(
      L('Video gallery'),
      'video-gallery',
      videos,
      (m) => m.link || `<figure>${mediaView(m, 'none')}<figcaption>${esc(m.name)}</figcaption></figure>`,
    ) +
    group(
      L('Files'),
      'file-list',
      files,
      (m) =>
        `<a download="${esc(m.name)}" href="${esc(m.url)}">${icon('book')}<span>${esc(m.name)}</span>${m.file ? `<small>${Math.max(1, Math.round(m.file.size / 1024))} KB</small>` : ''}${icon('download')}</a>`,
    );
  return { cover, body, sections };
}

function openPhoto(button) {
  // Every photo on the page once, in page order of first appearance.
  const unique = new Map();
  for (const link of button.closest('.reading').querySelectorAll('.photo-link[data-photo-index]'))
    if (!unique.has(link.dataset.photoIndex)) unique.set(link.dataset.photoIndex, link);
  const items = [...unique.values()];
  let index = Math.max(0, items.indexOf(unique.get(button.dataset.photoIndex)));
  const viewer = document.createElement('dialog');
  viewer.id = 'photoViewer';
  viewer.setAttribute('aria-label', L('Photo gallery'));
  viewer.innerHTML = `<div class="viewer-bar">
    <span aria-live="polite" aria-atomic="true"></span>
    <button type="button" aria-label="${L('Close photo')}" autofocus>${icon('close')}</button>
    </div>
    <div class="viewer-image"></div>
    <div class="viewer-nav" ${items.length === 1 ? 'hidden' : ''}>
    <button type="button" aria-label="${L('Previous photo')}">${icon('back')}</button>
    <button type="button" aria-label="${L('Next photo')}">${icon('arrow')}</button></div>`;
  const frame = viewer.querySelector('.viewer-image');
  const [close, prev, next] = viewer.querySelectorAll('button');
  function show(delta) {
    index = (index + delta + items.length) % items.length;
    const image = items[index].firstElementChild.cloneNode(true);
    if (image.tagName === 'IMG') image.loading = 'eager';
    if (delta) image.classList.add(delta > 0 ? 'next-photo' : 'prev-photo');
    frame.replaceChildren(image);
    const count = `${index + 1} / ${items.length}`;
    viewer.querySelector('.viewer-bar span').lang = image.lang || document.documentElement.lang;
    viewer.querySelector('.viewer-bar span').textContent =
      `${count} · ${image.alt || image.getAttribute('aria-label')}`;
  }
  function dismiss() {
    if (viewer.classList.contains('leaving')) return;
    viewer.classList.add('leaving');
    const exit = viewer.getAnimations?.().find((a) => a.animationName === 'viewer-out');
    if (exit)
      exit.finished.then(
        () => viewer.close(),
        () => viewer.close(),
      );
    else viewer.close();
  }
  close.onclick = dismiss;
  viewer.oncancel = (e) => {
    e.preventDefault();
    dismiss();
  };
  viewer.onclick = (e) => {
    if (e.target === viewer) dismiss();
  };
  prev.onclick = () => show(-1);
  next.onclick = () => show(1);
  viewer.onkeydown = (e) => {
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
      e.preventDefault();
      show(e.key === 'ArrowLeft' ? -1 : 1);
    }
  };
  let start;
  frame.addEventListener('touchstart', (e) => {
    start = e.touches.length === 1 ? e.touches[0] : null;
  });
  frame.addEventListener('touchend', (e) => {
    if (!start || e.touches.length) return;
    const dx = e.changedTouches[0].clientX - start.clientX;
    const dy = e.changedTouches[0].clientY - start.clientY;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) show(dx < 0 ? 1 : -1);
  });
  viewer.onclose = () => {
    viewer.remove();
    button.focus({ preventScroll: true });
  };
  show(0);
  document.body.append(viewer);
  viewer.showModal();
}

document.addEventListener('click', (e) => {
  const button = e.target.closest('.reading .photo-link');
  if (button) openPhoto(button);
});
document.addEventListener(
  'play',
  (e) => {
    if (!e.target.matches('.reading video')) return;
    for (const video of document.querySelectorAll('.reading video')) {
      if (video !== e.target) video.pause();
    }
  },
  true,
);
document.addEventListener('click',(event)=>{
 const button=event.target.closest('button[data-youtube]');
 if(!button)return;
 const frame=document.createElement('iframe');
 frame.src='https://www.youtube-nocookie.com/embed/'+encodeURIComponent(button.dataset.youtube);
 frame.title=button.dataset.title||L('YouTube video');
 frame.lang=button.parentElement.querySelector('figcaption span')?.lang||document.documentElement.lang;
 frame.allowFullscreen=true;
 frame.referrerPolicy='strict-origin-when-cross-origin';
 frame.style.cssText='width:100%;aspect-ratio:16/9;border:0;border-radius:16px';
 button.replaceWith(frame);
 frame.focus();
});
