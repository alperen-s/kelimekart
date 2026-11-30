<?php
// KelimeKart ilerleme eşitleme API'si — her kullanıcının ilerlemesi _data/ içinde bir JSON dosyasında saklanır.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['ok'=>false,'err'=>'POST gerekli']); exit; }
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) { echo json_encode(['ok'=>false,'err'=>'Geçersiz istek']); exit; }
$u = strtolower(trim($in['u'] ?? ''));
$p = (string)($in['p'] ?? '');
if (!preg_match('/^[a-z0-9._\-çğıöşü]{3,40}$/u', $u) || strlen($p) < 4) { echo json_encode(['ok'=>false,'err'=>'Ad veya şifre geçersiz']); exit; }
$dir = __DIR__ . '/_data';
if (!is_dir($dir)) { mkdir($dir, 0700, true); }
$f = $dir . '/' . hash('sha256', $u) . '.json';
$rec = is_file($f) ? json_decode(file_get_contents($f), true) : null;
$created = false;
if (!$rec) {
  $rec = ['pw' => password_hash($p, PASSWORD_DEFAULT), 'data' => null, 'ts' => 0];
  $created = true;
} elseif (!password_verify($p, $rec['pw'])) {
  usleep(400000);
  echo json_encode(['ok'=>false,'err'=>'Şifre yanlış']); exit;
}
$a = $in['a'] ?? '';
if ($a === 'save') {
  $data = (string)($in['data'] ?? '');
  if (strlen($data) > 3000000) { echo json_encode(['ok'=>false,'err'=>'Veri çok büyük']); exit; }
  $ts = (int)($in['ts'] ?? 0);
  if ($ts >= (int)$rec['ts']) { $rec['data'] = $data; $rec['ts'] = $ts; }
  file_put_contents($f, json_encode($rec), LOCK_EX);
  echo json_encode(['ok'=>true]); exit;
}
if ($created) { file_put_contents($f, json_encode($rec), LOCK_EX); }
echo json_encode(['ok'=>true,'created'=>$created,'data'=>$rec['data'],'ts'=>$rec['ts']]);
