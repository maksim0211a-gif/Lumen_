<?php
require __DIR__ . '/db.php';

if (!is_logged_in()) {
    header('Location: auth.php?mode=login');
    exit;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$u = current_user();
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
  <section style="padding-bottom: 0;">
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

      <div class="oplata-tarify" id="oplataTarify">
        <button class="oplata-tarif" type="button" data-tarif="bazovyy">
          <p class="nazvanie s-zagolovok t-32 w-700">Базовый</p>
          <p class="tsena"><span class="znachenie s-zagolovok t-48 w-700">0 ₽</span><span class="s-metka t-14 c-tuskly">/ мес</span></p>
          <p class="opisanie s-tekst t-14 c-sepia">Каталог с рекламой, качество до 720p, одно устройство. Оплата не требуется.</p>
        </button>
        <button class="oplata-tarif" type="button" data-tarif="standart">
          <p class="nazvanie s-zagolovok t-32 w-700">Стандарт</p>
          <p class="tsena"><span class="znachenie s-zagolovok t-48 w-700">399 ₽</span><span class="s-metka t-14 c-tuskly">/ мес</span></p>
          <p class="opisanie s-tekst t-14 c-sepia">Весь каталог и новинки, 1080p, два устройства, без рекламы.</p>
        </button>
        <button class="oplata-tarif" type="button" data-tarif="premium">
          <p class="nazvanie s-zagolovok t-32 w-700">Премиум</p>
          <p class="tsena"><span class="znachenie s-zagolovok t-48 w-700">699 ₽</span><span class="s-metka t-14 c-tuskly">/ мес</span></p>
          <p class="opisanie s-tekst t-14 c-sepia">4K HDR, четыре устройства, офлайн-просмотр и ранний доступ к премьерам.</p>
        </button>
      </div>

      <div class="oplata-razmetka">
        <div>
          <div class="plita">
            <div class="plita-zagolovok">
              <p class="s-zagolovok t-32 w-700">Способ <span class="c-surik">оплаты</span></p>
              <p class="s-tekst t-14 c-sepia">Данные идут по защищённому соединению и не сохраняются на сервере журнала.</p>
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

            <form id="formaOplaty" novalidate>
              <div class="pole-nabor" id="poleKarta">
                <div class="pole" data-pole="kartanomer">
                  <p class="s-metka t-12 c-sepia">Номер карты</p>
                  <div class="pole-vvod"><svg class="ikonka"><use href="#ikon-karta"/></svg><input type="text" name="kartanomer" inputmode="numeric" autocomplete="cc-number" placeholder="0000 0000 0000 0000"></div>
                  <div class="pole-podskazka"><p class="s-metka t-12 c-surik"></p></div>
                </div>
                <div class="pole-ryad">
                  <div class="pole" data-pole="srok">
                    <p class="s-metka t-12 c-sepia">Срок действия</p>
                    <div class="pole-vvod"><input type="text" name="srok" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="ММ/ГГ"></div>
                    <div class="pole-podskazka"><p class="s-metka t-12 c-surik"></p></div>
                  </div>
                  <div class="pole" data-pole="cvc">
                    <p class="s-metka t-12 c-sepia">CVC</p>
                    <div class="pole-vvod"><input type="password" name="cvc" inputmode="numeric" maxlength="4" autocomplete="cc-csc" placeholder="•••"></div>
                    <div class="pole-podskazka"><p class="s-metka t-12 c-surik"></p></div>
                  </div>
                </div>
              </div>

              <div class="pole-nabor" id="poleSbp" hidden>
                <div class="sbp-stol">
                  <div>
                    <div class="kvad-ramka">
                      <canvas id="kvadHolst" width="166" height="166"></canvas>
                      <span class="kvad-znak"><svg class="ikonka" style="width:22px;height:22px"><use href="#znak-lumen"/></svg></span>
                    </div>
                  </div>
                  <div class="shagi">
                    <div class="shag"><span class="shag-nomer"><span class="s-zagolovok t-20 w-700 c-siniy">1</span></span><div class="shag-tekst"><p class="s-zagolovok t-20 w-700">Отсканируйте код</p><p class="s-tekst t-14 c-sepia">Приложением любого банка, которое поддерживает СБП, или камерой телефона.</p></div></div>
                    <div class="shag"><span class="shag-nomer"><span class="s-zagolovok t-20 w-700 c-siniy">2</span></span><div class="shag-tekst"><p class="s-zagolovok t-20 w-700">Проверьте получателя</p><p class="s-tekst t-14 c-sepia">«LUMEN онлайн-кинотеатр».</p></div></div>
                    <div class="shag"><span class="shag-nomer"><span class="s-zagolovok t-20 w-700 c-siniy">3</span></span><div class="shag-tekst"><p class="s-zagolovok t-20 w-700">Подтвердите в банке</p><p class="s-tekst t-14 c-sepia">Платёж проходит мгновенно.</p></div></div>
                  </div>
                </div>
              </div>

              <div class="pole-nabor" id="poleKoshelek" hidden>
                <div class="koshelki" id="koshelki">
                  <button class="koshelek-plitka active" type="button" data-koshelek="yoomoney"><span class="koshelek-znak"><span class="s-zagolovok t-20 w-700">Ю</span></span><p class="s-zagolovok t-20 w-700">ЮMoney</p><p class="s-metka t-12 c-tuskly">кошелёк или смс-баланс</p></button>
                  <button class="koshelek-plitka" type="button" data-koshelek="qiwi"><span class="koshelek-znak"><span class="s-zagolovok t-20 w-700">Q</span></span><p class="s-zagolovok t-20 w-700">QIWI</p><p class="s-metka t-12 c-tuskly">оплата с баланса телефона</p></button>
                  <button class="koshelek-plitka" type="button" data-koshelek="webmoney"><span class="koshelek-znak"><span class="s-zagolovok t-20 w-700">W</span></span><p class="s-zagolovok t-20 w-700">WebMoney</p><p class="s-metka t-12 c-tuskly">WMZ и WMR</p></button>
                </div>
                <div class="pole" data-pole="koshelknomer">
                  <p class="s-metka t-12 c-sepia">Номер кошелька или почта</p>
                  <div class="pole-vvod"><svg class="ikonka"><use href="#ikon-koshelek"/></svg><input type="text" name="koshelknomer" placeholder="4100 1234567 или zritel@mail.ru"></div>
                  <div class="pole-podskazka"><p class="s-metka t-12 c-surik"></p></div>
                </div>
              </div>

              <div class="pole-nabor" style="margin-top: 20px;">
                <div class="pole" data-pole="pochta">
                  <p class="s-metka t-12 c-sepia">Почта для чека</p>
                  <div class="pole-vvod"><input type="email" name="pochta" autocomplete="email" placeholder="zritel@mail.ru"></div>
                  <div class="pole-podskazka"><p class="s-metka t-12 c-surik"></p></div>
                </div>
                <div class="pole" data-pole="soglasie">
                  <label class="soglasie"><input type="checkbox" name="soglasie"><p class="s-tekst t-14 c-sepia">Соглашаюсь с <a href="#">условиями оферты</a>, порядком возврата и обработкой персональных данных.</p></label>
                  <div class="pole-podskazka"><p class="s-metka t-12 c-surik"></p></div>
                </div>
              </div>

              <div class="forma-itog">
                <button class="knopka knopka-osnova" type="submit" id="knopkaOplatit"><p class="s-metka t-14">Оплатить 399 ₽</p></button>
              </div>
            </form>

            <div class="besplatno" id="besplatnoZametka" hidden>
              <p class="shtamp s-metka t-12 w-700 c-surik">Без кассы</p>
              <p class="s-zagolovok t-32 w-700">Базовый тариф не требует оплаты</p>
              <p class="s-tekst t-16 c-sepia">Он включается бесплатно в личном кабинете.</p>
              <a href="kabinet.php" class="knopka knopka-vtor knopka-malaya"><p class="s-metka t-14">Вернуться в кабинет</p></a>
            </div>
          </div>
        </div>

        <aside class="plita svodka" id="svodka">
          <div class="plita-zagolovok">
            <p class="s-zagolovok t-32 w-700">Ваш <span class="c-surik">заказ</span></p>
            <p class="s-tekst t-14 c-sepia">Проверьте тариф и сумму, прежде чем платить.</p>
          </div>
          <div class="svodka-tarif">
            <p class="s-zagolovok t-32 w-700" id="svodkaNazvanie">Стандарт</p>
            <p class="tsena s-zagolovok t-32 w-700" id="svodkaTsena">399 ₽</p>
          </div>
          <p class="s-tekst t-14 c-sepia" id="svodkaOpisanie">Весь каталог и новинки, 1080p, два устройства, без рекламы.</p>
          <div class="ornament svodka-ornament"><svg><use href="#ris-ornament"/></svg></div>
          <div class="svodka-vozmozhnosti" id="svodkaVozmozhnosti"></div>
          <div class="svodka-stroki">
            <div class="svodka-stroka"><p class="s-metka t-12 c-tuskly">Тариф</p><p class="s-metka t-12 c-chernila" id="svodkaTarif">Стандарт</p></div>
            <div class="svodka-stroka"><p class="s-metka t-12 c-tuskly">Период</p><p class="s-metka t-12 c-chernila">1 месяц</p></div>
            <div class="svodka-stroka"><p class="s-metka t-12 c-tuskly">Способ</p><p class="s-metka t-12 c-chernila" id="svodkaSposob">Банковская карта</p></div>
          </div>
          <div class="svodka-itog">
            <p class="s-metka t-14 c-sepia">К оплате</p>
            <p class="summa s-zagolovok t-48 w-700" id="svodkaItog">399 ₽</p>
          </div>
        </aside>
      </div>
    </div>
  </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<script src="assets/js/script-global.js"></script>
<script src="assets/js/oplata.js"></script>
</body>
</html>