<?php
// Servis çalışanı buradan sıradaki zor kelimeyi alır ve bildirimdeki "Biliyorum/Bilmiyorum" cevabını bırakır.
require __DIR__ . '/push_lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$ep = (string)($in['endpoint'] ?? '');
$idx = kk_read(KK_DIR . '/_subs.json') ?: [];
$bn = $idx[kk_ehash($ep)] ?? null;
if (!$ep || !$bn) { echo json_encode(['ok'=>false]); exit; }
$f = KK_DIR . '/' . basename($bn);
$rec = kk_read($f);
if (!$rec || empty($rec['subs'][kk_ehash($ep)])) { echo json_encode(['ok'=>false]); exit; }
if (($in['a'] ?? '') === 'grade') {
  $id = mb_substr((string)($in['id'] ?? ''), 0, 80);
  $rec['lg'][] = [$id, !empty($in['ok']) ? 1 : 0, time()];
  $rec['lg'] = array_slice($rec['lg'], -200);
  // Bilinen kelimeyi bu turda listeden düşür
  if (!empty($in['ok']) && !empty($rec['lock'])) $rec['lock'] = array_values(array_filter($rec['lock'], function($w) use ($id) { return $w[0] !== $id; }));
  kk_write($f, $rec);
  echo json_encode(['ok'=>true]); exit;
}
$l = $rec['lock'] ?? [];
if (!$l) { echo json_encode(['ok'=>true,'w'=>null]); exit; }
$i = ((int)($rec['li'] ?? 0)) % count($l);
$rec['li'] = $i + 1; kk_write($f, $rec);
$w = $l[$i];
echo json_encode(['ok'=>true,'w'=>['id'=>$w[0],'w'=>$w[1],'tr'=>$w[2],'ex'=>$w[3] ?? '','n'=>count($l)]]);
