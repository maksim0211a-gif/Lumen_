<?php
require __DIR__ . '/db.php';

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function fmtFilmDuration(int $m): string {
    $h = intdiv($m, 60); $mm = $m % 60;
    if ($h && $mm) return "{$h} ч {$mm} мин";
    if ($h) return "{$h} ч";
    return "{$mm} мин";
}
function filmGenreClass(string $g): string {
    $c = ['Драма'=>'fon-drama','Комедия'=>'fon-komediya','Ужасы'=>'fon-uzhasy','Боевик'=>'fon-boevik','Фантастика'=>'fon-fantastika','Аниме'=>'fon-anime'];
    return $c[$g] ?? 'fon-triller';
}
function filmPoster(array $f): ?string {
    $p = 'assets/img/poster/' . (((int)$f['is_series'] === 1) ? '2-' : '1-') . (int)$f['id'] . '.jpg';
    return is_file(__DIR__ . '/' . $p) ? $p : null;
}

$filmId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$filmId || $filmId < 1) { http_response_code(404); exit('Фильм не найден. <a href="index.php">На главную</a>'); }
$stmt = $pdo->prepare('SELECT * FROM film WHERE id = ? LIMIT 1');
$stmt->execute([$filmId]);
$filmData = $stmt->fetch();
if (!$filmData || (int)$filmData['is_series'] === 1) { http_response_code(404); exit('Фильм не найден.'); }

$poster = filmPoster($filmData);
$trailerPath = 'assets/img/treler/' . (int)$filmData['id'] . '.mp4';
$trailerExists = is_file(__DIR__ . '/' . $trailerPath);
$posterClass = filmGenreClass($filmData['genre']);

$desc = trim((string)($filmData['description'] ?? ''));
$descFirst = $desc; $descSecond = '';
if (mb_strlen($desc) > 360) {
    $cut = mb_strpos($desc, ' ', 360);
    if ($cut !== false) { $descFirst = mb_substr($desc, 0, $cut); $descSecond = mb_substr($desc, $cut); }
}

$peopleStmt = $pdo->prepare("SELECT id,name,photo,bio,role,character_name,sort_order FROM people WHERE film_id = ? ORDER BY sort_order, name");
$peopleStmt->execute([$filmId]);
$credits = $peopleStmt->fetchAll();
$director = null; $cast = [];
foreach ($credits as $p) {
    if ($director === null && mb_stripos($p['role'], 'режисс') !== false) $director = $p;
    else $cast[] = $p;
}

