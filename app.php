<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require __DIR__ . '/db.php';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fmtFilmDuration(int $minutes): string {
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    if ($hours && $mins) return "{$hours} ч {$mins} мин";
    if ($hours) return "{$hours} ч";
    return "{$mins} мин";
}

function pluralForm(int $number, string $one, string $few, string $many): string {
    $n = abs($number) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) return $many;
    if ($n1 > 1 && $n1 < 5) return $few;
    if ($n1 === 1) return $one;
    return $many;
}

function filmGenreClass(string $genre): string {
    $classes = [
        'Драма'=>'fon-drama', 'Комедия'=>'fon-komediya', 'Ужасы'=>'fon-uzhasy',
        'Боевик'=>'fon-boevik', 'Фантастика'=>'fon-fantastika', 'Аниме'=>'fon-anime'
    ];
    return $classes[$genre] ?? 'fon-triller';
}

function filmPoster(array $film): ?string {
    $path = 'assets/img/poster/' . (((int)$film['is_series'] === 1) ? '2-' : '1-') . (int)$film['id'] . '.jpg';
    return is_file(__DIR__ . '/' . $path) ? $path : null;
}

function isAuth(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isAuth() && !empty($_SESSION['is_admin']);
}

function getUserAvatar(): ?string {
    if (!isAuth()) return null;
    $avatarId = (int)($_SESSION['avatar_id'] ?? 0);
    $path = 'assets/img/avatar/' . $avatarId . '.jpg';
    return is_file(__DIR__ . '/' . $path) ? $path : null;
}
?>