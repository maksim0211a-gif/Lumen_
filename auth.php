<?php
require __DIR__ . '/db.php';

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$mode = $_GET['mode'] ?? 'login';
if (!in_array($mode, ['login', 'register'], true)) $mode = 'login';
$errors = [];

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

/* Быстрый вход */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_login'])) {
    $login = trim((string)$_POST['quick_login']);
    $stmt = $pdo->prepare('SELECT * FROM users WHERE login = ? LIMIT 1');
    $stmt->execute([$login]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['user'] = [
            'id' => (int)$user['id'], 'login' => $user['login'],
            'display_name' => $user['display_name'], 'role' => $user['role'],
            'avatar_number' => (int)$user['avatar_number'],
        ];
        header('Location: kabinet.php'); exit;
    }
    $errors[] = 'Пользователь не найден.';
}

/* Вход */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_login'])) {
    $login = trim((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    if ($login === '' || $pass === '') {
        $errors[] = 'Заполните логин и пароль.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE login = ? OR email = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($pass, $user['password_hash'])) {
            $errors[] = 'Неверный логин или пароль.';
        } else {
            $_SESSION['user'] = [
                'id' => (int)$user['id'], 'login' => $user['login'],
                'display_name' => $user['display_name'], 'role' => $user['role'],
                'avatar_number' => (int)$user['avatar_number'],
            ];
            header('Location: kabinet.php'); exit;
        }
    }
}

/* Регистрация */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_register'])) {
    $login = trim((string)($_POST['reg_login'] ?? ''));
    $email = trim((string)($_POST['reg_email'] ?? ''));
    $name = trim((string)($_POST['reg_name'] ?? ''));
    $pass = (string)($_POST['reg_password'] ?? '');
    $pass2 = (string)($_POST['reg_password2'] ?? '');

    if ($login === '' || $email === '' || $name === '' || $pass === '') $errors[] = 'Заполните все поля.';
    if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $login)) $errors[] = 'Логин: 3–32 символа, латиница, цифры и _.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Некорректный e-mail.';
    if (mb_strlen($pass) < 6) $errors[] = 'Пароль не короче 6 символов.';
    if ($pass !== $pass2) $errors[] = 'Пароли не совпадают.';

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE login = ? OR email = ? LIMIT 1');
        $check->execute([$login, $email]);
        if ($check->fetch()) {
            $errors[] = 'Логин или e-mail уже занят.';
        } else {
            $av = random_int(1, 15);
            $stmt = $pdo->prepare('INSERT INTO users (login, email, password_hash, display_name, role, avatar_number) VALUES (?, ?, ?, ?, "user", ?)');
            $stmt->execute([$login, $email, password_hash($pass, PASSWORD_DEFAULT), $name, $av]);
            $_SESSION['user'] = [
                'id' => (int)$pdo->lastInsertId(), 'login' => $login,
                'display_name' => $name, 'role' => 'user', 'avatar_number' => $av,
            ];
            header('Location: kabinet.php'); exit;
        }
    }
    $mode = 'register';
}

