<?php
require __DIR__ . '/db.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'needAuth' => true, 'message' => 'Нужно войти']);
    exit;
}
$filmId = filter_input(INPUT_POST, 'film_id', FILTER_VALIDATE_INT);
if (!$filmId || $filmId < 1) {
    echo json_encode(['ok' => false, 'message' => 'Неверный id']);
    exit;
}
$userId = (int)$_SESSION['user_id'];

$check = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND film_id = ? LIMIT 1');
$check->execute([$userId, $filmId]);
$exists = $check->fetch(PDO::FETCH_ASSOC);

if ($exists) {
    $del = $pdo->prepare('DELETE FROM favorites WHERE id = ?');
    $del->execute([(int)$exists['id']]);
    echo json_encode(['ok' => true, 'active' => false]);
} else {
    $ins = $pdo->prepare('INSERT INTO favorites (user_id, film_id) VALUES (?, ?)');
    $ins->execute([$userId, $filmId]);
    echo json_encode(['ok' => true, 'active' => true]);
}