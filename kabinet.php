<?php
require __DIR__ . '/db.php';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}
if (!is_logged_in()) {
    header('Location: auth.php?mode=login');
    exit;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function fmtDur(int $m): string {
    $h = intdiv($m, 60); $mm = $m % 60;
    if ($h && $mm) return "{$h} ч {$mm} мин";
    if ($h) return "{$h} ч";
    return "{$mm} мин";
}
function posterOf(array $f): ?string {
    $code = ((int)($f['is_series'] ?? 0) === 1) ? 2 : 1;
    $p = 'assets/img/poster/' . $code . '-' . (int)$f['id'] . '.jpg';
    return is_file(__DIR__ . '/' . $p) ? $p : null;
}

$u = current_user();
$uid = (int)$u['id'];
$av = avatar_path($u);
$roleText = $u['role'] === 'admin' ? 'Администратор' : 'Зритель';

// Читаем актуальный тариф из БД и синхронизируем сессию
$tarifRow = $pdo->prepare('SELECT tarif FROM users WHERE id = ? LIMIT 1');
$tarifRow->execute([$uid]);
$dbTarif = $tarifRow->fetchColumn();
if ($dbTarif) {
    $currentTarif = $dbTarif;
    $_SESSION['user']['tarif'] = $dbTarif;
} else {
    $currentTarif = $u['tarif'] ?? 'bazovyy';
}

$tarifInfo = [
    'bazovyy'  => ['name' => 'Базовый',  'price' => 0,   'next' => 'далее бесплатно'],
    'standart' => ['name' => 'Стандарт', 'price' => 399, 'next' => 'далее 399 ₽ / месяц'],
    'premium'  => ['name' => 'Премиум',  'price' => 699, 'next' => 'далее 699 ₽ / месяц'],
];
$cur = $tarifInfo[$currentTarif] ?? $tarifInfo['bazovyy'];

$paidNotice = '';
if (isset($_GET['paid']) && isset($tarifInfo[$_GET['paid']])) {
    $paidNotice = 'Тариф «' . $tarifInfo[$_GET['paid']]['name'] . '» успешно активирован.';
}

$favStmt = $pdo->prepare("SELECT f.* FROM favorites fav JOIN film f ON f.id = fav.film_id WHERE fav.user_id = ? ORDER BY fav.created_at DESC");
$favStmt->execute([$uid]);
$favorites = $favStmt->fetchAll();
$history = history_last_for($uid, 3);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LUMEN — личный кабинет</title>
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
<link rel="stylesheet" href="assets/css/kabinet.css">
</head>
<body>

<?php include __DIR__ . '/icons.php'; ?>
<?php include __DIR__ . '/header.php'; ?>

<main>
  <section class="kabinet-section-kroshki">
    <div class="container">
      <div class="kroshki">
        <a href="index.php"><p class="s-metka t-16 c-tuskly">Главная</p></a>
        <p class="razdelitel s-metka t-14">◆</p>
        <p class="s-metka t-16 c-chernila w-700">Личный кабинет</p>
      </div>
    </div>
  </section>

  <section>
    <div class="container">
      <?php if ($paidNotice): ?>
        <div class="soobshchenie soobshchenie-uspeh" ><p class="s-metka t-14"><?= e($paidNotice) ?></p></div>
      <?php endif; ?>

      <div class="kabinet-shapka">
        <div class="kabinet-ava">
          <?php if ($av): ?>
            <img src="<?= e($av) ?>" alt="avatar">
          <?php else: ?>
            <div class="kabinet-ava-simbol"><svg class="ikonka kabinet-ava-ikonka"><use href="#ikon-chelovek"/></svg></div>
          <?php endif; ?>
        </div>
        <div class="kabinet-kto">
          <p class="s-zagolovok t-48 w-700"><?= e($u['display_name']) ?></p>
        </div>
      </div>

      <div class="kabinet-razdel">
        <div class="razdel-spisok">
          <button class="razdel-knopka active" data-razdel="istoriya">
            <svg class="ikonka"><use href="#ikon-kniga"/></svg>
            <p class="s-metka t-14">История</p>
            <span class="schet s-metka t-12"><?= count($history) ?></span>
          </button>
          <button class="razdel-knopka" data-razdel="izbrannoe">
            <svg class="ikonka"><use href="#ikon-serdce"/></svg>
            <p class="s-metka t-14">Избранное</p>
            <span class="schet s-metka t-12"><?= count($favorites) ?></span>
          </button>
          <button class="razdel-knopka" data-razdel="podpiska">
            <svg class="ikonka"><use href="#ikon-karta"/></svg>
            <p class="s-metka t-14">Подписка</p>
          </button>
          <button class="razdel-knopka" data-razdel="profil">
            <svg class="ikonka"><use href="#ikon-chel"/></svg>
            <p class="s-metka t-14">Профиль</p>
          </button>
        </div>

        <div>
          <!-- ИСТОРИЯ -->
          <div class="razdel-panel active" data-panel="istoriya">
            <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 1 · что вы смотрели</p><p class="s-zagolovok t-48 w-700">История <span class="c-surik">просмотров</span></p></div></div>
            <?php if ($history): ?>
              <div class="istoriya">
                <?php foreach ($history as $i => $h):
                  $pst = posterOf($h);
                  $progress = [35, 68, 92][$i % 3];
                  $isSer = (int)$h['is_series'] === 1;
                ?>
                <div class="zapis-istorii">
                  <div class="zapis-kadr <?= e(['fon-drama','fon-komediya','fon-uzhasy','fon-boevik','fon-fantastika','fon-anime'][$i % 6]) ?>">
                    <div class="foto-mesto"><?php if ($pst): ?><img class="foto" src="<?= e($pst) ?>" alt="<?= e($h['title']) ?>" loading="lazy"><?php endif; ?></div>
                    <p class="zapis-typ s-metka t-12"><?= $isSer ? 'сериал' : 'фильм' ?></p>
                  </div>
                  <div class="zapis-tekst">
                    <p class="nazvanie s-zagolovok t-24 w-700"><?= e($h['title']) ?></p>
                    <p class="svedeniya s-metka t-12 c-tuskly"><?= e($h['genre']) ?> · <?= (int)$h['year'] ?> · <?= e($h['age_rating']) ?></p>
                    <div class="zapis-progress">
                      <div class="zapis-progress-verh">
                        <p class="s-metka t-12 c-sepia">Просмотрено</p>
                        <p class="s-metka t-12 c-surik w-700"><?= $progress ?>%</p>
                      </div>
                      <div class="zapis-shkala"><div class="zapis-zapolnenie" data-w="<?= $progress ?>"></div></div>
                    </div>
                  </div>
                  <div class="zapis-deystviya">
                    <a class="knopka knopka-osnova" href="<?= $isSer ? 'serial.php' : 'film.php' ?>?id=<?= (int)$h['id'] ?>"><p class="s-metka t-14 c-belyy">Продолжить</p></a>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="pusto"><p class="s-zagolovok t-24 w-700 c-chernila">История пока пуста</p></div>
            <?php endif; ?>
          </div>

          <!-- ИЗБРАННОЕ -->
          <div class="razdel-panel" data-panel="izbrannoe">
            <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 2 · ваш список</p><p class="s-zagolovok t-48 w-700">Избранное</p></div></div>
            <?php if ($favorites): ?>
              <div class="setka">
                <?php foreach ($favorites as $f):
                  $pst = posterOf($f);
                  $isSer = (int)$f['is_series'] === 1;
                  $cls = ['Драма'=>'fon-drama','Комедия'=>'fon-komediya','Ужасы'=>'fon-uzhasy','Боевик'=>'fon-boevik','Фантастика'=>'fon-fantastika','Аниме'=>'fon-anime'][$f['genre']] ?? 'fon-triller';
                ?>
                <div class="kartochka">
                  <div class="poster <?= e($cls) ?>">
                    <a class="kartochka-ssylka kabinet-kartochka-ssylka" href="<?= $isSer ? 'serial.php' : 'film.php' ?>?id=<?= (int)$f['id'] ?>"></a>
                    <div class="foto-mesto"><?php if ($pst): ?><img class="foto" src="<?= e($pst) ?>" alt="<?= e($f['title']) ?>" loading="lazy"><?php endif; ?></div>
                    <p class="reitings s-metka t-14 w-700"><span class="zvezda">★</span> <?= number_format((float)$f['rating_lumen'], 1) ?></p>
                    <p class="vod-znak s-metka t-12">LUMEN</p>
                    <div class="poster-podpis"><p class="s-metka t-14 c-belyy"><?= e($f['genre']) ?> · <?= (int)$f['year'] ?></p></div>
                    <button class="knopka-izbr aktiv kabinet-knopka-serdce" data-film-id="<?= (int)$f['id'] ?>" title="Убрать из избранного">
                      <svg class="ikonka kabinet-ikonka-serdce"><use href="#ikon-serdce"/></svg>
                    </button>
                  </div>
                  <div class="podpis">
                    <a href="<?= $isSer ? 'serial.php' : 'film.php' ?>?id=<?= (int)$f['id'] ?>" class="nazvanie s-zagolovok t-24 w-700"><?= e($f['title']) ?></a>
                    <div class="meta"><p class="s-metka t-12 c-siniy"><?= $isSer ? 'сериал' : fmtDur((int)$f['duration']) ?></p><p class="s-metka t-12 c-tuskly"><?= e($f['age_rating']) ?></p></div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="pusto">
                <p class="s-zagolovok t-24 w-700 c-chernila">В избранном пока пусто</p>
                <p class="s-tekst t-16 c-sepia">Нажмите на сердечко на карточке фильма или сериала — и он окажется здесь.</p>
              </div>
            <?php endif; ?>
          </div>

          <!-- ПОДПИСКА -->
          <div class="razdel-panel" data-panel="podpiska">
            <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 3 · тарифный план</p><p class="s-zagolovok t-48 w-700">Подписка</p></div></div>

            <div class="podpiska-tekushchaya">
              <div class="podpiska-svedeniya">
                <p class="shtamp s-metka t-12 w-700">Активна</p>
                <p class="s-zagolovok t-32 w-700"><?= e($cur['name']) ?> тариф LUMEN</p>
                <p class="s-metka t-14 c-tuskly">Действует до 12 декабря 2026 года · <?= e($cur['next']) ?></p>
              </div>
              <div class="podpiska-pravo">
                <div class="podpiska-status s-metka t-12">Включена автопродление</div>
                <a href="oplata.php" class="knopka"><p class="s-metka t-14">Сменить тариф</p></a>
              </div>
            </div>

            <div class="tarify">
              <?php
              $tarifCards = [
                  'bazovyy' => [
                      'name' => 'Базовый',
                      'sub'  => 'Всё, что нужно для вечера',
                      'price'=> '0 ₽',
                      'cond' => 'Без ограничений по времени',
                      'feats'=> ['Просмотр на 1 устройстве', 'HD качество'],
                      'off'  => ['Без скачивания'],
                  ],
                  'standart' => [
                      'name' => 'Стандарт',
                      'sub'  => 'Для тех, кто смотрит вдвоём',
                      'price'=> '399 ₽',
                      'cond' => 'Экономия 20%',
                      'feats'=> ['Просмотр на 2 устройствах', 'Full HD', 'Скачивание на 1 устройство'],
                      'off'  => [],
                  ],
                  'premium' => [
                      'name' => 'Премиум',
                      'sub'  => 'Кинотеатр без компромиссов',
                      'price'=> '699 ₽',
                      'cond' => 'Первый месяц бесплатно',
                      'feats'=> ['Просмотр на 4 устройствах', '4K HDR и Dolby Atmos', 'Скачивание без ограничений'],
                      'off'  => [],
                  ],
              ];
              foreach ($tarifCards as $key => $card):
                  $isCur = $key === $currentTarif;
              ?>
              <div class="tarif <?= $isCur ? 'tarif-tekushchiy' : '' ?>">
                <div class="tarif-nazvanie">
                  <p class="s-zagolovok t-24 w-700"><?= e($card['name']) ?></p>
                  <p class="s-metka t-12 c-sepia"><?= e($card['sub']) ?></p>
                </div>
                <div class="tarif-cena"><p class="s-zagolovok t-48 w-700 znachenie"><?= e($card['price']) ?></p><p class="s-metka t-14 c-sepia">/ мес</p></div>
                <p class="tarif-usloviya s-metka t-12 c-tuskly"><?= e($card['cond']) ?></p>
                <div class="tarif-spisok">
                  <?php foreach ($card['feats'] as $ft): ?>
                    <div class="tarif-punkt"><svg class="ikonka"><use href="#ikon-galochka"/></svg><p class="s-tekst t-14"><?= e($ft) ?></p></div>
                  <?php endforeach; ?>
                  <?php foreach ($card['off'] as $ft): ?>
                    <div class="tarif-punkt net"><svg class="ikonka"><use href="#ikon-krest"/></svg><p class="s-tekst t-14"><?= e($ft) ?></p></div>
                  <?php endforeach; ?>
                </div>
                <?php if ($isCur): ?>
                  <button class="knopka knopka-osnova" disabled><p class="s-metka t-14 c-belyy">Ваш тариф</p></button>
                <?php else: ?>
                  <a href="oplata.php?tarif=<?= e($key) ?>" class="knopka knopka-vtor"><p class="s-metka t-14"><?= $key === 'bazovyy' ? 'Сменить на базовый' : 'Сменить тариф' ?></p></a>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- ПРОФИЛЬ -->
          <div class="razdel-panel" data-panel="profil">
            <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 4 · данные аккаунта</p><p class="s-zagolovok t-48 w-700">Профиль</p></div></div>
            <div class="plita">
              <div class="profil-setka">
                <div class="pole"><p class="s-metka t-12 c-sepia">Логин</p><div class="pole-vvod"><input type="text" value="<?= e($u['login']) ?>" readonly></div></div>
                <div class="pole"><p class="s-metka t-12 c-sepia">Имя</p><div class="pole-vvod"><input type="text" value="<?= e($u['display_name']) ?>" readonly></div></div>
              </div>
              <div class="profil-deystviya">
                <a href="kabinet.php?logout=1" class="knopka knopka-ubrat"><p class="s-metka t-14 c-belyy">Выйти из аккаунта</p></a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<script src="assets/js/script-global.js"></script>
<script src="assets/js/kabinet.js"></script>
</body>
</html>