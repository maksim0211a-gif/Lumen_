<?php
require __DIR__ . '/db.php';

$genres = [
    'Драма'      => ['class' => 'fon-drama',      'key' => 'drama'],
    'Комедия'    => ['class' => 'fon-komediya',   'key' => 'komediya'],
    'Ужасы'      => ['class' => 'fon-uzhasy',     'key' => 'uzhasy'],
    'Боевик'     => ['class' => 'fon-boevik',     'key' => 'boevik'],
    'Фантастика' => ['class' => 'fon-fantastika', 'key' => 'fantastika'],
    'Аниме'      => ['class' => 'fon-anime',      'key' => 'anime'],
];

function getPoster(array $film): ?string {
    $type = ((int)($film['is_series'] ?? 0) === 1) ? 2 : 1;
    $p = "assets/img/poster/{$type}-{$film['id']}.jpg";
    return is_file(__DIR__ . '/' . $p) ? $p : null;
}
function getCardMeta(array $f): string {
    if ((int)($f['is_series'] ?? 0) === 1) {
        $s = (int)($f['season_count'] ?? 0);
        $e = (int)($f['episode_count'] ?? 0);
        if ($s > 1) return $s . ' ' . pluralForm($s, 'сезон', 'сезона', 'сезонов');
        if ($e > 0) return $e . ' ' . pluralForm($e, 'серия', 'серии', 'серий');
        return 'Нет серий';
    }
    return fmtDuration((int)$f['duration']);
}
function pluralForm(int $n, string $o, string $f, string $m): string {
    $a = abs($n) % 100; $b = $a % 10;
    if ($a > 10 && $a < 20) return $m;
    if ($b > 1 && $b < 5) return $f;
    if ($b === 1) return $o;
    return $m;
}
function fmtDuration(int $min): string {
    $h = intdiv($min, 60); $m = $min % 60;
    if ($h > 0 && $m > 0) return "{$h} ч {$m} мин";
    if ($h > 0) return "{$h} ч";
    return "{$m} мин";
}
function genreClass(string $genre, array $genres): string {
    return $genres[$genre]['class'] ?? 'fon-triller';
}
function renderCard(array $f, string $bgClass, string $zhanrKey, array $favIds): void {
    $poster = getPoster($f);
    $rating = number_format((float)($f['rating_lumen'] ?? 0), 1);
    $genre = htmlspecialchars($f['genre'], ENT_QUOTES, 'UTF-8');
    $year = (int)$f['year'];
    $title = htmlspecialchars($f['title'], ENT_QUOTES, 'UTF-8');
    $duration = htmlspecialchars(getCardMeta($f), ENT_QUOTES, 'UTF-8');
    $age = htmlspecialchars($f['age_rating'], ENT_QUOTES, 'UTF-8');
    $isSeries = (int)($f['is_series'] ?? 0) === 1;
    $detailPage = $isSeries ? 'serial.php' : 'film.php';
    $fav = in_array((int)$f['id'], $favIds, true);

    echo "<div class=\"kartochka\" data-zhanr=\"{$zhanrKey}\">";
    echo '<a class="kartochka-ssylka" href="' . $detailPage . '?id=' . (int)$f['id'] . '">';
    echo "<div class=\"poster {$bgClass}\">";
    echo '<div class="foto-mesto">';
    if ($poster) echo '<img class="foto" src="' . htmlspecialchars($poster, ENT_QUOTES, 'UTF-8') . '" alt="' . $title . '" loading="lazy">';
    echo '</div>';
    echo "<p class=\"reitings s-metka t-14 w-700\"><span class=\"zvezda\">★</span> {$rating}</p>";
    echo "<div class=\"poster-podpis\"><p class=\"s-metka t-14 c-belyy\">{$genre} · {$year}</p></div>";
    echo '</div><div class="podpis">';
    echo "<p class=\"nazvanie s-zagolovok t-24 w-700\">{$title}</p>";
    echo "<div class=\"meta\"><p class=\"s-metka t-12 c-siniy\">{$duration}</p><p class=\"s-metka t-12 c-tuskly\">{$age}</p></div></div>";
    echo '</a>';
    echo '<button class="knopka-izbr' . ($fav ? ' aktiv' : '') . '" data-film-id="' . (int)$f['id'] . '" title="В избранное"><svg class="ikonka"><use href="#ikon-serdce"/></svg></button>';
    echo '</div>';
}

