/* ============================================================
   LUMEN · script-global.js
   Полоса прокрутки, живой поиск, избранное — общие для всех.
   ============================================================ */

/* --- Полоса прокрутки под шапкой --- */
(function () {
  const sp = document.querySelector('.skroll-polosa');
  if (!sp) return;
  window.addEventListener('scroll', () => {
    const v = document.documentElement.scrollHeight - window.innerHeight;
    const p = v > 0 ? (window.scrollY / v) * 100 : 0;
    sp.style.width = (window.scrollY > 0 ? Math.max(p, 1) : 0) + '%';
  });
})();

/* --- Избранное (toggle через favorites.php) --- */
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.knopka-izbr, [data-fav-id]');
  if (!btn) return;
  e.preventDefault();
  e.stopPropagation();
  const id = btn.dataset.filmId || btn.dataset.favId;
  if (!id) return;
  try {
    const res = await fetch('favorites.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
      body: 'action=toggle&film_id=' + encodeURIComponent(id)
    });
    if (res.status === 401) {
      window.location.href = 'auth.php';
      return;
    }
    const data = await res.json();
    if (!data.ok) return;
    btn.classList.toggle('aktiv', !!data.active);
    const p = btn.querySelector('p');
    if (p && btn.dataset.favId) {
      p.textContent = data.active ? 'В списке ✓' : 'В мой список';
    }
  } catch (err) { /* тихо */ }
});

/* --- Живой поиск --- */
(function () {
  const inputPoisk = document.getElementById('poisk-input');
  if (!inputPoisk) return;

  let overlay = null;
  let lastQ = '';
  let timer = null;

  function fmtDur(m) {
    const h = Math.floor(m / 60), mm = m % 60;
    if (h && mm) return `${h} ч ${mm} мин`;
    if (h) return `${h} ч`;
    return `${mm} мин`;
  }
  function pluralForm(n, o, f, m) {
    const a = Math.abs(n) % 100, b = a % 10;
    if (a > 10 && a < 20) return m;
    if (b > 1 && b < 5) return f;
    if (b === 1) return o;
    return m;
  }
  function cardMeta(f) {
    if (Number(f.is_series) === 1) {
      if (Number(f.season_count) > 1) return `${f.season_count} ${pluralForm(f.season_count, 'сезон', 'сезона', 'сезонов')}`;
      if (Number(f.episode_count) > 0) return `${f.episode_count} ${pluralForm(f.episode_count, 'серия', 'серии', 'серий')}`;
      return 'Нет серий';
    }
    return fmtDur(Number(f.duration));
  }
  function cls(g) {
    const m = {
      'Драма':'fon-drama', 'Комедия':'fon-komediya', 'Ужасы':'fon-uzhasy',
      'Боевик':'fon-boevik', 'Фантастика':'fon-fantastika', 'Аниме':'fon-anime'
    };
    return m[g] || 'fon-triller';
  }
  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }
  function renderSearchCard(f) {
    const href = (Number(f.is_series) === 1 ? 'serial.php' : 'film.php') + '?id=' + Number(f.id);
    const poster = `assets/img/poster/${Number(f.is_series) === 1 ? 2 : 1}-${f.id}.jpg`;
    return `
      <div class="kartochka-poisk">
        <a class="kartochka-ssylka" href="${href}">
          <div class="poster ${cls(f.genre)}">
            <div class="foto-mesto"><img class="foto" src="${poster}" alt="${esc(f.title)}" loading="lazy" onerror="this.remove()"></div>
            <p class="reitings s-metka t-14 w-700"><span class="zvezda">★</span> ${Number(f.rating_lumen).toFixed(1)}</p>
            <p class="vod-znak s-metka t-12">LUMEN</p>
            <div class="poster-podpis"><p class="s-metka t-14 c-belyy">${esc(f.genre)} · ${f.year}</p></div>
          </div>
          <div class="podpis">
            <p class="nazvanie s-zagolovok t-24 w-700">${esc(f.title)}</p>
            <p class="s-tekst t-14 c-tuskly">${esc((f.description || '').substring(0, 120))}...</p>
            <div class="meta"><p class="s-metka t-12 c-siniy">${cardMeta(f)}</p><p class="s-metka t-12 c-tuskly">${esc(f.age_rating)}</p></div>
          </div>
        </a>
        <button class="knopka-izbr" data-film-id="${f.id}" title="В избранное"><svg class="ikonka"><use href="#ikon-serdce"/></svg></button>
      </div>`;
  }
  function zakr() {
    if (overlay) { overlay.remove(); overlay = null; }
    document.body.classList.remove('blokirovka');
    lastQ = '';
  }
  async function otk(q) {
    if (lastQ === q && overlay) return;
    lastQ = q;
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.className = 'poisk-overlay';
      overlay.innerHTML = '<div class="poisk-rez"><h2 class="s-zagolovok t-32 w-700 c-chernila">Результаты поиска</h2><div class="poisk-setka"></div><p class="net-rezultatov s-tekst t-20" hidden>Ничего не найдено.</p></div>';
      overlay.addEventListener('click', e => { if (e.target === overlay) zakr(); });
      document.body.appendChild(overlay);
    }
    document.body.classList.add('blokirovka');
    const setka = overlay.querySelector('.poisk-setka');
    const net = overlay.querySelector('.net-rezultatov');
    setka.innerHTML = '<p class="s-tekst t-16 c-sepia">Поиск…</p>';
    try {
      const r = await fetch('search.php?q=' + encodeURIComponent(q));
      const d = await r.json();
      if (!d.items || !d.items.length) { setka.innerHTML = ''; net.hidden = false; }
      else { net.hidden = true; setka.innerHTML = d.items.map(renderSearchCard).join(''); }
    } catch { setka.innerHTML = ''; net.hidden = false; }
  }
  inputPoisk.addEventListener('input', e => {
    const q = e.target.value.trim();
    clearTimeout(timer);
    if (q.length < 2) { zakr(); return; }
    timer = setTimeout(() => otk(q), 220);
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && overlay) { zakr(); inputPoisk.value = ''; }
  });
})();