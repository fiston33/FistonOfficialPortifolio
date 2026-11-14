<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();
$u = me();

$clientId = $u['id'];
$threads = [];
if ($u['role'] === 'admin') {
    $threads = q("SELECT u.id, u.name, u.phone, u.last_seen,
                    (SELECT body FROM messages m WHERE m.client_id = u.id ORDER BY m.id DESC LIMIT 1) last_body,
                    (SELECT MAX(id) FROM messages m WHERE m.client_id = u.id) last_id,
                    (SELECT COUNT(*) FROM messages m WHERE m.client_id = u.id AND m.sender_id = u.id AND m.read_at IS NULL) unread
                  FROM users u WHERE u.role = 'client' ORDER BY last_id DESC, u.id DESC")->fetchAll();
    $clientId = (int)($_GET['c'] ?? ($threads[0]['id'] ?? 0));
}
$other = $u['role'] === 'admin'
    ? q("SELECT id, name, phone, last_seen FROM users WHERE id = ? AND role = 'client'", [$clientId])->fetch()
    : q("SELECT id, name, phone, last_seen FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetch();

head('Messages', 'chat');
?>
<div class="chat <?= $u['role'] === 'admin' ? 'with-side' : '' ?>">
  <?php if ($u['role'] === 'admin'): ?>
    <aside class="card threads">
      <h3>Clients <span class="mute">(<?= count($threads) ?>)</span></h3>
      <?php if (!$threads): ?><p class="mute small">No clients yet. Share your portal link!</p><?php endif; ?>
      <?php foreach ($threads as $t): ?>
        <a class="thread <?= $t['id'] == $clientId ? 'on' : '' ?>" href="?c=<?= (int)$t['id'] ?>">
          <span class="avatar"><?= e(initials($t['name'])) ?></span>
          <span class="tinfo"><b><?= e($t['name']) ?></b><small><?= e(mb_strimwidth((string)$t['last_body'], 0, 42, '…')) ?></small></span>
          <?php if ($t['unread']): ?><span class="count"><?= (int)$t['unread'] ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </aside>
  <?php endif; ?>

  <section class="card convo">
    <?php if (!$other): ?>
      <div class="empty"><b>No conversation selected</b><p class="mute">When clients join, their chats appear here.</p></div>
    <?php else: $online = $other['last_seen'] && time() - strtotime($other['last_seen']) < 120; ?>
      <div class="chead">
        <span class="avatar"><?= e(initials($other['name'])) ?></span>
        <div><b><?= e($other['name']) ?></b><small class="<?= $online ? 'online' : 'mute' ?>"><?= $online ? '● Online' : ($other['last_seen'] ? 'Last seen ' . e(ago($other['last_seen'])) : 'Offline') ?></small></div>
        <?php $wa = $u['role'] === 'admin' ? preg_replace('~\D~', '', (string)$other['phone']) : cfg('whatsapp'); if ($wa): ?>
          <a class="btn wa sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a>
        <?php endif; ?>
      </div>
      <div class="msgs" id="msgs" data-client="<?= (int)$clientId ?>" data-me="<?= (int)$u['id'] ?>"><div class="mute small center" id="loading">Loading messages…</div></div>
      <form class="composer" id="composer">
        <textarea name="body" rows="1" maxlength="4000" placeholder="Type a message…" required></textarea>
        <button class="btn pri" aria-label="Send">Send ➤</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php foot();
