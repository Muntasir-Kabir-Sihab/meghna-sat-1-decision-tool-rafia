<?php
declare(strict_types=1);
require dirname(__DIR__) . '/lib.php';
$https = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('meghna_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
ini_set('session.use_strict_mode', '1');
session_start();
try {
  $db = db(); $db->exec('CREATE TABLE IF NOT EXISTS meta(k TEXT PRIMARY KEY, v TEXT NOT NULL)');
  $meta = fn(string $k) => $db->query('SELECT v FROM meta WHERE k=' . $db->quote($k))->fetchColumn();
  $f = is_file(__DIR__ . '/first-login.php') ? require __DIR__ . '/first-login.php' : null;
  // each id works once, so an older copy of the file cannot bring an old password back
  if (is_array($f) && $meta('login') !== $f['id'] && $meta('used:' . $f['id']) === false) {
    $db->beginTransaction();
    $db->prepare('INSERT INTO admins(id,user,hash) VALUES(1,?,?) ON CONFLICT(id) DO UPDATE SET user=excluded.user, hash=excluded.hash, ver=ver+1')->execute([$f['user'], $f['hash']]);
    $db->prepare('INSERT OR REPLACE INTO meta VALUES("fresh","1"),(?,"1"),(?,"1")')->execute(['used:' . $f['id'], 'used:' . ($meta('login') ?: '-')]);
    $db->exec("DELETE FROM hits WHERE k LIKE 'login:%'");
    $db->commit();
  }
  $ad = $db->query('SELECT * FROM admins WHERE id=1')->fetch();
  $in = $ad && ($_SESSION['ver'] ?? 0) === (int)$ad['ver'] && ($_SESSION['t'] ?? 0) > time() - 43200;
  $a = is_string($_GET['a'] ?? null) ? $_GET['a'] : 'me';
  $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
  if ($a === 'me') out(['setup' => !$ad, 'in' => $in, 'user' => $in ? $ad['user'] : '', 'fresh' => $in && $meta('fresh') === '1', 'csrf' => $_SESSION['csrf']]);

  $post = $_SERVER['REQUEST_METHOD'] === 'POST'; $b = $post ? (json_decode(file_get_contents('php://input', false, null, 0, 8192) ?: '', true) ?: []) : [];
  $s = fn(string $k): string => is_string($b[$k] ?? null) ? $b[$k] : '';
  if ($post && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? '')) out(['error' => 'Your session has expired. Reload the page.'], 403);
  if (in_array($a, ['setup', 'login', 'password'], true)) {
    if (!$post) out(['error' => 'POST only'], 405);
    if (tries(who('login'), 900) >= 8) out(['error' => 'Too many attempts. Try again in 15 minutes.'], 429);
  }
  $enter = function (int $ver) { session_regenerate_id(true); $_SESSION['ver'] = $ver; $_SESSION['t'] = time(); };
  if ($a === 'setup') {
    if ($ad) out(['error' => 'An admin account already exists.'], 409);
    if (!hash_equals(SETUP_CODE, strtoupper(trim($s('code'))))) { mark(who('login')); out(['error' => 'The setup code is not right.'], 403); }
    $u = cut($s('user'), 40); if ($u === '' || strlen($s('pass')) < 10) out(['error' => 'Enter a username and a password of at least 10 characters.'], 422);
    $db->prepare('INSERT INTO admins(id,user,hash) VALUES(1,?,?)')->execute([$u, password_hash($s('pass'), PASSWORD_DEFAULT)]); $enter(1); out(['ok' => true]);
  }
  if ($a === 'login') {
    $ok = password_verify($s('pass'), $ad['hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    if (!$ad || !$ok || !hash_equals(strtolower($ad['user']), strtolower(trim($s('user'))))) { mark(who('login')); out(['error' => 'Wrong username or password.'], 401); }
    $enter((int)$ad['ver']); out(['ok' => true]);
  }
  if (!$in) out(['error' => 'Please sign in.'], 401);
  if ($a === 'list') {
    $rows = $db->query('SELECT * FROM visitors ORDER BY last DESC LIMIT 5000')->fetchAll();
    out(['now' => time(), 'rows' => $rows, 'total' => (int)$db->query('SELECT COUNT(*) FROM visitors')->fetchColumn()]);
  }
  if (!$post) out(['error' => 'Not found'], 404);
  if ($a === 'logout') { $_SESSION = []; session_destroy(); out(['ok' => true]); }
  if ($a === 'delete') { $q = $db->prepare('DELETE FROM visitors WHERE id=?'); $q->execute([$s('id')]); out(['ok' => true, 'n' => $q->rowCount()]); }
  if ($a === 'clear') { if ($s('sure') !== 'DELETE') out(['error' => 'Type DELETE to confirm.'], 422); out(['ok' => true, 'n' => $db->exec('DELETE FROM visitors')]); }
  if ($a === 'password') {
    if (!password_verify($s('old'), $ad['hash'])) { mark(who('login')); out(['error' => 'The current password is not right.'], 403); }
    if (strlen($s('pass')) < 10) out(['error' => 'Use at least 10 characters.'], 422);
    $u = cut($s('user'), 40); if ($u === '') out(['error' => 'Enter a username.'], 422);
    $db->prepare('UPDATE admins SET user=?, hash=?, ver=ver+1 WHERE id=1')->execute([$u, password_hash($s('pass'), PASSWORD_DEFAULT)]); $db->exec('INSERT OR REPLACE INTO meta VALUES("fresh","0")'); $enter((int)$ad['ver'] + 1); out(['ok' => true]);
  }
  out(['error' => 'Not found'], 404);
} catch (Throwable $e) { error_log('meghna admin: ' . $e->getMessage()); out(['error' => 'Something went wrong on the server.'], 500); }
