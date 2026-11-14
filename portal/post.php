<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$id = (int)($_GET['id'] ?? 0);
$p = q('SELECT * FROM posts WHERE id = ?', [$id])->fetch();
if (!$p) { http_response_code(404); head('Not found'); echo '<div class="empty card"><b>Post not found</b><p><a href="index.php">← Back to feed</a></p></div>'; foot(); exit; }

[$counts, $mine] = reactions_for([$id]);
$comments = q('SELECT c.id, c.body, c.created_at, c.user_id, u.name, u.role FROM comments c JOIN users u ON u.id = c.user_id WHERE c.post_id = ? ORDER BY c.id', [$id])->fetchAll();
$u = me();

head($p['title'], 'feed');
?>
<p><a href="index.php" class="mute">← Back to feed</a></p>
<div class="single">
  <?php post_card($p, $counts[$id] ?? [], $mine[$id] ?? null, count($comments), true); ?>

  <section class="card comments" id="comments">
    <h2>Comments <span class="mute" id="ccount">(<?= count($comments) ?>)</span></h2>
    <div id="clist">
      <?php foreach ($comments as $c): ?>
        <div class="comment" id="c-<?= (int)$c['id'] ?>">
          <span class="avatar"><?= e(initials($c['name'])) ?></span>
          <div><b><?= e($c['name']) ?></b><?php if ($c['role'] === 'admin'): ?> <span class="badge">Author</span><?php endif; ?> <span class="mute small"><?= e(ago($c['created_at'])) ?></span>
            <p><?= nl2br(e($c['body'])) ?></p>
            <?php if ($u && ($u['id'] == $c['user_id'] || $u['role'] === 'admin')): ?><button class="link small" data-delc="<?= (int)$c['id'] ?>">Delete</button><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$comments): ?><p class="mute" id="nocom">No comments yet. Be the first!</p><?php endif; ?>
    </div>
    <?php if ($u): ?>
      <form id="cform" data-post="<?= $id ?>" class="cform">
        <span class="avatar"><?= e(initials($u['name'])) ?></span>
        <textarea name="body" required maxlength="2000" placeholder="Write a comment…"></textarea>
        <button class="btn pri">Post</button>
      </form>
    <?php else: ?>
      <p class="mute"><a href="login.php?next=<?= urlencode('post.php?id=' . $id) ?>">Log in</a> or <a href="register.php">join</a> to comment.</p>
    <?php endif; ?>
  </section>
</div>
<?php foot();
