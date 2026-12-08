<?php
// KelimeKart ilerleme eşitleme API'si — her kullanıcının ilerlemesi _data/ içinde bir JSON dosyasında saklanır.
require __DIR__ . '/push_lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out($a) { echo json_encode($a); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok'=>false,'err'=>'POST gerekli']);
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) out(['ok'=>false,'err'=>'Geçersiz istek']);
$u = strtolower(trim($in['u'] ?? ''));
$p = (string)($in['p'] ?? '');
if (!preg_match('/^[a-z0-9._\-çğıöşü]{3,40}$/u', $u) || strlen($p) < 4) out(['ok'=>false,'err'=>'Ad veya şifre geçersiz']);
$f = kk_ufile($u);
$rec = kk_read($f);
$created = false;
if (!$rec) {
  $rec = ['pw' => password_hash($p, PASSWORD_DEFAULT), 'data' => null, 'ts' => 0];
  $created = true;
} elseif (!password_verify($p, $rec['pw'])) {
  usleep(400000);
  out(['ok'=>false,'err'=>'Şifre yanlış']);
}
$a = $in['a'] ?? '';
function setlock(&$rec, $in) {
  if (!isset($in['lock'])) return;
  $l = json_decode((string)$in['lock'], true);
  if (is_array($l)) { $rec['lock'] = array_slice($l, 0, 60); }
}
if ($a === 'save') {
  $data = (string)($in['data'] ?? '');
  if (strlen($data) > 3000000) out(['ok'=>false,'err'=>'Veri çok büyük']);
  $ts = (int)($in['ts'] ?? 0);
  if ($ts >= (int)$rec['ts']) { $rec['data'] = $data; $rec['ts'] = $ts; }
  setlock($rec, $in);
  $n = (int)($in['lgn'] ?? 0);
  if ($n > 0 && !empty($rec['lg'])) $rec['lg'] = array_slice($rec['lg'], $n);
  if (isset($in['nk']) && is_array($in['nk'])) {
    $k = [];
    foreach (array_slice($in['nk'], 0, 20000) as $id) $k[(string)$id] = 1;
    foreach (($rec['lg'] ?? []) as $g) if (!empty($g[1])) $k[$g[0]] = 1; // henüz uygulamaya işlenmemiş "Biliyorum"lar
    $rec['known'] = $k;
  }
  kk_write($f, $rec);
  out(['ok'=>true]);
}
if ($a === 'vapid') { $v = kk_vapid(); out(['ok'=>true,'key'=>$v['pub']]); }
if ($a === 'sub') {
  $s = $in['sub'] ?? null;
  if (!is_array($s) || !preg_match('#^https://#', $s['endpoint'] ?? '')) out(['ok'=>false,'err'=>'Abonelik geçersiz']);
  $eh = kk_ehash($s['endpoint']);
  $rec['subs'][$eh] = ['endpoint' => $s['endpoint'], 't' => time()];
  $c = $in['cfg'] ?? [];
  $rec['cfg'] = ['every' => max(1, min(30, (int)($c['every'] ?? 10))), 'from' => max(0, min(23, (int)($c['from'] ?? 8))), 'to' => max(1, min(24, (int)($c['to'] ?? 23)))];
  setlock($rec, $in);
  kk_write($f, $rec);
  $idx = kk_read(KK_DIR . '/_subs.json') ?: []; $idx[$eh] = basename($f); kk_write(KK_DIR . '/_subs.json', $idx);
  out(['ok'=>true]);
}
if ($a === 'unsub') {
  $ep = (string)($in['endpoint'] ?? '');
  $idx = kk_read(KK_DIR . '/_subs.json') ?: [];
  foreach (array_keys($rec['subs'] ?? []) as $eh) if (!$ep || $rec['subs'][$eh]['endpoint'] === $ep) { unset($rec['subs'][$eh], $idx[$eh]); }
  kk_write($f, $rec); kk_write(KK_DIR . '/_subs.json', $idx);
  out(['ok'=>true]);
}
if ($a === 'testpush') {
  setlock($rec, $in);
  $n = kk_push_user($f, $rec); $rec['last'] = time(); kk_write($f, $rec);
  out(['ok'=>$n > 0,'sent'=>$n,'err'=>$n ? null : 'Bildirim gönderilemedi']);
}
if ($created) kk_write($f, $rec);
out(['ok'=>true,'created'=>$created,'data'=>$rec['data'],'ts'=>$rec['ts'],'lg'=>$rec['lg'] ?? [],'cfg'=>$rec['cfg'] ?? null,'nsub'=>count($rec['subs'] ?? [])]);
