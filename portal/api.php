<?php
/**
 * JSON API used by assets/app.js and by the public portfolio page.
 *   GET  ?action=public_feed                 latest news & videos (no login)
 *   POST ?action=react        post_id, emoji  toggle a reaction on a post
 *   POST ?action=comment      post_id, body
 *   POST ?action=delete_comment id
 *   GET  ?action=messages     client_id, after
 *   POST ?action=send         client_id, body
 *   POST ?action=react_msg    id, emoji
 * POST calls need the X-CSRF header (the token is in <meta name="csrf">).
 */
require __DIR__ . '/includes/bootstrap.php';

$action = (string)($_GET['action'] ?? '');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) check_csrf();

function need_user(): array { $u = me(); if (!$u) json_out(['error' => 'login_required'], 401); return $u; }

/** Who may see a chat thread: the client themselves or an admin. */
function thread_for(array $u, $requested): int {
    if ($u['role'] === 'admin') {
        $cid = (int)$requested;
        if (!q("SELECT 1 FROM users WHERE id = ? AND role = 'client'", [$cid])->fetch()) json_out(['error' => 'no_such_client'], 404);
        return $cid;
    }
    return (int)$u['id'];
}

switch ($action) {

case 'public_feed':
    $posts = q('SELECT id, type, kind, title, category, body, video_path, video_url, created_at FROM posts ORDER BY id DESC LIMIT 30')->fetchAll();
    [$counts] = reactions_for(array_map(fn($p) => (int)$p['id'], $posts));
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
    $out = array_map(fn($p) => [
        'id'        => (string)$p['id'],
        'type'      => $p['type'],
        'kind'      => $p['kind'],
        'title'     => $p['title'],
        'cat'       => $p['category'],
        'body'      => $p['body'],
        'src'       => $p['video_path'] ? $base . $p['video_path'] : null,
        'url'       => safe_url($p['video_url']),
        'createdAt' => strtotime($p['created_at']) * 1000,
        'reactions' => array_sum($counts[$p['id']] ?? []),
        'link'      => $base . 'post.php?id=' . $p['id'],
    ], $posts);
    $settings = [];
    foreach (q('SELECT k, v FROM settings') as $r) $settings[$r['k']] = $r['v'];
    json_out(['posts' => $out, 'socials' => json_decode($settings['socials'] ?? '{}', true) ?: (object)[], 'email' => $settings['email'] ?? '']);

case 'react':
    $u = need_user();
    $pid = (int)($_POST['post_id'] ?? 0);
    $emoji = (string)($_POST['emoji'] ?? '');
    if (!in_array($emoji, EMOJIS, true) || !q('SELECT 1 FROM posts WHERE id = ?', [$pid])->fetch()) json_out(['error' => 'bad_request'], 400);
    $cur = q('SELECT emoji FROM reactions WHERE post_id = ? AND user_id = ?', [$pid, $u['id']])->fetchColumn();
    q('DELETE FROM reactions WHERE post_id = ? AND user_id = ?', [$pid, $u['id']]);
    $mine = null;
    if ($cur !== $emoji) {   // same emoji again = remove it
        q('INSERT INTO reactions (post_id, user_id, emoji, created_at) VALUES (?, ?, ?, ?)', [$pid, $u['id'], $emoji, now()]);
        $mine = $emoji;
    }
    [$counts] = reactions_for([$pid]);
    json_out(['counts' => (object)($counts[$pid] ?? []), 'mine' => $mine]);

case 'comment':
    $u = need_user();
    $pid = (int)($_POST['post_id'] ?? 0);
    $body = trim((string)($_POST['body'] ?? ''));
    if ($body === '' || mb_strlen($body) > 2000 || !q('SELECT 1 FROM posts WHERE id = ?', [$pid])->fetch()) json_out(['error' => 'bad_request'], 400);
    q('INSERT INTO comments (post_id, user_id, body, created_at) VALUES (?, ?, ?, ?)', [$pid, $u['id'], $body, now()]);
    json_out(['id' => (int)db()->lastInsertId(), 'name' => $u['name'], 'initials' => initials($u['name']), 'body' => $body, 'admin' => $u['role'] === 'admin']);

case 'delete_comment':
    $u = need_user();
    $c = q('SELECT id, user_id FROM comments WHERE id = ?', [(int)($_POST['id'] ?? 0)])->fetch();
    if (!$c || ($c['user_id'] != $u['id'] && $u['role'] !== 'admin')) json_out(['error' => 'forbidden'], 403);
    q('DELETE FROM comments WHERE id = ?', [$c['id']]);
    json_out(['ok' => true]);

case 'messages':
    $u = need_user();
    $cid = thread_for($u, $_GET['client_id'] ?? 0);
    $after = (int)($_GET['after'] ?? 0);
    // mark messages from the other side as read
    q('UPDATE messages SET read_at = ? WHERE client_id = ? AND sender_id <> ? AND read_at IS NULL', [now(), $cid, $u['id']]);
    $rows = q('SELECT m.id, m.sender_id, m.body, m.reaction, m.created_at, m.read_at, s.name FROM messages m JOIN users s ON s.id = m.sender_id
               WHERE m.client_id = ? AND m.id > ? ORDER BY m.id LIMIT 300', [$cid, $after])->fetchAll();
    // reactions & read receipts can change on older messages, so also send recent state
    $state = q('SELECT id, reaction, read_at FROM messages WHERE client_id = ? ORDER BY id DESC LIMIT 50', [$cid])->fetchAll();
    json_out(['messages' => array_map(fn($m) => [
        'id' => (int)$m['id'], 'mine' => $m['sender_id'] == $u['id'], 'name' => $m['name'], 'body' => $m['body'],
        'reaction' => $m['reaction'], 'time' => date('H:i', strtotime($m['created_at'])), 'day' => date('D j M', strtotime($m['created_at'])),
        'read' => (bool)$m['read_at'],
    ], $rows), 'state' => array_map(fn($s) => ['id' => (int)$s['id'], 'reaction' => $s['reaction'], 'read' => (bool)$s['read_at']], $state)]);

case 'send':
    $u = need_user();
    $cid = thread_for($u, $_POST['client_id'] ?? 0);
    $body = trim((string)($_POST['body'] ?? ''));
    if ($body === '' || mb_strlen($body) > 4000) json_out(['error' => 'bad_request'], 400);
    q('INSERT INTO messages (client_id, sender_id, body, created_at) VALUES (?, ?, ?, ?)', [$cid, $u['id'], $body, now()]);
    json_out(['id' => (int)db()->lastInsertId()]);

case 'react_msg':
    $u = need_user();
    $m = q('SELECT id, client_id FROM messages WHERE id = ?', [(int)($_POST['id'] ?? 0)])->fetch();
    if (!$m || ($u['role'] !== 'admin' && $m['client_id'] != $u['id'])) json_out(['error' => 'forbidden'], 403);
    $emoji = (string)($_POST['emoji'] ?? '');
    $emoji = in_array($emoji, EMOJIS, true) ? $emoji : null;
    q('UPDATE messages SET reaction = ? WHERE id = ?', [$emoji, $m['id']]);
    json_out(['ok' => true, 'reaction' => $emoji]);

default:
    json_out(['error' => 'unknown_action'], 404);
}
