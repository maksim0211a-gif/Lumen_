/* oplata.js — только для страницы оплаты */

(function () {
  const nomerZakaza = document.getElementById('nomerZakaza');
  const tarifKnopki = document.querySelectorAll('.oplata-tarif');
  const sposobKnopki = document.querySelectorAll('.sposob-knopka');
  const koshelekPlitki = document.querySelectorAll('.koshelek-plitka');
  const formaOplaty = document.getElementById('formaOplaty');
  const knopkaOplatit = document.getElementById('knopkaOplatit');
  const besplatnoZametka = document.getElementById('besplatnoZametka');
  const sposobSpisok = document.getElementById('sposoby');
  const poleKarta = document.getElementById('poleKarta');
  const poleSbp = document.getElementById('poleSbp');
  const poleKoshelek = document.getElementById('poleKoshelek');
  const kvadHolst = document.getElementById('kvadHolst');
  const svodkaNazvanie = document.getElementById('svodkaNazvanie');
  const svodkaTsena = document.getElementById('svodkaTsena');
  const svodkaOpisanie = document.getElementById('svodkaOpisanie');
  const svodkaVozmozhnosti = document.getElementById('svodkaVozmozhnosti');
  const svodkaTarif = document.getElementById('svodkaTarif');
  const svodkaSposob = document.getElementById('svodkaSposob');
  const svodkaItog = document.getElementById('svodkaItog');
  const tarifInput = document.getElementById('tarifInput');

  if (!formaOplaty) return;

  const TARIFY = {
    bazovyy:  { nazvanie: 'Базовый',  tsena: 0,   platnyy: false, opisanie: 'Каталог с рекламой, качество до 720p, одно устройство.', vozmozhnosti: [{tekst:'Каталог фильмов и сериалов',est:true},{tekst:'Качество до 720p',est:true},{tekst:'Одно устройство',est:true},{tekst:'Без рекламы',est:false},{tekst:'Офлайн-просмотр',est:false}] },
    standart: { nazvanie: 'Стандарт', tsena: 399, platnyy: true,  opisanie: 'Весь каталог и новинки, 1080p, два устройства, без рекламы.', vozmozhnosti: [{tekst:'Весь каталог и новинки',est:true},{tekst:'Качество до 1080p',est:true},{tekst:'Два устройства',est:true},{tekst:'Без рекламы',est:true},{tekst:'Офлайн-просмотр',est:false}] },
    premium:  { nazvanie: 'Премиум',  tsena: 699, platnyy: true,  opisanie: '4K HDR, четыре устройства, офлайн-просмотр и ранний доступ к премьерам.', vozmozhnosti: [{tekst:'Всё из тарифа «Стандарт»',est:true},{tekst:'Качество до 4K HDR',est:true},{tekst:'Четыре устройства',est:true},{tekst:'Без рекламы',est:true},{tekst:'Офлайн-просмотр',est:true}] }
  };
  const SPOSOBY = { karta: 'Банковская карта', sbp: 'Система быстрых платежей', koshelek: 'Электронный кошелёк' };

  let vybrannyyTarif = 'standart';
  let vybrannyySposob = 'karta';
  let nomerZakazaTekushchiy = 'LUMEN-' + Math.floor(1000 + Math.random() * 9000);

  function dengi(chislo) {
    return chislo === 0 ? '0 ₽' : String(chislo).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₽';
  }
  function drobimStroku(stroka) {
    let k = 2166136261 >>> 0;
    for (let i = 0; i < stroka.length; i++) { k ^= stroka.charCodeAt(i); k = Math.imul(k, 16777619) >>> 0; }
    return k >>> 0;
  }
  function generatorSluchaynyh(sid) {
    return function () {
      sid |= 0; sid = sid + 0x6D2B79F5 | 0;
      let z = Math.imul(sid ^ sid >>> 15, 1 | sid);
      z = z + Math.imul(z ^ z >>> 7, 61 | z) ^ z;
      return ((z ^ z >>> 14) >>> 0) / 4294967296;
    };
  }
  function risovatKvad(sid) {
    if (!kvadHolst) return;
    const razmer = kvadHolst.width;
    const yacheek = 25;
    const shag = razmer / yacheek;
    const kt = kvadHolst.getContext('2d');
    const sl = generatorSluchaynyh(drobimStroku(sid));
    kt.fillStyle = '#f7f2e4'; kt.fillRect(0, 0, razmer, razmer);
    kt.fillStyle = '#2b211a';
    function ugolok(sx, sy) {
      for (let y = 0; y < 7; y++) for (let x = 0; x < 7; x++) {
        const kray = (x === 0 || x === 6 || y === 0 || y === 6);
        const yadro = (x >= 2 && x <= 4 && y >= 2 && y <= 4);
        if (kray || yadro) kt.fillRect((sx + x) * shag, (sy + y) * shag, shag, shag);
      }
    }
    function vUgolke(x, y) { return (x < 8 && y < 8) || (x > yacheek - 9 && y < 8) || (x < 8 && y > yacheek - 9); }
    for (let y = 0; y < yacheek; y++) for (let x = 0; x < yacheek; x++) {
      if (vUgolke(x, y)) continue;
      if (x === 6 || y === 6) { if ((x + y) % 2 === 0) kt.fillRect(x * shag, y * shag, shag, shag); continue; }
      if (sl() < 0.47) kt.fillRect(x * shag, y * shag, shag, shag);
    }
    ugolok(0, 0); ugolok(yacheek - 7, 0); ugolok(0, yacheek - 7);
    const tx = yacheek - 9, ty = yacheek - 9;
    for (let y = 0; y < 5; y++) for (let x = 0; x < 5; x++) {
      const kray = (x === 0 || x === 4 || y === 0 || y === 4);
      const yadro = (x === 2 && y === 2);
      if (kray || yadro) kt.fillRect((tx + x) * shag, (ty + y) * shag, shag, shag);
    }
  }
  function obnovitKvad() {
    const t = TARIFY[vybrannyyTarif];
    risovatKvad(vybrannyyTarif + nomerZakazaTekushchiy + t.tsena);
  }
  function otobrazitSvodku() {
    const t = TARIFY[vybrannyyTarif];
    svodkaNazvanie.textContent = t.nazvanie;
    svodkaTsena.textContent = dengi(t.tsena);
    svodkaOpisanie.textContent = t.opisanie;
    svodkaTarif.textContent = t.nazvanie;
    svodkaItog.textContent = dengi(t.tsena);
    svodkaSposob.textContent = SPOSOBY[vybrannyySposob];
    nomerZakaza.textContent = 'Заказ ' + nomerZakazaTekushchiy;
    knopkaOplatit.querySelector('p').textContent = 'Оплатить ' + dengi(t.tsena);
    svodkaVozmozhnosti.innerHTML = '';
    t.vozmozhnosti.forEach(p => {
      const s = document.createElement('div');
      s.className = 'svodka-punkt' + (p.est ? '' : ' net');
      s.innerHTML = '<svg class="ikonka"><use href="#' + (p.est ? 'ikon-galochka' : 'ikon-krest') + '"/></svg><p class="s-tekst t-14 c-sepia">' + p.tekst + '</p>';
      svodkaVozmozhnosti.appendChild(s);
    });
    if (t.platnyy) {
      formaOplaty.hidden = false;
      besplatnoZametka.hidden = true;
      sposobSpisok.style.display = '';
    } else {
      formaOplaty.hidden = true;
      besplatnoZametka.hidden = false;
      sposobSpisok.style.display = 'none';
    }
    if (tarifInput) tarifInput.value = vybrannyyTarif;
    pokazatPolyaSposoba();
    if (vybrannyySposob === 'sbp') obnovitKvad();
  }
  function pokazatPolyaSposoba() {
    poleKarta.hidden = vybrannyySposob !== 'karta';
    poleSbp.hidden = vybrannyySposob !== 'sbp';
    poleKoshelek.hidden = vybrannyySposob !== 'koshelek';
  }
  function vybratTarif(kod) {
    if (!TARIFY[kod]) kod = 'standart';
    vybrannyyTarif = kod;
    nomerZakazaTekushchiy = 'LUMEN-' + Math.floor(1000 + Math.random() * 9000);
    tarifKnopki.forEach(k => k.classList.toggle('vybran', k.dataset.tarif === vybrannyyTarif));
    ubratOshibki();
    otobrazitSvodku();
  }
  function vybratSposob(kod) {
    vybrannyySposob = kod;
    sposobKnopki.forEach(k => k.classList.toggle('active', k.dataset.sposob === vybrannyySposob));
    svodkaSposob.textContent = SPOSOBY[vybrannyySposob];
    ubratOshibki();
    pokazatPolyaSposoba();
    if (kod === 'sbp') obnovitKvad();
  }
  tarifKnopki.forEach(k => k.onclick = () => vybratTarif(k.dataset.tarif));
  sposobKnopki.forEach(k => k.onclick = () => vybratSposob(k.dataset.sposob));
  koshelekPlitki.forEach(k => k.onclick = () => {
    koshelekPlitki.forEach(p => p.classList.toggle('active', p === k));
  });

  const shablonPochty = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  const shablonNomer = /^[\d+()\-\s]{10,}$/;
  function polePoImeni(imya) { return document.querySelector('.pole[data-pole="' + imya + '"]'); }
  function pokazatOshibku(imya, tekst) {
    const pole = polePoImeni(imya);
    if (!pole) return;
    pole.classList.toggle('pole-oshibka', !!tekst);
    const p = pole.querySelector('.pole-podskazka p');
    if (p) p.textContent = tekst || '';
  }
  function ubratOshibki() {
    document.querySelectorAll('.pole-oshibka').forEach(pole => {
      pole.classList.remove('pole-oshibka');
      const p = pole.querySelector('.pole-podskazka p');
      if (p) p.textContent = '';
    });
  }
  function znachenie(imya) { const v = document.querySelector('[name="' + imya + '"]'); return v ? v.value.trim() : ''; }
  function tolkoCifry(s) { return String(s).replace(/\D/g, ''); }
  function proverkaLuna(nomer) {
    let s = 0, ch = false;
    for (let i = nomer.length - 1; i >= 0; i--) {
      let c = parseInt(nomer.charAt(i), 10);
      if (ch) { c *= 2; if (c > 9) c -= 9; }
      s += c; ch = !ch;
    }
    return s % 10 === 0;
  }
  function proverkaSroka(str) {
    const m = str.match(/^(\d{2})\/(\d{2})$/);
    if (!m) return false;
    const mes = parseInt(m[1], 10), god = parseInt(m[2], 10);
    if (mes < 1 || mes > 12) return false;
    return new Date(2000 + god, mes, 0, 23, 59, 59) >= new Date();
  }
  function proveritFormu() {
    let ok = true;
    if (!TARIFY[vybrannyyTarif].platnyy) return true;
    if (vybrannyySposob === 'karta') {
      const k = tolkoCifry(znachenie('kartanomer'));
      if (k.length !== 16) { pokazatOshibku('kartanomer', 'Введите 16 цифр'); ok = false; }
      else if (!proverkaLuna(k)) { pokazatOshibku('kartanomer', 'Номер не проходит проверку'); ok = false; }
      else pokazatOshibku('kartanomer', '');
      if (!proverkaSroka(znachenie('srok'))) { pokazatOshibku('srok', 'Срок в виде ММ/ГГ'); ok = false; }
      else pokazatOshibku('srok', '');
      const cvc = tolkoCifry(znachenie('cvc'));
      if (cvc.length < 3 || cvc.length > 4) { pokazatOshibku('cvc', 'CVC — 3 или 4 цифры'); ok = false; }
      else pokazatOshibku('cvc', '');
    }
    if (vybrannyySposob === 'koshelek') {
      const v = znachenie('koshelknomer');
      const podh = shablonPochty.test(v) || (shablonNomer.test(v) && tolkoCifry(v).length >= 10);
      if (!podh) { pokazatOshibku('koshelknomer', 'Укажите почту или номер'); ok = false; }
      else pokazatOshibku('koshelknomer', '');
    }
    const po = znachenie('pochta');
    if (po && !shablonPochty.test(po)) { pokazatOshibku('pochta', 'Некорректная почта'); ok = false; }
    else pokazatOshibku('pochta', '');
    const so = document.querySelector('[name="soglasie"]');
    if (!so.checked) { pokazatOshibku('soglasie', 'Нужно согласие'); ok = false; }
    else pokazatOshibku('soglasie', '');
    return ok;
  }
  document.querySelector('[name="kartanomer"]').addEventListener('input', e => {
    const t = tolkoCifry(e.target.value).slice(0, 16);
    e.target.value = t.replace(/(.{4})/g, '$1 ').trim();
  });
  document.querySelector('[name="srok"]').addEventListener('input', e => {
    const t = tolkoCifry(e.target.value).slice(0, 4);
    e.target.value = t.length > 2 ? t.slice(0, 2) + '/' + t.slice(2) : t;
  });
  formaOplaty.addEventListener('input', e => {
    const pole = e.target.closest('.pole');
    if (!pole) return;
    pole.classList.remove('pole-oshibka');
    const p = pole.querySelector('.pole-podskazka p');
    if (p) p.textContent = '';
  });

  formaOplaty.addEventListener('submit', e => {
    if (!proveritFormu()) {
      e.preventDefault();
      return;
    }
    // Не отключаем кнопку, чтобы do_pay ушёл в POST.
    if (knopkaOplatit) {
      const p = knopkaOplatit.querySelector('p');
      if (p) p.textContent = 'Обработка…';
    }
  });

  (function zapustit() {
    const p = new URLSearchParams(location.search);
    const kod = p.get('tarif');
    vybratTarif(kod && TARIFY[kod] ? kod : 'standart');
  })();
})();