<?php
require __DIR__ . '/db.php';

if (!is_logged_in()) {
    header('Location: auth.php?mode=login');
    exit;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$u = current_user();
$uid = (int)$u['id'];
$currentTarif = $u['tarif'] ?? 'bazovyy';

$tarifs = [
    'bazovyy'  => [
        'name'  => 'Базовый',  
        'price' => 0,   
        'desc'  => 'Каталог с рекламой, качество до 720p, одно устройство.',
        'feats' => ['Просмотр на 1 устройстве', 'HD качество', 'Без скачивания'],
        'est'   => [true, true, false]
    ],
    'standart' => [
        'name'  => 'Стандарт', 
        'price' => 399, 
        'desc'  => 'Весь каталог и новинки, 1080p, два устройства, без рекламы.',
        'feats' => ['Просмотр на 2 устройствах', 'Full HD', 'Скачивание на 1 устройство'],
        'est'   => [true, true, true]
    ],
    'premium'  => [
        'name'  => 'Премиум',  
        'price' => 699, 
        'desc'  => '4K HDR, четыре устройства, офлайн-просмотр и ранний доступ.',
        'feats' => ['Просмотр на 4 устройствах', '4K HDR и Dolby Atmos', 'Скачивание без ограничений'],
        'est'   => [true, true, true]
    ],
];

$error = '';
$selected = $_POST['tarif'] ?? $_GET['tarif'] ?? 'standart';
if (!isset($tarifs[$selected])) $selected = 'standart';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_pay'])) {
    $newTarif = (string)($_POST['tarif'] ?? '');
    
    if (!isset($tarifs[$newTarif])) {
        $error = 'Неизвестный тариф.';
    } elseif ($newTarif === $currentTarif) {
        $error = 'Этот тариф уже активен.';
    } else {
        $upd = $pdo->prepare('UPDATE users SET tarif = ? WHERE id = ?');
        $upd->execute([$newTarif, $uid]);
        $_SESSION['user']['tarif'] = $newTarif;
        header('Location: kabinet.php?paid=' . urlencode($newTarif));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LUMEN — оплата подписки</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/alegreya/cyrillic-400.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/alegreya/cyrillic-700.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/alegreya/cyrillic-400-italic.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/alegreya/latin-400.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/alegreya/latin-700.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/archivo/cyrillic-400.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/archivo/cyrillic-500.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/archivo/cyrillic-700.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/archivo/latin-400.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/archivo/latin-500.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/archivo/latin-700.css">
<link rel="stylesheet" href="assets/css/main.css">
<link rel="stylesheet" href="assets/css/oplata.css">
</head>
<body>

<?php include __DIR__ . '/icons.php'; ?>
<?php include __DIR__ . '/header.php'; ?>

<main>
  <section class="oplata-section-kroshki">
    <div class="container">
      <div class="kroshki">
        <a href="index.php"><p class="s-metka t-16 c-tuskly">Главная</p></a>
        <p class="razdelitel s-metka t-14">◆</p>
        <a href="kabinet.php"><p class="s-metka t-16 c-tuskly">Личный кабинет</p></a>
        <p class="razdelitel s-metka t-14">◆</p>
        <p class="s-metka t-16 c-chernila w-700">Оплата подписки</p>
      </div>
    </div>
  </section>

  <section id="oplata">
    <div class="container">
      <div class="verh">
        <div class="verh-tekst">
          <p class="s-metka t-14 c-surik">Лист 1 · касса редакции</p>
          <p class="s-zagolovok t-48 w-700">Оплата <span class="c-surik">подписки</span></p>
        </div>
        <p class="s-metka t-14 c-sepia" id="nomerZakaza">Заказ LUMEN-0000</p>
      </div>

      <?php if ($error): ?>
        <div class="soobshchenie soobshchenie-oshibka" ><p class="s-metka t-14"><?= e($error) ?></p></div>
      <?php endif; ?>

      <form id="formaOplaty" method="post" novalidate>
        <input type="hidden" name="do_pay" value="1">
        <input type="hidden" name="tarif" id="tarifInput" value="<?= e($selected) ?>">

        <div class="oplata-tarify" id="oplataTarify">
          <?php foreach ($tarifs as $key => $t): ?>
          <div class="oplata-tarif <?= $key === $selected ? 'vybran' : '' ?>" data-tarif="<?= e($key) ?>">
            <p class="nazvanie s-zagolovok t-32 w-700"><?= e($t['name']) ?></p>
            <p class="tsena"><span class="znachenie s-zagolovok t-48 w-700"><?= (int)$t['price'] ?> ₽</span><span class="s-metka t-14 c-tuskly">/ мес</span></p>
            <p class="opisanie s-tekst t-14 c-sepia"><?= e($t['desc']) ?></p>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="oplata-razmetka">
          <div>
            <div class="plita">
              <!-- Блок оплаты для платных тарифов -->
              <div id="blokOplaty" style="<?= $selected === 'bazovyy' ? 'display:none' : '' ?>;">
                <div class="plita-zagolovok">
                  <p class="s-zagolovok t-32 w-700">Способ <span class="c-surik">оплаты</span></p>
                  <p class="s-tekst t-14 c-sepia">Данные идут по защищённому соединению.</p>
                </div>

                <div class="sposoby" id="sposoby">
                  <button class="sposob-knopka active" type="button" data-sposob="karta">
                    <svg class="ikonka"><use href="#ikon-karta"/></svg><p class="s-metka t-14">Карта</p>
                  </button>
                  <button class="sposob-knopka" type="button" data-sposob="sbp">
                    <svg class="ikonka"><use href="#ikon-kvad"/></svg><p class="s-metka t-14">СБП</p>
                  </button>
                  <button class="sposob-knopka" type="button" data-sposob="koshelek">
                    <svg class="ikonka"><use href="#ikon-koshelek"/></svg><p class="s-metka t-14">Кошелёк</p>
                  </button>
                </div>

                <!-- КАРТА -->
                <div class="pole-nabor" id="poleKarta">
                  <div class="pole">
                    <p class="s-metka t-12 c-sepia">Номер карты</p>
                    <div class="pole-vvod"><svg class="ikonka"><use href="#ikon-karta"/></svg><input type="text" name="kartanomer" placeholder="0000 0000 0000 0000"></div>
                  </div>
                  <div class="pole-ryad">
                    <div class="pole">
                      <p class="s-metka t-12 c-sepia">Срок действия</p>
                      <div class="pole-vvod"><input type="text" name="srok" placeholder="ММ/ГГ"></div>
                    </div>
                    <div class="pole">
                      <p class="s-metka t-12 c-sepia">CVC</p>
                      <div class="pole-vvod"><input type="password" name="cvc" placeholder="•••"></div>
                    </div>
                  </div>
                </div>

                <!-- СБП -->
                <div class="pole-nabor" id="poleSbp" hidden>
                  <div class="sbp-stol">
                    <div>
                      <div class="kvad-ramka">
                        <canvas id="kvadHolst" width="166" height="166"></canvas>
                        <span class="kvad-znak"><svg class="ikonka kvad-znak-ikonka"><use href="#znak-lumen"/></svg></span>
                      </div>
                    </div>
                    <div class="shagi">
                      <div class="shag"><span class="shag-nomer"><span class="s-zagolovok t-20 w-700 c-siniy">1</span></span><div class="shag-tekst"><p class="s-zagolovok t-20 w-700">Отсканируйте код</p><p class="s-tekst t-14 c-sepia">Приложением банка или камерой.</p></div></div>
                      <div class="shag"><span class="shag-nomer"><span class="s-zagolovok t-20 w-700 c-siniy">2</span></span><div class="shag-tekst"><p class="s-zagolovok t-20 w-700">Проверьте получателя</p><p class="s-tekst t-14 c-sepia">«LUMEN».</p></div></div>
                      <div class="shag"><span class="shag-nomer"><span class="s-zagolovok t-20 w-700 c-siniy">3</span></span><div class="shag-tekst"><p class="s-zagolovok t-20 w-700">Подтвердите в банке</p><p class="s-tekst t-14 c-sepia">Платёж проходит мгновенно.</p></div></div>
                    </div>
                  </div>
                </div>

                <!-- КОШЕЛЁК -->
                <div class="pole-nabor" id="poleKoshelek" hidden>
                  <div class="koshelki">
                    <button class="koshelek-plitka active" type="button"><span class="koshelek-znak"><span class="s-zagolovok t-20 w-700">Ю</span></span><p class="s-zagolovok t-20 w-700">ЮMoney</p></button>
                    <button class="koshelek-plitka" type="button"><span class="koshelek-znak"><span class="s-zagolovok t-20 w-700">Q</span></span><p class="s-zagolovok t-20 w-700">QIWI</p></button>
                    <button class="koshelek-plitka" type="button"><span class="koshelek-znak"><span class="s-zagolovok t-20 w-700">W</span></span><p class="s-zagolovok t-20 w-700">WebMoney</p></button>
                  </div>
                  <div class="pole">
                    <p class="s-metka t-12 c-sepia">Номер кошелька или почта</p>
                    <div class="pole-vvod"><svg class="ikonka"><use href="#ikon-koshelek"/></svg><input type="text" name="koshelknomer" placeholder="4100 1234567 или zritel@mail.ru"></div>
                  </div>
                </div>

                <div class="pole-nabor">
                  <div class="pole">
                    <p class="s-metka t-12 c-sepia">Почта для чека</p>
                    <div class="pole-vvod"><input type="email" name="pochta" placeholder="zritel@mail.ru"></div>
                  </div>
                  <div class="pole">
                    <label class="soglasie"><input type="checkbox" name="soglasie" checked><p class="s-tekst t-14 c-sepia">Соглашаюсь с условиями.</p></label>
                  </div>
                </div>

                <div class="forma-itog">
                  <button class="knopka knopka-osnova" type="submit"><p class="s-metka t-14" id="btnPayText">Оплатить 399 ₽</p></button>
                </div>
              </div>

              <!-- Блок для базового тарифа -->
              <div class="besplatno" id="bazovyyZametka" style="<?= $selected === 'bazovyy' ? '' : 'display:none' ?>;">
                <?php if ($currentTarif === 'bazovyy'): ?>
                  <p class="s-zagolovok t-32 w-700">У вас уже активирован Базовый тариф</p>
                  <p class="s-tekst t-16 c-sepia">Вы можете вернуться в личный кабинет.</p>
                  <a href="kabinet.php" class="knopka knopka-vtor"><p class="s-metka t-14">Вернуться в кабинет</p></a>
                <?php else: ?>
                  <p class="s-zagolovok t-32 w-700">Смена тарифа на Базовый</p>
                  <p class="s-tekst t-16 c-sepia">Подтвердите действие. Базовый тариф предоставляется бесплатно.</p>
                  <button class="knopka knopka-vtor" type="submit"><p class="s-metka t-14">Сменить на базовый</p></button>
                <?php endif; ?>
              </div>

            </div>
          </div>

          <!-- ВАШ ЗАКАЗ (ВОЗВРАЩЕН) -->
          <aside class="plita svodka">
            <div class="plita-zagolovok">
              <p class="s-zagolovok t-32 w-700">Ваш <span class="c-surik">заказ</span></p>
              <p class="s-tekst t-14 c-sepia">Проверьте тариф и сумму.</p>
            </div>
            <div class="svodka-tarif">
              <p class="s-zagolovok t-32 w-700" id="svodkaNazvanie"><?= e($tarifs[$selected]['name']) ?></p>
              <p class="tsena s-zagolovok t-32 w-700" id="svodkaTsena"><?= (int)$tarifs[$selected]['price'] ?> ₽</p>
            </div>
            <p class="s-tekst t-14 c-sepia" id="svodkaOpisanie"><?= e($tarifs[$selected]['desc']) ?></p>
            <div class="ornament svodka-ornament"><svg><use href="#ris-ornament"/></svg></div>
            
            <div class="svodka-vozmozhnosti" id="svodkaVozmozhnosti">
              <?php foreach ($tarifs[$selected]['feats'] as $i => $f): ?>
                <div class="svodka-punkt <?= $tarifs[$selected]['est'][$i] ? '' : 'net' ?>">
                  <svg class="ikonka"><use href="#ikon-<?= $tarifs[$selected]['est'][$i] ? 'galochka' : 'krest' ?>"/></svg>
                  <p class="s-tekst t-14 c-sepia"><?= e($f) ?></p>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="svodka-stroki">
              <div class="svodka-stroka"><p class="s-metka t-12 c-tuskly">Тариф</p><p class="s-metka t-12 c-chernila" id="svodkaTarif"><?= e($tarifs[$selected]['name']) ?></p></div>
              <div class="svodka-stroka"><p class="s-metka t-12 c-tuskly">Период</p><p class="s-metka t-12 c-chernila">1 месяц</p></div>
              <div class="svodka-stroka"><p class="s-metka t-12 c-tuskly">Способ</p><p class="s-metka t-12 c-chernila" id="svodkaSposob">Банковская карта</p></div>
            </div>
            <div class="svodka-itog">
              <p class="s-metka t-14 c-sepia">К оплате</p>
              <p class="summa s-zagolovok t-48 w-700" id="svodkaItog"><?= (int)$tarifs[$selected]['price'] ?> ₽</p>
            </div>
          </aside>
        </div>
      </form>

    </div>
  </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const tarifCards = document.querySelectorAll('.oplata-tarif');
    const tarifInput = document.getElementById('tarifInput');
    const btnPayText = document.getElementById('btnPayText');
    const blokOplaty = document.getElementById('blokOplaty');
    const bazovyyZametka = document.getElementById('bazovyyZametka');
    const svodkaNazvanie = document.getElementById('svodkaNazvanie');
    const svodkaTsena = document.getElementById('svodkaTsena');
    const svodkaItog = document.getElementById('svodkaItog');
    const svodkaOpisanie = document.getElementById('svodkaOpisanie');
    const svodkaTarif = document.getElementById('svodkaTarif');
    const svodkaVozmozhnosti = document.getElementById('svodkaVozmozhnosti');

    const TARIFY = {
      bazovyy:  { name: 'Базовый',  price: 0,   desc: 'Каталог с рекламой, качество до 720p, одно устройство.', feats: ['Просмотр на 1 устройстве', 'HD качество', 'Без скачивания'], est: [true, true, false] },
      standart: { name: 'Стандарт', price: 399, desc: 'Весь каталог и новинки, 1080p, два устройства, без рекламы.', feats: ['Просмотр на 2 устройствах', 'Full HD', 'Скачивание на 1 устройство'], est: [true, true, true] },
      premium:  { name: 'Премиум',  price: 699, desc: '4K HDR, четыре устройства, офлайн-просмотр и ранний доступ.', feats: ['Просмотр на 4 устройствах', '4K HDR и Dolby Atmos', 'Скачивание без ограничений'], est: [true, true, true] }
    };

    tarifCards.forEach(card => {
      card.addEventListener('click', () => {
        tarifCards.forEach(c => c.classList.remove('vybran'));
        card.classList.add('vybran');
        
        const tarif = card.dataset.tarif;
        const data = TARIFY[tarif];
        
        tarifInput.value = tarif;
        svodkaNazvanie.textContent = data.name;
        svodkaTsena.textContent = data.price + ' ₽';
        svodkaItog.textContent = data.price + ' ₽';
        svodkaOpisanie.textContent = data.desc;
        svodkaTarif.textContent = data.name;

        // Обновляем список возможностей
        svodkaVozmozhnosti.innerHTML = '';
        data.feats.forEach((feat, i) => {
          const isEst = data.est[i];
          const div = document.createElement('div');
          div.className = 'svodka-punkt' + (isEst ? '' : ' net');
          div.innerHTML = `<svg class="ikonka"><use href="#ikon-${isEst ? 'galochka' : 'krest'}"/></svg><p class="s-tekst t-14 c-sepia">${feat}</p>`;
          svodkaVozmozhnosti.appendChild(div);
        });
        
        if (btnPayText) btnPayText.textContent = 'Оплатить ' + data.price + ' ₽';

        if (tarif === 'bazovyy') {
          blokOplaty.style.display = 'none';
          bazovyyZametka.style.display = 'block';
        } else {
          blokOplaty.style.display = 'block';
          bazovyyZametka.style.display = 'none';
        }
      });
    });

    const sposobBtns = document.querySelectorAll('.sposob-knopka');
    const poleKarta = document.getElementById('poleKarta');
    const poleSbp = document.getElementById('poleSbp');
    const poleKoshelek = document.getElementById('poleKoshelek');
    
    sposobBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        sposobBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        
        const sposob = btn.dataset.sposob;
        poleKarta.hidden = (sposob !== 'karta');
        poleSbp.hidden = (sposob !== 'sbp');
        poleKoshelek.hidden = (sposob !== 'koshelek');

        if (sposob === 'sbp') drawQR();
      });
    });

    function drawQR() {
      const canvas = document.getElementById('kvadHolst');
      if (!canvas) return;
      const ctx = canvas.getContext('2d');
      const size = canvas.width;
      const grid = 25;
      const cell = size / grid;
      
      ctx.fillStyle = '#f7f2e4'; ctx.fillRect(0, 0, size, size);
      ctx.fillStyle = '#2b211a';
      for (let y = 0; y < grid; y++) {
        for (let x = 0; x < grid; x++) {
          if ((x < 7 && y < 7) || (x > 17 && y < 7) || (x < 7 && y > 17)) continue;
          if (Math.random() > 0.5) ctx.fillRect(x * cell, y * cell, cell, cell);
        }
      }
      function marker(cx, cy) {
        ctx.fillStyle = '#2b211a'; ctx.fillRect(cx * cell, cy * cell, 7 * cell, 7 * cell);
        ctx.fillStyle = '#f7f2e4'; ctx.fillRect((cx + 1) * cell, (cy + 1) * cell, 5 * cell, 5 * cell);
        ctx.fillStyle = '#2b211a'; ctx.fillRect((cx + 2) * cell, (cy + 2) * cell, 3 * cell, 3 * cell);
      }
      marker(0, 0); marker(grid - 7, 0); marker(0, grid - 7);
    }
  });
</script>
</body>
</html>