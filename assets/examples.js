function samples() {
  return [
    [
      1,
      1,
      20,
      t('Painting our feelings', 'Duygularımızı boyuyoruz'),
      t('Paper, paints and wide brushes', 'Kâğıt, boya ve kalın fırçalar'),
      t(
        'Choose a colour for how you feel today. Take turns adding a line to the same sheet. Follow a friend’s line or start a new one.',
        'Bugünkü duygunu anlatan bir renk seç. Sırayla aynı kâğıda birer çizgi ekleyin. Bir arkadaşının çizgisini takip et ya da yeni bir çizgi başlat.',
      ),
      t(
        'Offer a sponge grip. Children can also point to a colour for a partner to paint.',
        'Fırçaya sünger tutacak takın. Çocuk istediği rengi işaret edebilir, arkadaşı onun için boyayabilir.',
      ),
    ],
    [
      2,
      2,
      30,
      t('A garden we grow together', 'Birlikte büyüttüğümüz bahçe'),
      t('A seedling, soil, a pot and water', 'Fide, toprak, saksı ve su'),
      t(
        'Work in pairs. Fill a pot halfway, settle the seedling in the centre and water it. Sketch the leaves once a week.',
        'İkişerli gruplar kurun. Saksıyı yarıya kadar doldurun, fideyi ortasına yerleştirip sulayın. Yaprakları her hafta çizin.',
      ),
      t(
        'Put the pot on a low table. Offer a scoop or gloves for anyone who prefers to avoid touching soil.',
        'Saksıyı alçak bir masaya koyun. Toprağa dokunmak istemeyenler için kürek veya eldiven sunun.',
      ),
    ],
    [
      3,
      0,
      15,
      t('Rainbow parachute games', 'Gökkuşağı paraşütü'),
      t('A play parachute and a soft ball', 'Oyun paraşütü ve yumuşak top'),
      t(
        'Form a circle and hold the fabric together. Make small waves. Add a soft ball and try to roll it across to a friend.',
        'Bir çember oluşturup kumaşı birlikte tutun. Küçük dalgalar yapın. Yumuşak topu kumaşın üzerinden bir arkadaşınıza yuvarlamayı deneyin.',
      ),
      t(
        'Play seated or standing. Use a coloured card to signal when to start and stop.',
        'Oturarak veya ayakta oynayın. Başlama ve durma işaretleri için renkli kartlar kullanın.',
      ),
    ],
    [
      2,
      3,
      10,
      t('A walk in search of green', 'Yeşilin peşinde'),
      t('Colour cards', 'Renk kartları'),
      t(
        'Pick a green card. Look around the school garden together and find a leaf of a similar shade.',
        'Yeşil bir kart seçin. Okul bahçesinde birlikte benzer tonda bir yaprak arayın.',
      ),
      t(
        'Offer a tray of leaves at a table for a seated version.',
        'Oturarak katılmak isteyenler için masaya bir tepsi yaprak getirin.',
      ),
    ],
    [
      1,
      4,
      15,
      t('Lines that follow music', 'Müziği izleyen çizgiler'),
      t('Music, brushes, paints and paper', 'Müzik, fırça, boya ve kâğıt'),
      t(
        'Choose a familiar song. Move a brush across the paper with the beat. Swap colours when the rhythm changes.',
        'Bir şarkı seçin. Ritme uyarak fırçayı kâğıt üzerinde gezdirin. Ritim değişince renk değiştirin.',
      ),
      t(
        'Show the beat with a hand gesture for a quiet version.',
        'Sessiz bir uygulama için ritmi el hareketleriyle gösterin.',
      ),
    ],
    [
      3,
      5,
      10,
      t('Pass the ball by colour', 'Renkten renge top oyunu'),
      t('A parachute and a foam ball', 'Paraşüt ve sünger top'),
      t(
        'Choose a colour on the parachute. Tilt the fabric together until the ball reaches it. Let the next player choose.',
        'Paraşüt üzerinde bir renk seçin. Top o renge gelene kadar kumaşı birlikte eğin. Sonraki rengi bir arkadaşınız seçsin.',
      ),
      t(
        'Use large symbols as well as colours to mark the target.',
        'Hedefi belirlemek için renklerin yanında büyük simgeler kullanın.',
      ),
    ],
  ];
}