$seeds = $pdo->query("SELECT login, display_name, role FROM users WHERE login IN ('admin1','zritel1') ORDER BY role DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LUMEN — вход и регистрация</title>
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
<link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<?php include __DIR__ . '/icons.php'; ?>
<?php include __DIR__ . '/header.php'; ?>

<main>
  <section style="padding-top:0;">
    <div class="container">
      <div class="kroshki">
        <a href="index.php"><p class="s-metka t-16 c-tuskly">Главная</p></a>
        <p class="razdelitel s-metka t-14">◆</p>
        <p class="s-metka t-16 c-chernila w-700"><?= $mode === 'register' ? 'Регистрация' : 'Вход' ?></p>
      </div>

      <div class="vkhod">
        <div class="plita vkhod-plita">
          <div class="vkhod-zagolovok">
            <p class="s-metka t-12 c-surik">Лист 64 · доступ к кабинету</p>
            <p class="s-zagolovok t-48 w-700"><?= $mode === 'register' ? 'Создать' : 'Войти в' ?> <span class="c-surik">LUMEN</span></p>
            <div class="ornament"><svg><use href="#ris-ornament"/></svg></div>
          </div>

          <?php foreach ($errors as $err): ?>
            <div class="soobshchenie soobshchenie-oshibka"><p class="s-metka t-14"><?= e($err) ?></p></div>
          <?php endforeach; ?>

          <div class="vkladki-avtorizacii">
            <a href="auth.php?mode=login" class="vkladka-avtorizacii <?= $mode === 'login' ? 'active' : '' ?>"><p class="s-metka t-14">Вход</p></a>
            <a href="auth.php?mode=register" class="vkladka-avtorizacii <?= $mode === 'register' ? 'active' : '' ?>"><p class="s-metka t-14">Регистрация</p></a>
          </div>

          <?php if ($mode === 'login'): ?>
          <!-- Добавлен autocomplete="off" к форме и полям -->
          <form class="forma" method="post" action="auth.php?mode=login" autocomplete="off">
            <div class="pole">
              <p class="s-metka t-12 c-sepia">Логин или e-mail</p>
              <div class="pole-vvod"><input type="text" name="login" placeholder="admin1" required autocomplete="off"></div>
            </div>
            <div class="pole">
              <p class="s-metka t-12 c-sepia">Пароль</p>
              <!-- Для пароля используем new-password, чтобы браузер не подставлял старый -->
              <div class="pole-vvod"><input type="password" name="password" placeholder="••••••" required autocomplete="new-password"></div>
            </div>
            <div class="forma-itog">
              <button type="submit" name="do_login" value="1" class="knopka knopka-osnova"><p class="s-metka t-14 c-belyy">Войти</p></button>
            </div>
          </form>
          <?php else: ?>
          <!-- Добавлен autocomplete="off" к форме регистрации -->
          <form class="forma" method="post" action="auth.php?mode=register" autocomplete="off">
            <div class="forma-setka">
              <div class="pole"><p class="s-metka t-12 c-sepia">Логин</p><div class="pole-vvod"><input type="text" name="reg_login" required autocomplete="off"></div></div>
              <div class="pole"><p class="s-metka t-12 c-sepia">E-mail</p><div class="pole-vvod"><input type="email" name="reg_email" required autocomplete="off"></div></div>
              <div class="pole pole-shirokoe"><p class="s-metka t-12 c-sepia">Как вас называть</p><div class="pole-vvod"><input type="text" name="reg_name" required autocomplete="off"></div></div>
              <div class="pole"><p class="s-metka t-12 c-sepia">Пароль</p><div class="pole-vvod"><input type="password" name="reg_password" minlength="6" required autocomplete="new-password"></div></div>
              <div class="pole"><p class="s-metka t-12 c-sepia">Ещё раз</p><div class="pole-vvod"><input type="password" name="reg_password2" minlength="6" required autocomplete="new-password"></div></div>
            </div>
            <div class="forma-itog">
              <button type="submit" name="do_register" value="1" class="knopka knopka-osnova"><p class="s-metka t-14 c-belyy">Зарегистрироваться</p></button>
            </div>
          </form>
          <?php endif; ?>

          <div class="demovkhod">
            <p class="s-metka t-12 c-sepia">Быстрый вход для проверки</p>
            <div class="demovkhod-ryad">
              <?php foreach ($seeds as $s): ?>
              <form method="post" action="auth.php">
                <input type="hidden" name="quick_login" value="<?= e($s['login']) ?>">
                <button type="submit" class="demovkhod-knopka">
                  <p class="s-zagolovok t-20 w-700"><?= e($s['display_name']) ?></p>
                  <p class="s-metka t-12 c-tuskly"><?= e($s['login']) ?> · <?= $s['role'] === 'admin' ? 'админ' : 'зритель' ?></p>
                </button>
              </form>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>

<script src="assets/js/script-global.js"></script>
</body>
</html>