/* kabinet.js — только для кабинета */

/* Разделы */
(function () {
  const knopki = document.querySelectorAll('.razdel-knopka');
  const paneli = document.querySelectorAll('.razdel-panel');
  if (!knopki.length) return;
  knopki.forEach(btn => {
    btn.onclick = () => {
      const r = btn.dataset.razdel;
      knopki.forEach(b => b.classList.toggle('active', b === btn));
      paneli.forEach(p => p.classList.toggle('active', p.dataset.panel === r));
    };
  });
})();

/* Полоски истории */
document.querySelectorAll('.zapis-zapolnenie').forEach(el => {
  requestAnimationFrame(() => { el.style.width = (el.dataset.w || 0) + '%'; });
});

/* Удаление из избранного */
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.knopka-serdce');
  if (!btn) return;
  e.preventDefault(); e.stopPropagation();
  const id = btn.dataset.filmId;
  if (!id) return;
  try {
    const res = await fetch('favorites.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
      body: 'action=toggle&film_id=' + encodeURIComponent(id)
    });
    if (res.status === 401) { window.location.href = 'auth.php'; return; }
    const data = await res.json();
    if (data.ok && !data.active) {
      const card = btn.closest('.kartochka');
      if (card) card.remove();
      const sch = document.querySelector('.razdel-knopka[data-razdel="izbrannoe"] .schet');
      if (sch) sch.textContent = Math.max(0, parseInt(sch.textContent, 10) - 1);
    }
  } catch {}
});