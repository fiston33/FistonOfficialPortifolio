<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/schema.php';

if (installed()) { exit('Already installed. Delete data/installed.lock to run the installer again.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name  = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass  = (string)($_POST['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
        $error = 'Enter your name, a valid email and a password of at least 8 characters.';
    } else {
        try {
            foreach (schema_sql(cfg('db_driver')) as $sql) {
                try { db()->exec($sql); }
                catch (PDOException $ex) { if (stripos($sql, 'CREATE INDEX') !== 0) throw $ex; } // index may already exist
            }
            q('INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?)',
              [$name, $email, password_hash($pass, PASSWORD_DEFAULT), 'admin', now()]);
            if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0775, true);
            file_put_contents(__DIR__ . '/data/installed.lock', date('c'));
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            flash('🎉 Portal installed! Welcome, ' . $name . '.');
            header('Location: admin.php'); exit;
        } catch (Throwable $ex) {
            $error = 'Setup failed: ' . $ex->getMessage() . ' (check the database settings in config.php)';
        }
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install · Client Portal</title><link rel="stylesheet" href="assets/style.css"></head>
<body><main class="auth">
<form method="post" class="card authbox">
  <div class="eyebrow">Setup · step 1 of 1</div>
  <h1>Install your portal</h1>
  <p class="mute">Database: <b><?= e(cfg('db_driver')) ?></b><?= cfg('db_driver') === 'mysql' ? ' · ' . e(cfg('db_name')) . '@' . e(cfg('db_host')) : '' ?>. Create your admin account:</p>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Your name<input name="name" required value="<?= e(cfg('site_name')) ?>"></label>
  <label>Admin email<input type="email" name="email" required></label>
  <label>Password (8+ characters)<input type="password" name="password" minlength="8" required></label>
  <button class="btn pri">Install portal →</button>
</form>
</main></body></html>
