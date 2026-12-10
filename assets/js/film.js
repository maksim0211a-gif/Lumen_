/* film.js — только для страницы фильма */

/* Карусель актёров */
(function () {
  const trek = document.querySelector('.aktory-trek');
  const str = document.querySelector('#aktory .strelki');
  if (!trek || !str) return;
  str.querySelector('.vpered').onclick = () => trek.scrollBy({ left: 440, behavior: 'smooth' });
  str.querySelector('.nazad').onclick = () => trek.scrollBy({ left: -440, behavior: 'smooth' });
})();