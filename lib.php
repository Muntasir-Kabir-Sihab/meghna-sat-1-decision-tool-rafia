<?php
// Shared helpers: database, sessions, JSON replies. No setup needed beyond data/config.php.
declare(strict_types=1);
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }
ini_set('display_errors', '0');
// The private data folder makes itself on the first visit. An existing one is never touched.
(function (): void {
  $d = __DIR__ . '/data'; $c = $d . '/config.php';
  if (is_file($c)) return;
  if (!is_dir($d)) @mkdir($d, 0755, true);
  if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
  if (!is_file($d . '/index.php')) @file_put_contents($d . '/index.php', "<?php http_response_code(404);\n");
  // keep using a database that is already in the folder
  $old = glob($d . '/visitors-*.sqlite') ?: [];
  $db = $old ? basename($old[0]) : 'visitors-' . bin2hex(random_bytes(8)) . '.sqlite';
  $t = $c . '.' . bin2hex(random_bytes(4));
  $ok = @file_put_contents($t, "<?php\nconst SETUP_CODE = '" . strtoupper(bin2hex(random_bytes(8))) . "';\nconst DB_FILE = '" . $db . "';\n");
  if ($ok && !@link($t, $c) && !is_file($c)) @rename($t, $c);
  @unlink($t);
  if (!is_file($c)) { http_response_code(500); header('Content-Type: application/json'); echo json_encode(['error' => 'The server cannot create the data folder. Create a folder named data next to index.html and allow writing to it.']); exit; }
})();
require __DIR__ . '/data/config.php';

function db(): PDO {
  static $db = null;
  if ($db) return $db;
  $db = new PDO('sqlite:' . __DIR__ . '/data/' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 8]);
  $db->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=8000;');
  $db->exec('CREATE TABLE IF NOT EXISTS visitors(id TEXT PRIMARY KEY, name TEXT NOT NULL DEFAULT "", phone TEXT NOT NULL DEFAULT "", scene INTEGER DEFAULT 0, far INTEGER DEFAULT 0, secs INTEGER DEFAULT 0, quiz INTEGER DEFAULT 0, answered INTEGER DEFAULT 0, impact INTEGER DEFAULT 0, gone INTEGER DEFAULT 0, device TEXT DEFAULT "", first INTEGER NOT NULL, last INTEGER NOT NULL);
    CREATE INDEX IF NOT EXISTS v_last ON visitors(last);
    CREATE TABLE IF NOT EXISTS admins(id INTEGER PRIMARY KEY CHECK(id=1), user TEXT NOT NULL, hash TEXT NOT NULL, ver INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE IF NOT EXISTS hits(k TEXT NOT NULL, t INTEGER NOT NULL); CREATE INDEX IF NOT EXISTS h_k ON hits(k,t);');
  // versions before the team field get the column added; earlier rows stay as they are
  if (!in_array('team', array_column($db->query('PRAGMA table_info(visitors)')->fetchAll(), 'name'), true)) { try { $db->exec('ALTER TABLE visitors ADD COLUMN team TEXT NOT NULL DEFAULT ""'); } catch (PDOException $e) { if (!str_contains($e->getMessage(), 'duplicate')) throw $e; } }
  return $db;
}
function out($v, int $code = 200): void { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); echo json_encode($v, JSON_UNESCAPED_UNICODE); exit; }
// The address is only used for rate limits: stored as a keyed hash and dropped after a day.
function who(string $kind): string { return $kind . ':' . substr(hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', SETUP_CODE), 0, 24); }
function tries(string $k, int $span): int { $q = db()->prepare('SELECT COUNT(*) FROM hits WHERE k=? AND t>?'); $q->execute([$k, time() - $span]); return (int)$q->fetchColumn(); }
function mark(string $k): void { db()->prepare('INSERT INTO hits VALUES(?,?)')->execute([$k, time()]); if (random_int(0, 40) === 0) db()->exec('DELETE FROM hits WHERE t<' . (time() - 86400)); }
function cut(string $s, int $n): string { $s = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? ''); return function_exists('mb_substr') ? mb_substr($s, 0, $n) : (preg_match('/^.{0,' . $n . '}/us', $s, $m) ? $m[0] : ''); }
