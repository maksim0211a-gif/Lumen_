/* --- Баннер-карусель --- */
(function () {
  const slaidy = Array.from(document.querySelectorAll('.slaid'));
  const bannerOkno = document.querySelector('.banner-okno');
  const zvuk = document.querySelector('.zvuk');
  if (!slaidy.length || !bannerOkno || !zvuk) return;

  let nomerLista = 0;
  let taimer;

  function upravlyatTreilerom() {
    slaidy.forEach(s => { const v = s.querySelector('.video'); if (v) v.pause(); });
    const tek = slaidy[nomerLista]?.querySelector('.video');
    if (!tek || !tek.getAttribute('src')) return;
    tek.muted = !zvuk.classList.contains('vkl');
    tek.play().catch(() => {});
  }
  function pokazatSlaid(nomer) {
    slaidy[nomerLista].classList.remove('active');
    nomerLista = (nomer + slaidy.length) % slaidy.length;
    slaidy[nomerLista].classList.add('active');
    upravlyatTreilerom();
  }
  function zapustit() { taimer = setInterval(() => pokazatSlaid(nomerLista + 1), 8000); }
  function ostanovit() { clearInterval(taimer); }

  document.querySelector('.baner-pult .vpered').onclick = () => { pokazatSlaid(nomerLista + 1); ostanovit(); zapustit(); };
  document.querySelector('.baner-pult .nazad').onclick = () => { pokazatSlaid(nomerLista - 1); ostanovit(); zapustit(); };
  bannerOkno.onmouseenter = ostanovit;
  bannerOkno.onmouseleave = zapustit;
  zvuk.onclick = () => { zvuk.classList.toggle('vkl'); upravlyatTreilerom(); };
  zapustit();
})();

/* --- Карусель новинок --- */
(function () {
  const trek = document.querySelector('.trek');
  const progress = document.querySelector('.progress');
  const vpered = document.querySelector('.strelki .vpered');
  const nazad = document.querySelector('.strelki .nazad');
  if (!trek || !progress || !vpered || !nazad) return;

  vpered.onclick = () => trek.scrollBy({ left: 304, behavior: 'smooth' });
  nazad.onclick = () => trek.scrollBy({ left: -304, behavior: 'smooth' });
  trek.onscroll = () => {
    const max = trek.scrollWidth - trek.clientWidth;
    if (max > 0) progress.style.width = (15 + 85 * (trek.scrollLeft / max)) + '%';
  };
})();

/* --- Фильтр по жанрам --- */
(function () {
  const chipy = document.querySelectorAll('.chip');
  const kartochki = Array.from(document.querySelectorAll('.setka .kartochka'));
  const netNichego = document.querySelector('.net-nichego');
  if (!chipy.length) return;

  const LIMIT_BEZ_FILTRA = 2;
  const LIMIT_PO_ZHANRU = 12;

  function primenitFiltr(zhanr = null) {
    const schet = {};
    let pokazano = 0;
    kartochki.forEach(k => {
      const key = k.dataset.zhanr;
      schet[key] = schet[key] || 0;
      let pokazat = false;
      if (zhanr === null) pokazat = schet[key] < LIMIT_BEZ_FILTRA;
      else if (key === zhanr) { pokazat = pokazano < LIMIT_PO_ZHANRU; if (pokazat) pokazano++; }
      schet[key]++;
      k.hidden = !pokazat;
    });
    netNichego.hidden = kartochki.some(k => !k.hidden);
  }
  primenitFiltr();
  chipy.forEach(chip => {
    chip.onclick = (e) => {
      e.preventDefault();
      const zhanr = chip.dataset.zhanr;
      const byl = chip.classList.contains('active');
      chipy.forEach(c => c.classList.remove('active'));
      if (byl) primenitFiltr();
      else { chip.classList.add('active'); primenitFiltr(zhanr); }
    };
  });
})();

/* film.js — только для страницы фильма */

/* Карусель актёров */
(function () {
  const trek = document.querySelector('.aktory-trek');
  const str = document.querySelector('#aktory .strelki');
  if (!trek || !str) return;
  str.querySelector('.vpered').onclick = () => trek.scrollBy({ left: 440, behavior: 'smooth' });
  str.querySelector('.nazad').onclick = () => trek.scrollBy({ left: -440, behavior: 'smooth' });
})();