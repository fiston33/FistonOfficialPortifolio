<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_admin();

const SOCIALS = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'github' => 'GitHub', 'x' => 'X (Twitter)'];
const CATS = ['Announcement', 'Project Launch', 'Tutorial', 'Tech Tips', 'Behind the Scenes'];

function setting(string $k, ?string $v = null): ?string {
    if ($v === null) return q('SELECT v FROM settings WHERE k = ?', [$k])->fetchColumn() ?: null;
    q('DELETE FROM settings WHERE k = ?', [$k]);
    q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
    return $v;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A video bigger than post_max_size arrives with an empty $_POST, so explain that instead of a CSRF error
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('⚠ That upload is larger than your server allows (post_max_size = ' . ini_get('post_max_size') . '). Compress the video or add it as a YouTube link.');
        header('Location: admin.php'); exit;
    }
    check_csrf();
    $do = $_POST['do'] ?? '';
    $title = trim((string)($_POST['title'] ?? ''));

    if ($do === 'news') {
        $body = trim((string)($_POST['body'] ?? ''));
        $cat = in_array($_POST['category'] ?? '', CATS, true) ? $_POST['category'] : 'Announcement';
        if ($title === '' || $body === '') flash('⚠ Add a headline and some text.');
        else { q('INSERT INTO posts (type, title, category, body, created_at) VALUES (?, ?, ?, ?, ?)', ['news', $title, $cat, $body, now()]); flash('✓ News published.'); }
    }

    if ($do === 'video_link') {
        $url = safe_url(trim((string)($_POST['url'] ?? '')));
        $kind = ($_POST['kind'] ?? '') === 'short' ? 'short' : 'long';
        if ($title === '' || $url === '') flash('⚠ Add a title and a link starting with https://');
        else { q('INSERT INTO posts (type, kind, title, body, video_url, created_at) VALUES (?, ?, ?, ?, ?, ?)', ['video', $kind, $title, trim((string)($_POST['body'] ?? '')) ?: null, $url, now()]); flash('✓ Video link added.'); }
    }

    if ($do === 'video_upload') {
        $kind = ($_POST['kind'] ?? '') === 'short' ? 'short' : 'long';
        $f = $_FILES['video'] ?? null;
        $max = (int)cfg('max_upload_mb') * 1024 * 1024;
        $allowed = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov', 'video/ogg' => 'ogv'];
        if ($title === '' || !$f || $f['error'] === UPLOAD_ERR_NO_FILE) flash('⚠ Add a title and choose a video file.');
        elseif ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) flash('⚠ The video is larger than your server allows (upload_max_filesize = ' . ini_get('upload_max_filesize') . ').');
        elseif ($f['error'] !== UPLOAD_ERR_OK) flash('⚠ Upload failed (error code ' . (int)$f['error'] . ').');
        elseif ($f['size'] > $max) flash('⚠ Max video size is ' . cfg('max_upload_mb') . ' MB.');
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset($allowed[$mime])) flash('⚠ Please upload MP4, WebM or MOV video (got ' . e($mime) . ').');
            else {
                $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name)) {
                    q('INSERT INTO posts (type, kind, title, body, video_path, created_at) VALUES (?, ?, ?, ?, ?, ?)', ['video', $kind, $title, trim((string)($_POST['body'] ?? '')) ?: null, 'uploads/' . $name, now()]);
                    flash('✓ Video uploaded and published.');
                } else flash('⚠ Could not save the file. Make sure the uploads/ folder is writable.');
            }
        }
    }

    if ($do === 'delete') {
        $p = q('SELECT id, video_path FROM posts WHERE id = ?', [(int)($_POST['id'] ?? 0)])->fetch();
        if ($p) {
            q('DELETE FROM reactions WHERE post_id = ?', [$p['id']]);
            q('DELETE FROM comments WHERE post_id = ?', [$p['id']]);
            q('DELETE FROM posts WHERE id = ?', [$p['id']]);
            if ($p['video_path'] && preg_match('~^uploads/[\w.-]+$~', $p['video_path'])) @unlink(__DIR__ . '/' . $p['video_path']);
            flash('Post deleted.');
        }
    }

    if ($do === 'settings') {
        $s = [];
        foreach (SOCIALS as $k => $_) { $v = safe_url(trim((string)($_POST['soc'][$k] ?? ''))); if ($v) $s[$k] = $v; }
        setting('socials', json_encode($s));
        $em = trim((string)($_POST['email'] ?? ''));
        setting('email', filter_var($em, FILTER_VALIDATE_EMAIL) ? $em : '');
        flash('✓ Settings saved.');
    }
    header('Location: admin.php'); exit;
}