$filmQuery = "SELECT f.*,
    (SELECT COUNT(DISTINCT e.season_number) FROM episodes e WHERE e.film_id = f.id) AS season_count,
    (SELECT COUNT(*) FROM episodes e WHERE e.film_id = f.id) AS episode_count
    FROM film f";

$novinki = $pdo->query($filmQuery . " ORDER BY f.id DESC LIMIT 8")->fetchAll();
$countsRaw = $pdo->query("SELECT genre, COUNT(*) AS c FROM film GROUP BY genre")->fetchAll();
$counts = [];
foreach ($countsRaw as $row) $counts[$row['genre']] = (int)$row['c'];

$poZhanram = [];
foreach (array_keys($genres) as $g) {
    $stmt = $pdo->prepare($filmQuery . " WHERE f.genre = ? ORDER BY RAND()");
    $stmt->execute([$g]);
    $poZhanram[$g] = $stmt->fetchAll();
}

$u = current_user();
$favIds = $u ? favorite_ids_for((int)$u['id']) : [];

/* ===== РЕКОМЕНДАЦИИ ===== */
$recent = [];
$recoGenres = [];
$recoSource = 'top';

if ($u) {
    $uid = (int)$u['id'];

    // 1. Получаем жанры последних 3 просмотров
    $lastStmt = $pdo->prepare("SELECT f.genre FROM view_history vh JOIN film f ON f.id = vh.film_id WHERE vh.user_id = ? ORDER BY vh.viewed_at DESC LIMIT 3");
    $lastStmt->execute([$uid]);
    $lastGenres = $lastStmt->fetchAll(PDO::FETCH_COLUMN);

    // ИЗМЕНЕНО: берем до 3 уникальных жанров вместо 2
    $recoGenres = array_slice(array_values(array_unique($lastGenres)), 0, 3);

    if ($recoGenres) {
        $recoSource = 'genre';
        
        // 2. Собираем фильмы по жанрам, пока не наберем 4 (или сколько есть)
        $recStmt = $pdo->prepare(
            "SELECT f.*,
                (SELECT COUNT(DISTINCT e.season_number) FROM episodes e WHERE e.film_id = f.id) AS season_count,
                (SELECT COUNT(*) FROM episodes e WHERE e.film_id = f.id) AS episode_count
             FROM film f
             WHERE f.genre = ?
               AND f.id NOT IN (SELECT film_id FROM view_history WHERE user_id = ?)
             ORDER BY f.rating_lumen DESC, f.id DESC
             LIMIT ?"
        );

        foreach ($recoGenres as $rg) {
            if (count($recent) >= 4) break; // Уже набрали 4, дальше не идем
            
            $need = 4 - count($recent); // Сколько еще нужно добрать
            $recStmt->bindValue(1, $rg);
            $recStmt->bindValue(2, $uid);
            $recStmt->bindValue(3, $need, PDO::PARAM_INT);
            $recStmt->execute();
            
            foreach ($recStmt->fetchAll() as $row) {
                $recent[] = $row;
            }
        }
    }
}

