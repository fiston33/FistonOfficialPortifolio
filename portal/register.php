<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
if (me()) { header('Location: index.php'); exit; }

$error = ''; $old = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old = [
        'name'  => trim((string)($_POST['name'] ?? '')),
        'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
        'phone' => trim((string)($_POST['phone'] ?? '')),
    ];
    $pass = (string)($_POST['password'] ?? '');
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 120) $error = 'Please enter your name.';
    elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email.';
    elseif (strlen($pass) < 8) $error = 'Password must be at least 8 characters.';
    elseif ($old['phone'] !== '' && !preg_match('~^\+?[0-9 ()-]{7,20}$~', $old['phone'])) $error = 'Please enter a valid phone number.';
    elseif (q('SELECT 1 FROM users WHERE email = ?', [$old['email']])->fetch()) $error = 'An account with this email already exists. Try logging in.';
    else {
        q('INSERT INTO users (name, email, phone, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)',
          [$old['name'], $old['email'], $old['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT), 'client', now()]);
        $id = (int)db()->lastInsertId();
        // Friendly welcome message from the admin, so the chat is never empty
        $admin = q("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
        if ($admin) q('INSERT INTO messages (client_id, sender_id, body, created_at) VALUES (?, ?, ?, ?)',
                      [$id, $admin, "Hi {$old['name']}! 👋 Welcome to my client portal. Tell me about your project here, and I'll reply as soon as possible.", now()]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        flash('Account created. Welcome!');
        header('Location: chat.php'); exit;
    }
}
head('Join');
?>
<div class="auth">
  <form method="post" class="card authbox">
    <div class="eyebrow">Client Portal</div>
    <h1>Create your account</h1>
    <p class="mute">Chat with me directly, react to updates and comment on news & videos.</p>
    <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label>Full name<input name="name" required value="<?= e($old['name']) ?>"></label>
    <label>Email<input type="email" name="email" required value="<?= e($old['email']) ?>"></label>
    <label>WhatsApp / phone (optional)<input name="phone" placeholder="+250 7xx xxx xxx" value="<?= e($old['phone']) ?>"></label>
    <label>Password (8+ characters)<input type="password" name="password" minlength="8" required></label>
    <button class="btn pri">Create account →</button>
    <p class="mute small">Already have one? <a href="login.php">Log in</a></p>
  </form>
</div>
<?php foot();