const topics = ['All', 'Arts', 'Sports', 'Relaxation', 'Outdoor'];
const types = {
  activities: 'Activity',
  guidebook: 'Teacher guidebook',
  course: '36-hour teacher course',
  padlet: 'Two Padlet collections',
  news: 'News post',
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
const examples = samples().map(([, , duration, title, materials, body, adapt], i) => ({
  id: i + 1,
  kind: 'activities',
  school: [4, 1, 2, 0, 5, 2][i],
  topic: [1, 4, 2, 4, 1, 2][i],
  pic: i + 1,
  title,
  duration,
  materials,
  body,
  adapt,
}));
examples.push(
  {
    id: 7,
    school: 3,
    topic: 3,
    kind: 'activities',
    pic: 7,
    title: 'A quiet moment with the wind',
    duration: 10,
    materials: 'A pinwheel and a sheltered spot outside',
    body: 'Watch the pinwheel together. Follow one colour as the wind turns it, then notice the pause when the wind drops.',
    adapt: 'Choose a spot away from noise or watch from a window.',
  },
  {
    id: 8,
    school: 3,
    topic: 3,
    kind: 'activities',
    pic: 8,
    title: 'A circle of calm',
    duration: 15,
    materials: 'Leaves, flowers and smooth stones',
    body: 'Pick a centre for the circle. Take turns adding one shape at a time. Leave a quiet moment between turns to notice how the pattern changes.',
    adapt: 'Offer flat paper shapes as an alternative to natural textures.',
  },
  {
    id: 9,
    school: 0,
    topic: 1,
    kind: 'activities',
    pic: 9,
    title: 'Clay colours and curls',
    duration: 25,
    materials: 'Soft modelling clay and a mat',
    body: 'Roll a soft coil, then curl it into a spiral. Place the spirals together to build a class garden.',
    adapt: 'Invite a partner to roll the clay or offer ready-made coils.',
  },
  ...[
    [
      'guidebook',
      4,
      1,
      'Making art accessible',
      'Let each child choose a tool, a colour or a partner. A wide handle, sponge or shared sheet can open up different ways to take part.',
    ],
    [
      'guidebook',
      2,
      3,
      'Adapting team games',
      'Offer seated and standing versions of each game. Agree on a visual stop sign and let children change roles between turns.',
    ],
    [
      'guidebook',
      3,
      8,
      'Planning quiet breaks',
      'Identify a quieter area together. Offer a choice of materials and agree on a simple way to signal when the child wants to return.',
    ],
    [
      'course',
      1,
      2,
      'Learning in the school garden',
      'Plan a garden task for three participation styles. Discuss how a child could observe, direct or plant.',
    ],
    [
      'course',
      5,
      5,
      'Music, movement and choice',
      'In pairs, plan one rhythm activity using both visual and sound cues. Compare how each approach feels.',
    ],
    [
      'course',
      2,
      6,
      'Cooperative sport in practice',
      'Design a team game in which everyone has a turn. Test it from a seated position and reflect on the changes needed.',
    ],
    [
      'padlet',
      0,
      9,
      'Board 1 · Classroom ideas',
      'A collection for sharing practical ideas from partner classrooms, from model making to collaborative art.',
    ],
    [
      'padlet',
      3,
      7,
      'Board 2 · Wellbeing outdoors',
      'A collection of outdoor activities and adaptations shared by teachers across the partnership.',
    ],
    [
      'news',
      2,
      3,
      'A school visit to Poznań',
      'At our partner school in Poznań, a group of teachers gathered around a bright parachute. The challenge was to guide a soft ball from one colour to another without calling out directions.\n\nThe first round went quickly. When the ball rolled past the player who was ready to receive it, the group paused. One teacher suggested holding up a colour card before moving the fabric. Another asked everyone to wait until the next player gave a signal.\n\nIn the second round, the group tried the game seated. Shorter movements helped keep the ball on the fabric. Players could choose to move the parachute, pick the next colour or signal when to start.\n\nAfter the game, the visiting teachers paired up to discuss which of these roles would work in their classrooms. They took two variations of the activity back to their schools.',
      [3, 6],
    ],
    [
      'news',
      1,
      2,
      'Growing together in İstanbul',
      'Partners explored the garden and planned a way for every child to take part in planting. One group filled pots while others matched leaves to colour cards.',
      [2, 4],
    ],
    [
      'news',
      3,
      8,
      'Quiet corners in Katerini',
      'Our hosts demonstrated two quiet activities with materials from the garden. Each group chose its own pace and shared a pattern at the end.',
      [7, 8],
    ],
  ].map(([kind, school, pic, title, body, related], i) => ({
    kind,
    school,
    pic,
    title,
    body,
    related,
    id: 10 + i,
  })),
);
examples.find((p) => p.id === 3).gallery = [6];
examples.find((p) => p.id === 10).gallery = [5, 9];
examples.find((p) => p.id === 13).gallery = [4, 7];
examples.find((p) => p.id === 16).gallery = [1, 5];
examples.find((p) => p.id === 18).gallery = [6];
examples.find((p) => p.id === 19).gallery = [4, 7];
examples.find((p) => p.id === 16).collection = 1;
examples.find((p) => p.id === 17).collection = 2;
const catalog =
  window.publicSite && !window.publicSite.samples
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
  if (['course', 'guidebook'].includes(kind)) rows.sort((a, b) => (a.position || 0) - (b.position || 0));
  return rows;
};
