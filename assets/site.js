
'use strict';
const $ = selector => document.querySelector(selector);
const clay = document.body.classList.contains('clay');
const dialog = $('dialog');
let tr = location.hash === '#tr';
let topic = 0;
const t = (en, turkish) => tr ? turkish : en;
const paths = {
  arrow:'M4 12h16m-7-7 7 7-7 7',
  globe:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M2 12h20M12 2q-9 10 0 20 9-10 0-20',
  down:'m6 9 6 6 6-6',
  user:'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1',
  menu:'M3 6h18M3 12h18M3 18h18',
  close:'m5 5 14 14M5 19 19 5',
  clock:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2',
  search:'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-2 6 6 6',
  book:'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
  art:'M10 21a10 10 0 1 1 12-10q0 5-5 5h-2q-2 0-1 2 2 5-4 3M7 10h.3M11 6.5h.3M16 8h.3M7 14h.3',
  leaf:'M20 3C14 7 4 3 4 14c0 8 18 11 16-11ZM3 21l12-11',
  ball:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM5 5l14 14M5 19 19 5M2 11q10 1 11 11M11 2q1 10 11 11',
  all:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
  print:'M6 9V3h12v6M6 17H2V9h20v8h-4M6 14h12v7H6z',
  plus:'M12 4v16M4 12h16'
};
const icon = name => `<svg aria-hidden="true" class="icon" viewBox="0 0 24 24"><path d="${paths[name]}"/></svg>`;
const logo = `<a class="logo" href="#home" aria-label="EmWeBe">
<svg aria-hidden="true" viewBox="0 0 64 54"><g fill="none" stroke-width="7" stroke-linecap="round">
<path stroke="#ff6862" d="M5 36C3 0 55-9 59 35"/><path stroke="#ffbf2e" d="M13 35C12 7 48 5 51 35"/>
<path stroke="#14ad99" d="M21 35C20 18 41 16 43 35"/></g>
<g fill="#26224e"><circle cx="24" cy="40" r="2.3"/><circle cx="40" cy="40" r="2.3"/></g>
<path d="M28 44q4 5 8 0" fill="none" stroke="#26224e" stroke-linecap="round" stroke-width="2.5"/></svg>
<span>Em</span><span>We</span><span>Be</span></a>`;
const decoration = `<svg class="heart" viewBox="0 0 65 62" aria-hidden="true"><path d="M22 53C-15 10 12-9 25 21 42-10 75 4 43 35L22 53C10 39 5 26 6 20M24 50Q66 21 53 10" fill="none" stroke="#ff6862" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
const scribble = `<svg class="line" viewBox="0 0 350 28" aria-hidden="true" preserveAspectRatio="none"><path fill="#ffcb38" d="M1 18Q130-10 333 8L343 11Q226 4 83 17Q215 4 349 17L343 22Q207 11 28 27L17 24L39 19L4 23Z"/></svg>`;
const flags = {
  lv:'<path fill="#9e2642" d="M0 0h30v20H0z"/><path stroke="white" stroke-width="4" d="M0 10h30"/>',
  pl:'<path fill="#dc143c" d="M0 10h30v10H0z"/>',
  tr:'<path fill="#e30a17" d="M0 0h30v20H0z"/><circle cx="11" cy="10" r="5.5" fill="white"/><circle cx="12.6" cy="10" r="4.45" fill="#e30a17"/><path fill="white" d="m15.6 10 4.9-1.6-3 4.2v-5.2l3 4.2z"/>',
  gr:'<path stroke="#1267ae" stroke-width="2.23" d="M0 1.1h30M0 5.55h30M0 10h30M0 14.45h30M0 18.9h30"/><path fill="#1267ae" d="M0 0h11v11H0z"/><path stroke="white" stroke-width="2.2" d="M5.5 0v11M0 5.5h11"/>',
  sk:'<path fill="#1246a0" d="M0 6.66h30v7H0z"/><path fill="#e52039" d="M0 13.33h30V20H0z"/><path fill="#df2039" stroke="white" stroke-width=".6" d="M6 5h9q1 9-4.5 11Q5 14 6 5"/><path stroke="white" d="M10.5 6v7M8 10h5M9 8h3"/><path fill="#1246a0" d="M7.3 13q3-3.2 6.4 0l-3.2 2.4"/>'
};
const flag = id => `<svg class="flag" aria-hidden="true" viewBox="0 0 30 20">${flags[id]}</svg>`;
const schools = [
 ['lv','Tukuma novada pamatskola “Spārni”','Tukums'],
 ['tr','İBB Barbaros Hayrettin Paşa Ortaokulu','İstanbul'],
 ['pl','Ośrodek Szkolno-Wychowawczy im. Zbigniewa Tylewicza','Poznań'],
 ['gr','Enieo Eidiko Epaggelmatiko Gymnasio – Lykeio Katerinis','Katerini'],
 ['sk','Spojená škola internátna, M. Urbana 160/45','Námestovo'],
 ['sk','Spojená škola Piešťany','Piešťany']
];
function countries(){
  return {lv:t('Latvia','Letonya'),tr:'Türkiye',pl:t('Poland','Polonya'),gr:t('Greece','Yunanistan'),sk:t('Slovakia','Slovakya')};
}
function samples(){
  return [
    [1,1,20,t('Painting our feelings','Duygularımızı boyuyoruz'),t('Paper, paints and wide brushes','Kâğıt, boya ve kalın fırçalar'),t('Choose a colour for how you feel today. Take turns adding a line to the same sheet. Follow a friend’s line or start a new one.','Bugünkü duygunu anlatan bir renk seç. Sırayla aynı kâğıda birer çizgi ekleyin. Bir arkadaşının çizgisini takip et ya da yeni bir çizgi başlat.'),t('Offer a sponge grip. Children can also point to a colour for a partner to paint.','Fırçaya sünger tutacak takın. Çocuk istediği rengi işaret edebilir, arkadaşı onun için boyayabilir.')],
    [2,2,30,t('A garden we grow together','Birlikte büyüttüğümüz bahçe'),t('A seedling, soil, a pot and water','Fide, toprak, saksı ve su'),t('Work in pairs. Fill a pot halfway, settle the seedling in the centre and water it. Sketch the leaves once a week.','İkişerli gruplar kurun. Saksıyı yarıya kadar doldurun, fideyi ortasına yerleştirip sulayın. Yaprakları her hafta çizin.'),t('Put the pot on a low table. Offer a scoop or gloves for anyone who prefers to avoid touching soil.','Saksıyı alçak bir masaya koyun. Toprağa dokunmak istemeyenler için kürek veya eldiven sunun.')],
    [3,0,15,t('Rainbow parachute games','Gökkuşağı paraşütü'),t('A play parachute and a soft ball','Oyun paraşütü ve yumuşak top'),t('Form a circle and hold the fabric together. Make small waves. Add a soft ball and try to roll it across to a friend.','Bir çember oluşturup kumaşı birlikte tutun. Küçük dalgalar yapın. Yumuşak topu kumaşın üzerinden bir arkadaşınıza yuvarlamayı deneyin.'),t('Play seated or standing. Use a coloured card to signal when to start and stop.','Oturarak veya ayakta oynayın. Başlama ve durma işaretleri için renkli kartlar kullanın.')],
    [2,3,10,t('A walk in search of green','Yeşilin peşinde'),t('Colour cards','Renk kartları'),t('Pick a green card. Look around the school garden together and find a leaf of a similar shade.','Yeşil bir kart seçin. Okul bahçesinde birlikte benzer tonda bir yaprak arayın.'),t('Offer a tray of leaves at a table for a seated version.','Oturarak katılmak isteyenler için masaya bir tepsi yaprak getirin.')],
    [1,4,15,t('Lines that follow music','Müziği izleyen çizgiler'),t('Music, brushes, paints and paper','Müzik, fırça, boya ve kâğıt'),t('Choose a familiar song. Move a brush across the paper with the beat. Swap colours when the rhythm changes.','Bir şarkı seçin. Ritme uyarak fırçayı kâğıt üzerinde gezdirin. Ritim değişince renk değiştirin.'),t('Show the beat with a hand gesture for a quiet version.','Sessiz bir uygulama için ritmi el hareketleriyle gösterin.')],
    [3,5,10,t('Pass the ball by colour','Renkten renge top oyunu'),t('A parachute and a foam ball','Paraşüt ve sünger top'),t('Choose a colour on the parachute. Tilt the fabric together until the ball reaches it. Let the next player choose.','Paraşüt üzerinde bir renk seçin. Top o renge gelene kadar kumaşı birlikte eğin. Sonraki rengi bir arkadaşınız seçsin.'),t('Use large symbols as well as colours to mark the target.','Hedefi belirlemek için renklerin yanında büyük simgeler kullanın.')]
  ];
}
const topics = () => [t('All','Tümü'),t('Arts','Sanat'),t('Outdoors','Doğa'),t('Sports','Spor')];
const types = ['all','art','leaf','ball'];
const minutes = n => n+t(' min',' dk');
function render(){
  document.documentElement.lang = tr?'tr':'en';
  document.title = `EmWeBe · ${clay?t('Find an activity','Etkinlik bul'):t('Every child belongs here','Burada her çocuğa yer var')}`;
  const pages = {home:t('Home','Ana sayfa'),project:t('Our project','Proje'),activities:t('Activities','Etkinlikler'),partners:t('Partners','Ortaklar'),resources:t('Resources','Kaynaklar')};
  $('header').innerHTML = `<a class="skip" href="#main">${t('Skip to content','İçeriğe geç')}</a><div class="wrap bar">${logo}
    <nav id="nav">${Object.entries(pages).map(([id,label])=>`<a href="#${id}">${label}</a>`).join('')}</nav>
    <div class="actions">
      <label class="language">${icon('globe')}<span>${tr?'TR':'EN'}</span>${icon('down')}
        <select id="language" aria-label="${t('Language','Dil')}"><option value="en" lang="en">English</option><option value="tr" lang="tr" ${tr?'selected':''}>Türkçe</option></select>
      </label>
      <button class="btn login">${icon('user')}<span>${t('Partner portal','Ortak paneli')}</span></button>
      <button id="menu" aria-controls="nav" aria-expanded="false" aria-label="${t('Menu','Menü')}">${icon('menu')}</button>
    </div></div>`;
  const title=t('Activities from our schools','Okullarımızdan etkinlikler');
  $('.intro').innerHTML = clay ? `
    <h1>${t('Find an activity<br>for <em>every child</em>','<em>Her çocuk</em> için<br>bir etkinlik bul')}</h1>
    <p>${t('Explore inclusive ideas for art, sport and outdoor learning from six European schools.','Altı Avrupa okulundan sanat, spor ve açık hava etkinlikleriyle herkesin katılımını destekleyin.')}</p>
    <form role="search">${icon('search')}<input type="search" id="search" aria-label="${t('Search activities','Etkinlik ara')}" placeholder="${t('Try painting, garden or ball…','Boya, bahçe veya top ara…')}"><button class="btn">${t('Search','Ara')}</button></form>` : `
    <h1>${t('Every child','Her çocuk')}<br><em>${t('belongs here.','buraya ait.')}${scribble}</em>${decoration}</h1>
    <p>${t('EmWeBe brings six schools across Europe together to support children with special educational needs through art, sport and outdoor learning.','EmWeBe, özel eğitim gereksinimi olan çocukları sanat, spor ve açık hava etkinlikleriyle desteklemek için Avrupa’daki altı okulu buluşturuyor.')}</p>
    <div class="cta"><a class="btn" href="#activities">${t('Explore activities','Etkinlikleri keşfet')}${icon('arrow')}</a><a class="more" href="#project">${icon('book')}${t('About the project','Proje hakkında')}</a></div>
    <a href="#partners" class="facts"><span>${Object.keys(countries()).map(flag).join('')}</span>${t('5 countries · 6 schools','5 ülke · 6 okul')} <b>Erasmus+</b></a>`;
  $('.tools').innerHTML = `<h2 id="activity-title">${clay?t('Activity library','Etkinlik arşivi'):title}</h2>
    <div class="filters" role="group" aria-label="${t('Filter by topic','Konuya göre filtrele')}">${topics().map((label,i)=>`<button data-topic="${i}" aria-pressed="${topic===i}">${icon(types[i])}${label}</button>`).join('')}</div>
    ${clay?`<select id="country" aria-label="${t('Filter by country','Ülkeye göre filtrele')}"><option value="">${t('All countries','Tüm ülkeler')}</option>${Object.entries(countries()).map(([id,name])=>`<option value="${id}">${name}</option>`).join('')}</select>`:''}`;
  $('.note').textContent=t('These sample activities and AI-generated images illustrate how schools could share their work.','Örnek etkinlikler ve yapay zekâ ile üretilen görseller okulların paylaşımlarını canlandırır.');
  $('#project').innerHTML=`<h2>${t('About EmWeBe','EmWeBe hakkında')}</h2><div><p>${t('How can a child join a painting activity without holding a brush? What makes a team game work for children who play seated? Teachers in five countries are exploring these questions together.','Bir çocuk fırça tutmadan resim etkinliğine nasıl katılabilir? Bir takım oyununu oturarak oynayan çocuklara nasıl uyarlayabiliriz? Beş ülkedeki öğretmenler birlikte bu sorulara yanıt arıyor.')}</p><p>${t('The EmWeBe Erasmus+ project aims to improve the wellbeing of students with special educational needs. Teachers will try activities in their classrooms, listen to students and share what works.','EmWeBe Erasmus+ projesi, özel eğitim gereksinimi olan öğrencilerin iyi oluşunu desteklemeyi amaçlıyor. Öğretmenler etkinlikleri sınıflarında deneyip öğrencileri dinleyecek, işe yarayan yöntemleri paylaşacak.')}</p><p class="small">Erasmus+ KA220-SCH · 2026–2029</p></div>`;
  $('#resources').innerHTML=`<div class="wrap split"><div><h2>${pages.resources}</h2><p>${t('Planned materials for teachers and families','Öğretmenler ve aileler için planlanan materyaller')}</p></div><div>${[
    [t('Teacher guidebook','Öğretmen kılavuzu'),t('Activity instructions, adaptations and ideas for inclusive lessons.','Etkinlik adımları, uyarlamalar ve kapsayıcı ders fikirleri.')],
    [t('36-hour teacher course','36 saatlik öğretmen eğitimi'),t('Training modules on wellbeing, creative expression and movement.','İyi oluş, yaratıcı ifade ve hareket üzerine eğitim modülleri.')],
    [t('Two Padlet collections','İki Padlet koleksiyonu'),t('Presentations, activity descriptions, photos and videos from partner schools.','Ortak okullardan sunumlar, etkinlik anlatımları, fotoğraf ve videolar.')],
    [t('Activities at home','Evde etkinlikler'),t('Simple routines that children and their families can try together.','Çocukların aileleriyle deneyebileceği basit günlük uygulamalar.')]
  ].map(([a,b])=>`<details><summary>${a}${icon('plus')}</summary><p>${b}</p></details>`).join('')}</div></div>`;
  $('#partners').innerHTML=`<h2>${t('Our partner schools','Ortak okullarımız')}</h2><ul>${schools.map(([id,name,city],i)=>`<li>${flag(id)}<div><strong>${countries()[id]} · ${city}</strong>${i===0?t(' (coordinator)',' (koordinatör)'):''}<br>${name}</div></li>`).join('')}</ul>`;
  $('footer').innerHTML=`<div class="wrap">${logo}<span lang="en">Empowering Schools to Promote SEN Students Wellbeing</span><a href="${clay?'index.html':'index-promax.html'}${tr?'#tr':''}">${clay?'Impeccable':'UI UX Pro Max'} ${icon('arrow')}</a></div>`;
  $('#language').onchange=e=>{tr=e.target.value==='tr';topic=0;render();$('#language').focus({preventScroll:true})};
  const menu=$('#menu');
  function toggle(open){menu.setAttribute('aria-expanded',open);$('#nav').classList.toggle('open',open);menu.innerHTML=icon(open?'close':'menu')}
  menu.onclick=()=>{const open=!$('#nav').classList.contains('open');toggle(open);if(open)$('#nav a').focus()};
  $('#nav').onclick=()=>toggle(false);
  document.onkeydown=e=>{if(e.key==='Escape' && $('#nav').classList.contains('open')){toggle(false);menu.focus()}};
  $('.login').onclick=portal;
  $('.filters').onclick=e=>{const b=e.target.closest('button');if(!b)return;topic=Number(b.dataset.topic);draw()};
  if(clay){
    $('form').onsubmit=e=>{e.preventDefault();draw();$('#activities').scrollIntoView()};
    $('#country').onchange=draw;
    $('#search').oninput=draw;
  }
  draw();
}

function photo(school){
  const i=[3,1,2,4,5,6][school];
  const labels=[t('A hand painting an orange line','Turuncu çizgi boyayan bir el'),t('Hands holding a seedling','Bir fideyi tutan eller'),t('A ball on a play parachute','Oyun paraşütünde bir top')];
  labels.push(t('A green card beside a leaf','Yaprak ve yeşil kart'),t('Headphones and painted lines','Kulaklık ve boyalı çizgiler'),t('A ball on a red stripe','Kırmızı şeritte bir top'));
  return `<div role="img" aria-label="${labels[i-1]}" class="photo pic${i}"></div>`;
}
function draw(){
  document.querySelectorAll('[data-topic]').forEach((b,i)=>b.setAttribute('aria-pressed',i===topic));
  const country=$('#country')?.value, normalize=s=>s.toLocaleLowerCase(tr?'tr':'en').normalize('NFD').replace(/\p{Diacritic}/gu,'');
  const term=normalize($('#search')?.value.trim() || '');
  const all=samples();
  const matches=all.filter(([type,school,,...info])=>{
    const id=schools[school][0];
    return (!topic || type===topic) && (!country || id===country) && normalize([topics()[type],countries()[id],...info].join(' ')).includes(term);
  });
  const n=matches.length;
  $('#results').innerHTML=n?`<span class="sr">${n} ${t('activities','etkinlik')}</span>`:`<p>${t('No activities found. Try a different word or topic.','Etkinlik bulunamadı. Başka bir sözcük veya konu deneyin.')}</p><button class="btn" id="reset">${t('Clear filters','Filtreleri temizle')}</button>`;
  if(!n)$('#reset').onclick=()=>{topic=0;$('#search').value='';$('#country').value='';draw();$('#search').focus()};
  $('.cards').innerHTML=matches.map(row=>{
    const [type,school,duration,name]=row, id=schools[school][0];
    return `<article>${photo(school)}<div class="caption"><div class="meta">${flag(id)}${countries()[id]}<span>${icon('clock')}${minutes(duration)}</span></div>
      <h3><button data-item="${all.indexOf(row)}">${name}${icon('arrow')}</button></h3></div></article>`;
  }).join('');
  $('.cards').onclick=e=>{const b=e.target.closest('button');if(b)readActivity(all[Number(b.dataset.item)])};
}
function show(title,content){
  dialog.innerHTML=`<button class="close" aria-label="${t('Close','Kapat')}">${icon('close')}</button><h2 id="dialogTitle" tabindex="-1">${title}</h2>${content}`;
  $('.close').onclick=()=>dialog.close();
  if(!dialog.open)dialog.showModal();
  $('#dialogTitle').focus();
  dialog.scrollTop=0;
}
function readActivity([type,school,duration,name,materials,steps,adapt]){
  show(name,`<p class="small">${t('Example','Örnek')} · ${schools[school][2]} · ${minutes(duration)}</p>${photo(school)}
    <h3>${t('What you need','Malzemeler')}</h3><p>${materials}</p>
    <h3>${t('How to play','Uygulama')}</h3><p>${steps}</p>
    <h3>${t('Ways to take part','Katılımı kolaylaştırın')}</h3><p>${adapt}</p>
    <button class="btn" id="print">${icon('print')}${t('Print activity','Etkinliği yazdır')}</button>`);
  $('#print').onclick=()=>window.print();
}
function portal(){
  show(t('New activity','Yeni etkinlik'),`<p class="small">${t('Partner preview · Nothing is uploaded or saved. Use sample files only.','Ortak paneli önizlemesi · Yükleme ve kayıt yapılmaz. Yalnız örnek dosya kullanın.')}</p>
    <form id="editor">
      <label>${t('Activity title','Etkinlik başlığı')}<input required maxlength="110" name="title"></label>
      <label>${t('Topic','Konu')}<select name="topic">${topics().slice(1).map(x=>`<option>${x}</option>`).join('')}</select></label>
      <label>${t('What did your class do?','Sınıfta neler yaptınız?')}<textarea rows="3" required name="body"></textarea></label>
      <label>${t('Photos or videos','Fotoğraf veya video')}<input type="file" multiple accept="image/*,video/*" name="files"></label>
      <label>${t('YouTube link','YouTube bağlantısı')}<input name="link" type="url" placeholder="https://youtu.be/…"></label>
      <button class="btn">${t('Preview submission','Gönderiyi önizle')}${icon('arrow')}</button>
    </form>`);
  const form=$('#editor'), url=form.elements.link;
  url.oninput=()=>url.setCustomValidity('');
  form.onsubmit=e=>{
    e.preventDefault();
    if(url.value && !/^https:\/\/(?:(?:www\.|m\.)?youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/)|youtu\.be\/)[\w-]{11}(?:[?&#].*)?$/i.test(url.value)){
      url.setCustomValidity(t('Enter a YouTube video link.','Bir YouTube video bağlantısı girin.'));
      return url.reportValidity();
    }
    const data=new FormData(form);
    form.hidden=true;
    dialog.insertAdjacentHTML('beforeend',`<section id="preview"><h3></h3><p></p><p class="small"></p><button class="btn" id="send">${t('Send for review (demo)','İncelemeye gönder (demo)')}</button> <button class="more" id="back">${t('Edit','Düzenle')}</button></section>`);
    $('#preview h3').textContent=data.get('title');
    $('#preview p').textContent=data.get('body');
    $('#preview .small').textContent=[data.get('topic'),...Array.from(form.elements.files.files,f=>f.name),url.value].filter(Boolean).join(' · ');
    $('#back').onclick=()=>{$('#preview').remove();form.hidden=false;form.elements.title.focus()};
    $('#send').onclick=()=>show(t('Pending review','İnceleme bekliyor'),`<p>${t('In the live portal an administrator can edit, request changes or publish. This demo did not send any data.','Canlı panelde yönetici düzenleyebilir, düzeltme isteyebilir veya yayımlayabilir. Bu örnekte veri gönderilmedi.')}</p>`);
    $('#send').focus();
  };
}
dialog.onclose=()=>dialog.replaceChildren();
render();
if(location.hash && location.hash!=='#tr') document.getElementById(location.hash.slice(1))?.scrollIntoView();