$similarStmt = $pdo->prepare("SELECT f.*,
    (SELECT COUNT(DISTINCT e.season_number) FROM episodes e WHERE e.film_id=f.id) AS season_count,
    (SELECT COUNT(*) FROM episodes e WHERE e.film_id=f.id) AS episode_count
    FROM film f WHERE f.genre = ? AND f.id <> ? ORDER BY f.rating_lumen DESC, f.id DESC LIMIT 6");
$similarStmt->execute([$filmData['genre'], $filmId]);
$similar = $similarStmt->fetchAll();

$u = current_user();
$favIds = $u ? favorite_ids_for((int)$u['id']) : [];
$isFav = in_array((int)$filmData['id'], $favIds, true);

if ($u) {
    history_touch((int)$u['id'], (int)$filmData['id']);
}


$ratings = [
    ['label'=>'LUMEN','value'=>$filmData['rating_lumen']],
    ['label'=>'TOMATO','value'=>$filmData['rating_tomato']],
    ['label'=>'IMDb','value'=>$filmData['rating_imdb']],
    ['label'=>'Зрители','value'=>$filmData['rating_viewers']],
];
$mainRating = (float)($filmData['rating_lumen'] ?? 0);
$ratingWidth = max(0, min(100, $mainRating * 10));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LUMEN — <?= e($filmData['title']) ?></title>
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
<link rel="stylesheet" href="assets/css/film.css">
</head>
<body>

<?php include __DIR__ . '/icons.php'; ?>
<?php include __DIR__ . '/header.php'; ?>

<main>
  <section class="film-section-kroshki">
    <div class="container"><div class="kroshki">
      <a href="index.php"><p class="s-metka t-16 c-tuskly">Главная</p></a>
      <p class="razdelitel s-metka t-14">◆</p>
      <a href="index.php#novinki"><p class="s-metka t-16 c-tuskly">Фильмы</p></a>
      <p class="razdelitel s-metka t-14">◆</p>
      <p class="s-metka t-16 c-chernila w-700"><?= e($filmData['title']) ?></p>
    </div></div>
  </section>

  <section class="film-plita">
    <div class="container"><div class="film-verh">
      <div class="film-poster <?= e($posterClass) ?>">
        <div class="foto-mesto">
          <?php if ($poster): ?><img class="foto" src="<?= e($poster) ?>" alt="<?= e($filmData['title']) ?> — постер"><?php endif; ?>
          <div class="foto-podskazka"><svg class="ikonka"><use href="#ikon-foto"/></svg><p class="s-metka t-12">место для постера</p></div>
        </div>
        <p class="vod-znak s-metka t-12">LUMEN</p>
        <p class="vozrast s-metka t-14 w-700"><?= e($filmData['age_rating']) ?></p>
      </div>
      <div class="film-tekst">
        <div class="film-zagolovok"><p class="s-zagolovok t-72 w-700"><?= e($filmData['title']) ?></p></div>
        <div class="film-dannye">
          <p class="s-metka t-16 c-sepia"><?= e($filmData['genre']) ?></p><span class="razdelitel">◆</span>
          <p class="s-metka t-16 c-sepia"><?= (int)$filmData['year'] ?></p><span class="razdelitel">◆</span>
          <p class="s-metka t-16 c-sepia"><?= e(fmtFilmDuration((int)$filmData['duration'])) ?></p><span class="razdelitel">◆</span>
          <p class="s-metka t-16 c-surik w-700"><?= e($filmData['age_rating']) ?></p>
        </div>
        <div class="film-opisanie">
          <p class="s-tekst t-16"><?= e($descFirst) ?></p>
          <?php if ($descSecond !== ''): ?><p class="s-tekst t-16"><?= e(trim($descSecond)) ?></p><?php endif; ?>
        </div>
        <div class="film-pult">
          <button class="knopka knopka-osnova" type="button"><svg class="ikonka"><use href="#ikon-pley"/></svg><p class="s-metka t-14">Смотреть</p></button>
          <button class="knopka knopka-vtor<?= $isFav ? ' aktiv' : '' ?>" type="button" data-fav-id="<?= (int)$filmData['id'] ?>">
            <svg class="ikonka"><use href="#ikon-plyus"/></svg><p class="s-metka t-14"><?= $isFav ? 'В списке ✓' : 'В мой список' ?></p>
          </button>
          <a href="#treyler" class="knopka knopka-vtor"><p class="s-metka t-14">Трейлер</p></a>
        </div>
      </div>
    </div></div>
  </section>

  <section id="treyler"><div class="container">
    <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 2 · официальный ролик</p><p class="s-zagolovok t-48 w-700">Трейлер <span class="c-surik">фильма</span></p></div><p class="s-metka t-14 c-sepia"><?= $trailerExists ? 'Официальный трейлер' : 'Видео появится позже' ?></p></div>
    <div class="treyler-blok"><div class="treyler-okno"><div class="video-mesto">
      <?php if ($trailerExists): ?><video class="video" src="<?= e($trailerPath) ?>" autoplay muted loop controls playsinline preload="auto"></video><?php endif; ?>
      <div class="video-podskazka"><svg class="ikonka ikonka-pley"><use href="#ikon-pley"/></svg><p class="s-metka t-16">место для трейлера</p><p class="s-metka t-12">трейлер пока не добавлен</p></div>
    </div></div>
    <div class="treyler-podpis"><div class="ornament"><svg><use href="#ris-ornament"/></svg></div><p class="s-metka t-12 c-sepia">LUMEN · <?= (int)$filmData['year'] ?></p></div></div>
  </div></section>

  <section id="otsenki"><div class="container">
    <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 3 · мнение прессы и зрителя</p><p class="s-zagolovok t-48 w-700">Оценки <span class="c-surik">и награды</span></p></div></div>
    <div class="otsenki-ryad">
      <div class="otsenki-plita"><p class="plita-zagolovok s-metka t-14 c-sepia">Рейтинги</p><div class="reytingi-polosa">
        <?php foreach ($ratings as $r): if ($r['value'] === null) continue; ?>
        <div class="reyting">
          <div class="reyting-znach">
            <?php if ($r['label']==='LUMEN'): ?><svg class="ikonka zvezda reyting-zvezda"><use href="#ikon-zvezda"/></svg><?php endif; ?>
            <p class="s-zagolovok t-32 w-700 chislo"><?= number_format((float)$r['value'], 1) ?></p>
            <p class="s-metka t-12 c-tuskly">/10</p>
          </div>
          <p class="s-metka t-12 c-sepia"><?= e($r['label']) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="otsenka-shkala"><div class="otsenka-zapolnenie" data-w="<?= e($ratingWidth) ?>"></div></div>
      <div class="otsenka-niz"><p class="s-metka t-12 c-surik"><?= $mainRating >= 8 ? 'Отлично' : 'Оценка зрителей' ?></p><p class="s-metka t-12 c-tuskly">Рейтинги из базы LUMEN</p></div>
      </div>
      <div class="nagrady-plita"><p class="plita-zagolovok s-metka t-14 c-sepia">Награды и номинации</p><div class="nagrady-ryad">
        <div class="nagrada"><svg class="nagrada-znak"><use href="#znak-nagrada"/></svg><div class="nagrada-tekst"><p class="s-metka t-12 c-surik">Победитель</p><p class="s-zagolovok t-20 w-700">Лучший звук</p><p class="s-metka t-12 c-tuskly">«Окно в Европу» · 2026</p></div></div>
        <div class="nagrada"><svg class="nagrada-znak"><use href="#znak-nagrada"/></svg><div class="nagrada-tekst"><p class="s-metka t-12 c-surik">Победитель</p><p class="s-zagolovok t-20 w-700">Лучшая женская роль</p><p class="s-metka t-12 c-tuskly">Екатерина Стулова · 2026</p></div></div>
        <div class="nagrada"><svg class="nagrada-znak"><use href="#znak-nagrada"/></svg><div class="nagrada-tekst"><p class="s-metka t-12 c-sepia">Номинация</p><p class="s-zagolovok t-20 w-700">Лучший триллер года</p><p class="s-metka t-12 c-tuskly">Ассоциация кинокритиков</p></div></div>
      </div></div>
    </div>
  </div></section>

  <section id="aktory"><div class="container">
    <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 4 · лица фильма</p><p class="s-zagolovok t-48 w-700">Актёры <span class="c-surik">и съёмочная группа</span></p></div><div class="strelki"><button class="strelka nazad" title="назад"><svg class="ikonka"><use href="#ikon-nazad"/></svg></button><button class="strelka vpered" title="вперёд"><svg class="ikonka"><use href="#ikon-vpered"/></svg></button></div></div>
    <?php if ($director): ?>
    <div class="sozdatel">
      <div class="sozdatel-portret"><div class="foto-mesto"><?php $dp='assets/img/photo/'.(int)$director['id'].'.jpg'; if (is_file(__DIR__.'/'.$dp)): ?><img class="foto" src="<?= e($dp) ?>" alt="<?= e($director['name']) ?>"><?php endif; ?><div class="foto-podskazka"><svg class="ikonka"><use href="#ikon-foto"/></svg><p class="s-metka t-12">фото</p></div></div></div>
      <div class="sozdatel-tekst"><p class="shtamp s-metka t-12 w-700"><?= e($director['role']) ?></p><p class="s-zagolovok t-48 w-700"><?= e($director['name']) ?></p><?php if (!empty($director['bio'])): ?><p class="s-tekst t-16 c-sepia"><?= e($director['bio']) ?></p><?php endif; ?></div>
      <a href="#aktory" class="sozdatel-ssylka"><p class="s-metka t-14 c-siniy">Съёмочная группа →</p></a>
    </div>
    <?php endif; ?>
    <div class="trek aktory-trek">
      <?php foreach ($cast as $person): ?>
      <div class="kartochka-akt <?= mb_stripos($person['role'], 'акт') === false ? 'gruppa' : '' ?>">
        <div class="portret"><div class="foto-mesto"><?php $pp='assets/img/photo/'.(int)$person['id'].'.jpg'; if (is_file(__DIR__.'/'.$pp)): ?><img class="foto" src="<?= e($pp) ?>" alt="<?= e($person['name']) ?>" loading="lazy"><?php endif; ?><div class="foto-podskazka"><svg class="ikonka"><use href="#ikon-foto"/></svg><p class="s-metka t-12">фото</p></div></div></div>
        <div class="akt-podpis"><p class="akt-imya s-zagolovok t-20 w-700"><?= e($person['name']) ?></p><p class="s-metka t-12 c-sepia"><?= e($person['character_name'] ?: $person['role']) ?></p></div>
      </div>
      <?php endforeach; ?>
      <?php if (!$director && !$cast): ?><p class="komanda-net s-tekst t-16">Информация пока не добавлена.</p><?php elseif (!$cast): ?><p class="komanda-net s-tekst t-16">Остальные участники пока не добавлены.</p><?php endif; ?>
    </div>
  </div></section>

  <section id="pohozhie"><div class="container">
    <div class="verh"><div class="verh-tekst"><p class="s-metka t-14 c-surik">Лист 5 · тот же жанр</p><p class="s-zagolovok t-48 w-700">Похожие <span class="c-surik">истории</span></p></div></div>
    <div class="setka">
      <?php foreach ($similar as $s):
        $sp = filmPoster($s); $sc = filmGenreClass($s['genre']);
        $sm = (int)$s['is_series'] === 1 ? ((int)$s['episode_count'].' сер.') : fmtFilmDuration((int)$s['duration']);
      ?>
      <a href="<?= (int)$s['is_series'] === 1 ? 'serial.php' : 'film.php' ?>?id=<?= (int)$s['id'] ?>" class="kartochka">
        <div class="poster <?= e($sc) ?>">
          <div class="foto-mesto"><?php if ($sp): ?><img class="foto" src="<?= e($sp) ?>" alt="<?= e($s['title']) ?>" loading="lazy"><?php endif; ?></div>
          <p class="reitings s-metka t-14 w-700"><span class="zvezda">★</span> <?= number_format((float)$s['rating_lumen'], 1) ?></p>
          <p class="vod-znak s-metka t-12">LUMEN</p>
          <div class="poster-podpis"><p class="s-metka t-14 c-belyy"><?= e($s['genre']) ?> · <?= (int)$s['year'] ?></p></div>
        </div>
        <div class="podpis"><p class="nazvanie s-zagolovok t-24 w-700"><?= e($s['title']) ?></p><div class="meta"><p class="s-metka t-12 c-siniy"><?= e($sm) ?></p><p class="s-metka t-12 c-tuskly"><?= e($s['age_rating']) ?></p></div></div>
      </a>
      <?php endforeach; ?>
      <?php if (!$similar): ?><p class="komanda-net s-tekst t-16">Пока нет похожих.</p><?php endif; ?>
    </div>
  </div></section>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<script src="assets/js/script-global.js"></script>
<script src="assets/js/film.js"></script>
</body>
</html>