<?php
// Saves one visitor row. The page calls this when it opens, on each scene, every 15 seconds and when it closes.
declare(strict_types=1);
require __DIR__ . '/lib.php';
try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'POST only'], 405);
  $raw = file_get_contents('php://input', false, null, 0, 4096);
  $b = json_decode($raw ?: '', true);
  if (!is_array($b) || !is_string($b['id'] ?? null) || !preg_match('/^[0-9a-f]{32}$/', $b['id'])) out(['error' => 'Bad request'], 400);
  $n = fn(string $k, int $max): int => max(0, min($max, is_numeric($b[$k] ?? null) ? (int)$b[$k] : 0));
  $name = is_string($b['name'] ?? null) ? cut($b['name'], 60) : '';
  $phone = is_string($b['phone'] ?? null) ? $b['phone'] : '';
  if (!preg_match('/^\+?\d{8,15}$/', $phone)) { $phone = ''; $name = ''; }
  if (preg_match('/^\+?8801(\d{9})$/', $phone, $m)) $phone = '01' . $m[1];
  $db = db(); $now = time();
  $q = $db->prepare('SELECT 1 FROM visitors WHERE id=?'); $q->execute([$b['id']]);
  if (!$q->fetchColumn()) {
    // A whole classroom can share one address, so the limit is generous.
    if (tries(who('new'), 3600) >= 400) out(['error' => 'Too many visitors from this address'], 429);
    mark(who('new'));
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $dev = preg_match('/iPad|Tablet/i', $ua) ? 'Tablet' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'Phone' : 'Computer');
    $db->prepare('INSERT OR IGNORE INTO visitors(id,device,first,last) VALUES(?,?,?,?)')->execute([$b['id'], $dev, $now, $now]);
  }
  $db->prepare('UPDATE visitors SET name=CASE WHEN :n<>"" THEN :n ELSE name END, phone=CASE WHEN :p<>"" THEN :p ELSE phone END, scene=:s, far=MAX(far,:f), secs=MAX(secs,:t), quiz=:q, answered=:a, impact=MAX(impact,:i), gone=:g, last=:l WHERE id=:id')
     ->execute([':n' => $name, ':p' => $phone, ':s' => $n('scene', 6), ':f' => $n('far', 5), ':t' => $n('secs', 864000), ':q' => $n('quiz', 7), ':a' => $n('answered', 7), ':i' => $n('impact', 1), ':g' => $n('left', 1), ':l' => $now, ':id' => $b['id']]);
  out(['ok' => true]);
} catch (Throwable $e) { error_log('meghna api: ' . $e->getMessage()); out(['error' => 'Could not save'], 500); }
