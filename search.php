<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    echo json_encode(['ok' => true, 'items' => []]);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, title, genre, year, duration, age_rating, description,
            rating_lumen, is_series,
            (SELECT COUNT(*) FROM episodes e WHERE e.film_id = film.id) AS episode_count,
            (SELECT COUNT(DISTINCT e.season_number) FROM episodes e WHERE e.film_id = film.id) AS season_count
     FROM film
     WHERE title LIKE ? OR description LIKE ?
     ORDER BY rating_lumen DESC, id DESC
     LIMIT 30'
);
$like = '%' . $q . '%';
$stmt->execute([$like, $like]);
$rows = $stmt->fetchAll();

$items = [];
foreach ($rows as $r) {
    $items[] = [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'genre' => $r['genre'],
        'year' => (int)$r['year'],
        'duration' => (int)$r['duration'],
        'age_rating' => $r['age_rating'],
        'description' => mb_substr((string)$r['description'], 0, 160),
        'rating_lumen' => (float)$r['rating_lumen'],
        'is_series' => (int)$r['is_series'],
        'episode_count' => (int)$r['episode_count'],
        'season_count' => (int)$r['season_count'],
    ];
}

echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);