$stats = [
    'Clients'   => q("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn(),
    'Posts'     => q('SELECT COUNT(*) FROM posts')->fetchColumn(),
    'Reactions' => q('SELECT COUNT(*) FROM reactions')->fetchColumn(),
    'Comments'  => q('SELECT COUNT(*) FROM comments')->fetchColumn(),
    'Unread'    => q("SELECT COUNT(*) FROM messages m JOIN users s ON s.id = m.sender_id WHERE s.role = 'client' AND m.read_at IS NULL")->fetchColumn(),
];
$posts = q('SELECT p.*, (SELECT COUNT(*) FROM reactions r WHERE r.post_id = p.id) nr, (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) nc FROM posts p ORDER BY p.id DESC LIMIT 100')->fetchAll();
$clients = q("SELECT id, name, email, phone, created_at, last_seen FROM users WHERE role = 'client' ORDER BY id DESC LIMIT 100")->fetchAll();
$soc = json_decode(setting('socials') ?? '{}', true) ?: [];

head('Admin', 'admin');
?>
<section class="hero-mini"><div><div class="eyebrow">Dashboard</div><h1>Hello, <?= e(explode(' ', me()['name'])[0]) ?> 👋</h1></div></section>

<div class="stats">
  <?php foreach ($stats as $k => $v): ?><div class="card stat"><b><?= (int)$v ?></b><span><?= $k ?></span></div><?php endforeach; ?>
</div>

<div class="admin-grid">
  <form class="card form" method="post" enctype="multipart/form-data">
    <h3>🎬 Upload a video</h3>
    <?= csrf_field() ?><input type="hidden" name="do" value="video_upload">
    <input name="title" placeholder="Video title" required>
    <select name="kind"><option value="short">⚡ Short (vertical 9:16)</option><option value="long">🎬 Long (horizontal 16:9)</option></select>
    <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" required>
    <textarea name="body" placeholder="Description (optional)"></textarea>
    <p class="mute small">Up to <?= (int)cfg('max_upload_mb') ?> MB · server limit: <?= e(ini_get('upload_max_filesize')) ?></p>
    <button class="btn pri">Upload & publish</button>
  </form>

  <form class="card form" method="post">
    <h3>🔗 Add a video link</h3>
    <?= csrf_field() ?><input type="hidden" name="do" value="video_link">
    <input name="title" placeholder="Video title" required>
    <input name="url" placeholder="https://youtube.com/watch?v=…" required>
    <select name="kind"><option value="long">🎬 Long</option><option value="short">⚡ Short</option></select>
    <textarea name="body" placeholder="Description (optional)"></textarea>
    <button class="btn pri">Add video</button>
  </form>

  <form class="card form" method="post">
    <h3>📰 Publish news</h3>
    <?= csrf_field() ?><input type="hidden" name="do" value="news">
    <input name="title" placeholder="Headline" required>
    <select name="category"><?php foreach (CATS as $c): ?><option><?= $c ?></option><?php endforeach; ?></select>
    <textarea name="body" rows="6" placeholder="Write your story…" required></textarea>
    <button class="btn pri">Publish</button>
  </form>

  <form class="card form" method="post">
    <h3>🌐 Social links</h3>
    <?= csrf_field() ?><input type="hidden" name="do" value="settings">
    <?php foreach (SOCIALS as $k => $label): ?>
      <label class="small"><?= $label ?><input name="soc[<?= $k ?>]" value="<?= e($soc[$k] ?? '') ?>" placeholder="https://"></label>
    <?php endforeach; ?>
    <label class="small">Public email<input name="email" type="email" value="<?= e(setting('email') ?? '') ?>"></label>
    <p class="mute small">These show on your portfolio homepage. WhatsApp (+<?= e(cfg('whatsapp')) ?>) is always shown.</p>
    <button class="btn pri">Save</button>
  </form>
</div>

<section class="card table-card">
  <h3>All posts</h3>
  <?php if (!$posts): ?><p class="mute">No posts yet.</p><?php else: ?>
  <table><thead><tr><th>Title</th><th>Type</th><th>❤️</th><th>🗨️</th><th>Date</th><th></th></tr></thead><tbody>
  <?php foreach ($posts as $p): ?>
    <tr><td><a href="post.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></td>
      <td><?= $p['type'] === 'news' ? '📰 ' . e($p['category']) : ($p['kind'] === 'short' ? '⚡ Short' : '🎬 Video') ?></td>
      <td><?= (int)$p['nr'] ?></td><td><?= (int)$p['nc'] ?></td><td class="mute"><?= e(ago($p['created_at'])) ?></td>
      <td><form method="post" onsubmit="return confirm('Delete this post?')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="link danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>

<section class="card table-card">
  <h3>Clients</h3>
  <?php if (!$clients): ?><p class="mute">No clients yet. Share <b><?= e(($_SERVER['HTTP_HOST'] ?? 'yourdomain.com') . dirname($_SERVER['SCRIPT_NAME'])) ?>/register.php</b></p><?php else: ?>
  <table><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th></th></tr></thead><tbody>
  <?php foreach ($clients as $c): ?>
    <tr><td><?= e($c['name']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['phone'] ?: '—') ?></td><td class="mute"><?= e(ago($c['created_at'])) ?></td>
      <td><a class="btn ghost sm" href="chat.php?c=<?= (int)$c['id'] ?>">Chat</a></td></tr>
  <?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>
<?php foot();