// 3. Если истории нет вообще — показываем топ-4 по рейтингу (и пишем "По рейтингу")
if (!$recent) {
    $recent = $pdo->query($filmQuery . " ORDER BY f.rating_lumen DESC, f.id DESC LIMIT 4")->fetchAll();
    $recoSource = 'top';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LUMEN — журнал онлайн-кинотеатра</title>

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
<link rel="stylesheet" href="assets/css/index.css">
</head>
<body>

<?php include __DIR__ . '/icons.php'; ?>

<?php include __DIR__ . '/header.php'; ?>

<main>
  <section>
    <div class="container">
      <div class="zagolovok-str">
        <p class="s-metka t-14 c-surik">Афиша · премьеры выпуска</p>
        <p class="s-metka t-12 c-tuskly">Лист 1</p>
      </div>
      <div class="banner">
        <div class="banner-okno">
          
          <div class="slaid slaid-1 active">
            <video class="video" src="/Lumen/assets/img/baner/1.mp4" muted loop playsinline autoplay></video>
            <div class="slaid-soderzhimoe">
              <p class="shtamp s-metka t-14 w-700">Новые серии</p>
              <p class="s-zagolovok t-64 w-700 c-belyy">Красота</p>
              <p class="s-tekst t-16 c-belyy">Красота требует жертв. На что пойдут они? Провокационная драма об утрате иллюзий с Екатериной Стуловой</p>
              <p class="s-metka t-14 c-tuskly">2026 · Драма · 1 сезон · 18+</p>
            </div>
          </div>

          <div class="slaid slaid-2">
            <video class="video" src="/Lumen/assets/img/baner/2.mp4" muted loop playsinline autoplay></video>
            <div class="slaid-soderzhimoe">
              <p class="shtamp s-metka t-14 w-700">Премьера</p>
              <p class="s-zagolovok t-64 w-700 c-belyy">Город на границе света</p>
              <p class="s-tekst t-16 c-belyy">Шестисерийная сага о городе, где день не сменяет ночь, а жители перестали спать. Главная премьера осени</p>
              <p class="s-metka t-14 c-tuskly">2026 · Фантастика · 1 сезон · 16+</p>
            </div>
          </div>

          <div class="slaid slaid-3">
            <video class="video" src="/Lumen/assets/img/baner/3.mp4" muted loop playsinline autoplay></video>
            <div class="slaid-soderzhimoe">
              <p class="shtamp s-metka t-14 w-700">Уже в каталоге</p>
              <p class="s-zagolovok t-64 w-700 c-belyy">Красный шум</p>
              <p class="s-tekst t-16 c-belyy">Триллер о радиостанции, которая вещает из прошлого. Все серии доступны бесплатно до конца месяца</p>
              <p class="s-metka t-14 c-tuskly">2026 · Триллер · 1 сезон · 18+</p>
            </div>
          </div>

          <button class="zvuk" title="звук трейлера">
            <svg class="ikonka ikona-vykl"><use href="#ikon-zvuk-vykl"/></svg>
            <svg class="ikonka ikona-vkl"><use href="#ikon-zvuk-vkl"/></svg>
          </button>
          <div class="baner-pult">
            <button class="strelka nazad" title="назад"><svg class="ikonka"><use href="#ikon-nazad"/></svg></button>
            <button class="strelka vpered" title="вперёд"><svg class="ikonka"><use href="#ikon-vpered"/></svg></button>
          </div>
        </div>
        <div class="banner-podpis">
          <p class="s-metka t-12 c-surik">LUMEN · 2026</p>
        </div>
      </div>
    </div>
  </section>

  <div class="lenta">
    <div class="lenta-trek">
      <?php for ($i = 0; $i < 2; $i++): ?>
      <div class="lenta-nabor">
        <p class="lenta-item s-metka t-14 c-sepia">«Красный шум» доступен для просмотра <span class="razdelitel">◆</span></p>
        <p class="lenta-item s-metka t-14 c-sepia">Премьера «Города на границе света» — 6 серий <span class="razdelitel">◆</span></p>
        <p class="lenta-item s-metka t-14 c-sepia">Бесплатный показ «Ночной смены» до конца недели <span class="razdelitel">◆</span></p>
        <p class="lenta-item s-metka t-14 c-sepia">В каталоге LUMEN теперь больше 500 сериалов <span class="razdelitel">◆</span></p>
      </div>
      <?php endfor; ?>
    </div>
  </div>

  <section id="novinki">
    <div class="container">
      <div class="verh">
        <div class="verh-tekst">
          <p class="s-metka t-14 c-surik">Страница 24 · что вышло на этой неделе</p>
          <p class="s-zagolovok t-48 w-700">Топ <span class="c-surik">новинок</span></p>
        </div>
        <div class="strelki">
          <button class="strelka nazad" title="назад"><svg class="ikonka"><use href="#ikon-nazad"/></svg></button>
          <button class="strelka vpered" title="вперёд"><svg class="ikonka"><use href="#ikon-vpered"/></svg></button>
        </div>
      </div>
      <div class="trek">
        <?php foreach ($novinki as $f): ?>
          <?php renderCard($f, genreClass($f['genre'], $genres), 'all', $favIds); ?>
        <?php endforeach; ?>
      </div>
      <div class="poloska"><div class="progress"></div></div>
    </div>
  </section>

  <section id="populyarnoe">
    <div class="container">
      <div class="verh">
        <div class="verh-tekst">
          <p class="s-metka t-14 c-surik">Страница 38 · каталог выпуска</p>
          <p class="s-zagolovok t-48 w-700">Сейчас <span class="c-surik">смотрят</span></p>
        </div>
        <a href="#novinki"><p class="s-metka t-14 c-siniy">Все новинки →</p></a>
      </div>
      <div class="zhanry">
        <?php foreach ($genres as $gName => $gInfo): ?>
          <a href="#" class="chip" data-zhanr="<?= htmlspecialchars($gInfo['key']) ?>">
            <span class="tochka tochka-<?= htmlspecialchars($gInfo['key']) ?>"></span>
            <p class="s-metka t-14 c-chernila"><?= htmlspecialchars($gName) ?> <span class="c-tuskly w-400"><?= (int)($counts[$gName] ?? 0) ?></span></p>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="setka">
        <?php foreach ($genres as $gName => $gInfo): ?>
          <?php foreach ($poZhanram[$gName] as $f): ?>
            <?php renderCard($f, $gInfo['class'], $gInfo['key'], $favIds); ?>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </div>
      <p class="net-nichego s-tekst t-16 c-sepia" hidden>По запросу ничего не нашлось.</p>
    </div>
  </section>

  <section>
    <div class="container">
      <div class="citata-plita">
        <div class="ornament citata-ornament"><svg class="citata-ornament-svg"><use href="#ris-ornament"/></svg></div>
        <p class="s-zagolovok t-48 w-700 c-siniy"><span class="bukvica">М</span>ы не смотрим кино — мы в нём немного живём. Поэтому хороший сериал заканчивается как переезд: всё знакомое, а света чуть меньше.</p>
        <p class="citata-podpis s-metka t-14 c-sepia">— из редакционной колонки, выпуск № 12</p>
      </div>
    </div>
  </section>

  <section id="podborki">
    <div class="container">
      <div class="verh">
        <div class="verh-tekst">
          <p class="s-metka t-14 c-surik">Страница 62 · личный лист зрителя</p>
          <p class="s-zagolovok t-48 w-700">Подобрано <span class="c-surik">для тебя</span></p>
        </div>
      </div>

      <div class="podbor-zakryt" <?= $u ? 'hidden' : '' ?>>
        <p class="s-zagolovok t-24 w-700 c-chernila">Рекомендации доступны только авторизованным зрителям</p>
        <p class="s-tekst t-16 c-sepia">Войди — и подборка начнёт учитывать твои вкусы и историю просмотров.</p>
        <a class="knopka-vhod" href="auth.php"><p class="s-metka t-14 c-belyy">Авторизоваться</p></a>
      </div>

      <div class="podbor-otkryt" <?= $u ? '' : 'hidden' ?>>
        <p class="podbor-opisanie s-tekst t-16 c-sepia">
          <?php if ($recoSource === 'genre' && $recoGenres): ?>
            Подобрано по жанрам из вашей истории просмотров: <?= e(implode(', ', $recoGenres)) ?>. Названия, которые продолжают вашу линию вечера.
          <?php else: ?>
            Пока нет истории просмотров — показываем лучшее по рейтингу LUMEN. Откройте любой фильм или сериал, и подборка начнёт учитывать ваши вкусы.
          <?php endif; ?>
        </p>
        <div class="podbor-setka">
          <?php foreach ($recent as $rc):
            $rcIsSer = (int)$rc['is_series'] === 1;
            $rcHref  = ($rcIsSer ? 'serial.php' : 'film.php') . '?id=' . (int)$rc['id'];
          ?>
          <a href="<?= e($rcHref) ?>" class="podbor-kartochka">
            <div class="podbor-poster <?= e(genreClass($rc['genre'], $genres)) ?>">
              <div class="foto-mesto">
                <?php if ($pst = getPoster($rc)): ?><img class="foto" src="<?= e($pst) ?>" alt="<?= e($rc['title']) ?>" loading="lazy"><?php endif; ?>
              </div>
              <p class="podbor-procent s-metka t-14 w-700 c-siniy"><?= number_format((float)$rc['rating_lumen'] * 10, 0) ?>%</p>
            </div>
            <div class="podbor-tekst">
              <p class="s-metka t-12 c-surik"><?= $recoSource === 'genre' ? 'По жанру' : 'По рейтингу' ?></p>
              <p class="s-zagolovok t-20 w-700"><?= e($rc['title']) ?></p>
              <p class="s-metka t-12 c-sepia"><span class="c-zoloto">★</span> <?= number_format((float)$rc['rating_lumen'], 1) ?> · <?= (int)$rc['year'] ?> · <?= e($rc['genre']) ?> · <?= e(getCardMeta($rc)) ?></p>
              <p class="s-tekst t-14 c-tuskly"><?= $recoSource === 'genre' ? 'Похоже на то, что вы смотрели раньше.' : 'Одно из самых высоких рейтингов каталога.' ?></p>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<script>
  const genresMap = <?= json_encode($genres, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/js/script-global.js"></script>
<script src="assets/js/index.js"></script>
</body>
</html>