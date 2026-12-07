<?php
// Zamanlayıcı (GitHub Actions dakikada bir çağırır): zamanı gelen kullanıcılara kelime bildirimi gönderir.
require __DIR__ . '/push_lib.php';
header('Content-Type: text/plain; charset=utf-8');
$idx = kk_read(KK_DIR . '/_subs.json') ?: [];
$h = (int)date('G'); $now = time(); $done = []; $sent = 0;
foreach (array_unique(array_values($idx)) as $bn) {
  $f = KK_DIR . '/' . basename($bn);
  $rec = kk_read($f); if (!$rec || empty($rec['subs'])) continue;
  $c = $rec['cfg'] ?? ['every' => 10, 'from' => 8, 'to' => 23];
  if ($h < $c['from'] || $h >= $c['to']) continue;
  if ($now - (int)($rec['last'] ?? 0) < min(30, (int)$c['every']) * 60 - 25) continue;
  $sent += kk_push_user($f, $rec);
  $rec['last'] = $now; kk_write($f, $rec);
}
echo "ok $sent\n";
