<?php
if (!function_exists('e')) {
    function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
if (!function_exists('current_user')) {
    // если вдруг header.php подключат без db.php — не падаем
    function current_user(): ?array { return $_SESSION['user'] ?? null; }
    function avatar_path(?array $user): ?string {
        if (!$user) return null;
        $n = (int)($user['avatar_number'] ?? 0);
        if ($n < 1 || $n > 15) return null;
        $p = 'assets/img/avatar/' . $n . '.jpg';
        return is_file(__DIR__ . '/' . $p) ? $p : null;
    }
}
$__u = current_user();
$__av = avatar_path($__u);
$__href = $__u ? 'kabinet.php' : 'auth.php';
?>
<header>
  <div class="container">
    <div class="polosa-verh">
      <p class="s-metka t-12 c-sepia">Выпуск № 12 · Октябрь 2026</p>
      <p class="s-metka t-12 c-surik">Кино · Сериалы · Онлайн-кинотеатр</p>
    </div>
    <div class="panel">
      <a href="index.php" class="logo">
        <svg class="logo-znak"><use href="#znak-lumen"/></svg>
        <span class="logo-slovo s-zagolovok t-32 w-700">LUMEN</span>
      </a>
      <nav class="nav">
        <a href="index.php#novinki"><p class="s-metka t-14 c-chernila">Новинки</p></a>
        <a href="index.php#populyarnoe"><p class="s-metka t-14 c-chernila">Популярное</p></a>
        <a href="index.php#podborki"><p class="s-metka t-14 c-chernila">Подборки</p></a>
      </nav>
      <div class="poisk">
        <svg class="ikonka"><use href="#ikon-poisk"/></svg>
        <input type="text" id="poisk-input" placeholder="Фильм, сериал, актёр…" autocomplete="off">
      </div>
      <a href="<?= $__href ?>" class="avatar" title="кабинет зрителя">
        <?php if ($__av): ?>
          <img src="<?= e($__av) ?>" alt="avatar">
        <?php else: ?>
          <svg class="ikonka"><use href="#ikon-chelovek"/></svg>
        <?php endif; ?>
      </a>
    </div>
  </div>
  <div class="skroll-polosa"></div>
</header>