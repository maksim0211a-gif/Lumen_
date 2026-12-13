<?php
// Подключение к БД LUMEN и запуск сессии.

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

$DB_HOST = '127.0.0.1';
$DB_PORT = '3306';
$DB_NAME = 'Lumen';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Не удалось подключиться к базе данных: ' . htmlspecialchars($e->getMessage()));
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function is_logged_in(): bool {
    return current_user() !== null;
}
function avatar_path(?array $user): ?string {
    if (!$user) return null;
    $n = (int)($user['avatar_number'] ?? 0);
    if ($n < 1 || $n > 15) return null;
    $path = 'assets/img/avatar/' . $n . '.jpg';
    return is_file(__DIR__ . '/' . $path) ? $path : null;
}
function favorite_ids_for(int $userId): array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT film_id FROM favorites WHERE user_id = ?');
    $stmt->execute([$userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function history_touch(int $userId, int $filmId): void {
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO view_history (user_id, film_id, viewed_at)
         VALUES (?, ?, NOW())
         ON DUPLICATE KEY UPDATE viewed_at = NOW()'
    );
    $stmt->execute([$userId, $filmId]);
}
function history_last_for(int $userId, int $limit = 3): array {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT f.* FROM view_history vh
         JOIN film f ON f.id = vh.film_id
         WHERE vh.user_id = ?
         ORDER BY vh.viewed_at DESC
         LIMIT ' . (int)$limit
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}