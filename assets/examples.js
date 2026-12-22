const topics = ['All', 'Arts', 'Sports', 'Relaxation', 'Outdoor'];
const types = {
  activities: L('Activity'),
  guidebook: L('Teacher guidebook'),
  course: L('36-hour course for teachers'),
  padlet: L('Two Padlet collections'),
  news: L('News post'),
};
const specialties = {
  lv: 'Project coordination',
  sk: 'Arts',
  pl: 'Sports',
  gr: 'Relaxation activities and therapies',
  tr: 'Outdoor education and learning',
};
const photos = [
  '',
  'A hand painting an orange line',
  'Hands holding a seedling',
  'A ball on a play parachute',
  'A green card beside a leaf',
  'Headphones and painted lines',
  'A ball on a red stripe',
  'A pinwheel in a flower garden',
  'Petals and stones in a circle',
  'Colourful clay shapes',
];
const catalog =
  window.publicSite
    ? window.publicSite.posts.map((post) => ({
        ...post,
        school: schools.findIndex((school) => school[3] === post.schoolId),
        topic: Math.max(0, topics.indexOf(post.category)),
      }))
    : examples;
const published = new Map(catalog.map((x) => [x.id, { ...x, locale: 'en' }]));
const esc = (value) =>
  String(value ?? '').replace(
    /[&<>"']/g,
    (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
  );
const countryOf = (p) => schools[p.school][0];
const photo = (n) => `<div role="img" aria-label="${photos[n]}" class="photo pic${n}"></div>`;
const list = (kind) => {
  const rows = [...published.values()].filter((p) => p.kind === kind).reverse();
  // Chapters keep their order; elsewhere the visitor's own language comes before English fallbacks.
  if (['course', 'guidebook'].includes(kind)) rows.sort((a, b) => (a.position || 0) - (b.position || 0));
  else rows.sort((a, b) => !!a.english - !!b.english);
  return rows;
};
