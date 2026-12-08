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
  // "Biliyorum" denen kelime bir daha bildirim olarak gelmez
  if (!empty($in['ok'])) $rec['known'][$id] = 1;
  kk_write($f, $rec);
  echo json_encode(['ok'=>true]); exit;
}
$known = $rec['known'] ?? [];
$l = array_values(array_filter($rec['lock'] ?? [], function($w) use ($known) { return empty($known[$w[0]]); }));
if (!$l) { echo json_encode(['ok'=>true,'w'=>null]); exit; }
// Son gösterilenleri tekrar etmeden rastgele seç
$recent = $rec['recent'] ?? [];
$keep = max(0, min(25, count($l) - 3));
$recent = array_slice($recent, -$keep);
$cand = array_values(array_filter($l, function($w) use ($recent) { return !in_array($w[0], $recent, true); }));
if (!$cand) $cand = $l;
// Liste zorluk sırasında: %65 ihtimalle en zor 15 kelimeden biri gelir
$top = min(15, count($cand));
$w = $cand[random_int(1, 100) <= 65 ? random_int(0, $top - 1) : random_int(0, count($cand) - 1)];
$recent[] = $w[0]; $rec['recent'] = array_slice($recent, -25);
kk_write($f, $rec);
echo json_encode(['ok'=>true,'w'=>['id'=>$w[0],'w'=>$w[1],'tr'=>$w[2],'ex'=>$w[3] ?? '','n'=>count($l)]]);
