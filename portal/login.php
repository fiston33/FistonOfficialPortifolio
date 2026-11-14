<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$next = (string)($_GET['next'] ?? $_POST['next'] ?? 'index.php');
if (!preg_match('~^[a-z0-9_./?=&%#-]*$~i', $next) || str_contains($next, '//')) $next = 'index.php'; // local redirects only
$next = basename(parse_url($next, PHP_URL_PATH) ?: 'index.php') . (($qs = parse_url($next, PHP_URL_QUERY)) ? '?' . $qs : '');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass  = (string)($_POST['password'] ?? '');
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
    if ($_SESSION['tries'] > 10) {
        $error = 'Too many attempts. Please wait a few minutes and try again.';
    } else {
        $u = q('SELECT id, password_hash FROM users WHERE email = ?', [$email])->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            $_SESSION['tries'] = 0;
            header('Location: ' . $next); exit;
        }
        $error = 'Wrong email or password.';
    }
}
if (me()) { header('Location: index.php'); exit; }
head('Log in');
?>
<div class="auth">
  <form method="post" class="card authbox">
    <div class="eyebrow">Client Portal</div>
    <h1>Welcome back</h1>
    <p class="mute">Log in to chat, react and follow your project.</p>
    <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Email<input type="email" name="email" required autofocus></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn pri">Log in →</button>
    <p class="mute small">New here? <a href="register.php">Create an account</a></p>
  </form>
</div>
<?php foot();
