<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$filter = in_array($_GET['f'] ?? '', ['news', 'short', 'long'], true) ? $_GET['f'] : 'all';
$sql = 'SELECT * FROM posts';
$params = [];
if ($filter === 'news') { $sql .= ' WHERE type = ?'; $params = ['news']; }
elseif ($filter !== 'all') { $sql .= ' WHERE type = ? AND kind = ?'; $params = ['video', $filter]; }
$posts = q($sql . ' ORDER BY id DESC LIMIT 60', $params)->fetchAll();

$ids = array_map(fn($p) => (int)$p['id'], $posts);
[$counts, $mine] = reactions_for($ids);
$ccount = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    foreach (q("SELECT post_id, COUNT(*) n FROM comments WHERE post_id IN ($in) GROUP BY post_id", $ids) as $r) $ccount[$r['post_id']] = (int)$r['n'];
}

head('Feed', 'feed');
?>
<section class="hero-mini">
  <div>
    <div class="eyebrow">News · Videos · Updates</div>
    <h1>What's new</h1>
    <p class="mute">Project launches, tutorials and behind-the-scenes clips. <?= me() ? 'React and comment on anything.' : '<a href="register.php">Join</a> to react, comment and chat with me.' ?></p>
  </div>
  <div class="tabs">
    <?php foreach (['all' => 'All', 'news' => '📰 News', 'short' => '⚡ Shorts', 'long' => '🎬 Videos'] as $k => $label): ?>
      <a class="tab <?= $filter === $k ? 'on' : '' ?>" href="?f=<?= $k ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
</section>

<?php if (!$posts): ?>
  <div class="empty card"><b>Nothing here yet</b><p class="mute">New posts and videos will appear here soon.<?= is_admin() ? ' <a href="admin.php">Publish your first post →</a>' : '' ?></p></div>
<?php else: ?>
  <div class="feed">
    <?php foreach ($posts as $p) post_card($p, $counts[$p['id']] ?? [], $mine[$p['id']] ?? null, $ccount[$p['id']] ?? 0); ?>
  </div>
<?php endif; ?>
<?php foot();
