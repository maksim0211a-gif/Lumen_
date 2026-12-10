/* serial.js — только для страницы сериала */

/* Сезоны */
(function () {
  const vkladki = document.querySelectorAll('.sezon-vkladka');
  const paneli = document.querySelectorAll('.sezon-panel');
  if (!vkladki.length) return;
  vkladki.forEach(v => {
    v.onclick = () => {
      const n = v.dataset.sezon;
      vkladki.forEach(x => x.classList.toggle('active', x === v));
      paneli.forEach(p => { p.hidden = p.dataset.panel !== n; });
    };
  });
})();

/* Карусель актёров */
(function () {
  const trek = document.querySelector('.aktory-trek');
  const str = document.querySelector('#aktory .strelki');
  if (!trek || !str) return;
  str.querySelector('.vpered').onclick = () => trek.scrollBy({ left: 440, behavior: 'smooth' });
  str.querySelector('.nazad').onclick = () => trek.scrollBy({ left: -440, behavior: 'smooth' });
})();