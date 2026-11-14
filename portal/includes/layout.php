<?php
function head(string $title, string $active = ''): void {
    $u = me();
    $links = [['index.php', 'Feed', 'feed'], ['chat.php', 'Messages', 'chat']];
    if ($u && $u['role'] === 'admin') $links[] = ['admin.php', 'Admin', 'admin'];
    $unread = 0;
    if ($u) {
        $unread = $u['role'] === 'admin'
            ? (int)q('SELECT COUNT(*) FROM messages m JOIN users s ON s.id = m.sender_id WHERE s.role = ? AND m.read_at IS NULL', ['client'])->fetchColumn()
            : (int)q('SELECT COUNT(*) FROM messages WHERE client_id = ? AND sender_id <> ? AND read_at IS NULL', [$u['id'], $u['id']])->fetchColumn();
    }
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(cfg('site_name')) ?> Portal</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
<meta name="csrf" content="<?= csrf() ?>">
<script>try{const t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
</head>
<body>
<header class="top"><div class="wrap nav">
  <a class="logo" href="../">fiston<span>.</span>dev <small>portal</small></a>
  <nav class="links">
    <?php foreach ($links as [$href, $label, $key]): ?>
      <a href="<?= $href ?>" class="<?= $active === $key ? 'on' : '' ?>"><?= $label ?><?php if ($key === 'chat' && $unread): ?> <span class="count"><?= $unread ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="navr">
    <button class="iconbtn" id="themeBtn" aria-label="Toggle theme">☀</button>
    <?php if ($u): ?>
      <span class="avatar sm" title="<?= e($u['name']) ?>"><?= e(initials($u['name'])) ?></span>
      <form method="post" action="logout.php" class="inline"><?= csrf_field() ?><button class="btn ghost sm">Log out</button></form>
    <?php else: ?>
      <a class="btn ghost sm" href="login.php">Log in</a><a class="btn pri sm" href="register.php">Join</a>
    <?php endif; ?>
  </div>
</div></header>
<main class="wrap page">
<?php if ($f = flash()): ?><div class="flash"><?= e($f) ?></div><?php endif;
}

function foot(): void { ?>
</main>
<a class="wa-fab" href="https://wa.me/<?= e(cfg('whatsapp')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
<svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2z"/><path d="M16.6 14.2c-.3-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 12 12 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.7-1.2s.2-1.1.1-1.2-.2-.2-.5-.3z"/></svg></a>
<footer class="wrap foot">© <?= date('Y') ?> <?= e(cfg('site_name')) ?> · WhatsApp +<?= e(cfg('whatsapp')) ?></footer>
<script src="assets/app.js"></script>
</body></html>
<?php }

/** One post card (news or video) with reactions and comment count. */
function post_card(array $p, array $counts, ?string $mine, int $ncomments, bool $full = false): void {
    $isVideo = $p['type'] === 'video'; ?>
<article class="card post <?= $isVideo ? 'video ' . e($p['kind'] ?: 'long') : 'news' ?>" id="post-<?= (int)$p['id'] ?>">
  <?php if ($isVideo): ?>
    <div class="frame">
      <?php if ($p['video_path']): ?>
        <video src="<?= e($p['video_path']) ?>" controls preload="metadata" playsinline></video>
      <?php else: $u = safe_url($p['video_url']); ?>
        <a class="ext" href="<?= e($u) ?>" target="_blank" rel="noopener"><span class="play">▶</span><span>Watch on <?= e(preg_match('~youtu~', $u) ? 'YouTube' : (preg_match('~tiktok~', $u) ? 'TikTok' : (preg_match('~instagram~', $u) ? 'Instagram' : 'the web'))) ?></span></a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <div class="pbody">
    <div class="meta"><span class="cat"><?= $isVideo ? ($p['kind'] === 'short' ? '⚡ Short' : '🎬 Video') : e($p['category'] ?: 'News') ?></span><span><?= e(ago($p['created_at'])) ?></span></div>
    <h3><?php if (!$full): ?><a href="post.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a><?php else: ?><?= e($p['title']) ?><?php endif; ?></h3>
    <?php if ($p['body']): ?><div class="text <?= $full ? 'full' : '' ?>"><?= nl2br(e($p['body'])) ?></div><?php endif; ?>
    <div class="actions">
      <div class="reacts" data-post="<?= (int)$p['id'] ?>">
        <?php foreach (EMOJIS as $em): $n = $counts[$em] ?? 0; ?>
          <button class="rx <?= $mine === $em ? 'mine' : '' ?>" data-emoji="<?= e($em) ?>"><?= $em ?> <b><?= $n ?: '' ?></b></button>
        <?php endforeach; ?>
      </div>
      <?php if (!$full): ?><a class="ccount" href="post.php?id=<?= (int)$p['id'] ?>#comments">🗨️ <?= $ncomments ?></a><?php endif; ?>
    </div>
  </div>
</article>
<?php }
