<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

$u = current_user();
$uid = (int)$u['id'];
$action = $_POST['action'] ?? $_GET['action'] ?? 'toggle';
$filmId = (int)($_POST['film_id'] ?? $_GET['film_id'] ?? 0);

if ($action === 'list') {
    $ids = favorite_ids_for($uid);
    echo json_encode(['ok' => true, 'ids' => $ids]);
    exit;
}

if ($action === 'toggle') {
    if ($filmId < 1) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'bad_id']);
        exit;
    }
    $check = $pdo->prepare('SELECT id FROM film WHERE id = ? LIMIT 1');
    $check->execute([$filmId]);
    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'not_found']);
        exit;
    }
    $q = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND film_id = ? LIMIT 1');
    $q->execute([$uid, $filmId]);
    $row = $q->fetch();
    if ($row) {
        $pdo->prepare('DELETE FROM favorites WHERE id = ?')->execute([(int)$row['id']]);
        echo json_encode(['ok' => true, 'active' => false]);
    } else {
        $pdo->prepare('INSERT INTO favorites (user_id, film_id) VALUES (?, ?)')->execute([$uid, $filmId]);
        echo json_encode(['ok' => true, 'active' => true]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'bad_action']);