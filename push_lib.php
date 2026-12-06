<?php
// KelimeKart · Web Push yardımcıları (VAPID, yük göndermeden "uyandırma" bildirimi)
date_default_timezone_set('Europe/Istanbul');
define('KK_DIR', __DIR__ . '/_data');
if (!is_dir(KK_DIR)) { mkdir(KK_DIR, 0700, true); }

function kk_b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function kk_read($f) { return is_file($f) ? json_decode(file_get_contents($f), true) : null; }
function kk_write($f, $d) { file_put_contents($f, json_encode($d), LOCK_EX); }
function kk_ufile($u) { return KK_DIR . '/' . hash('sha256', $u) . '.json'; }
function kk_ehash($ep) { return substr(hash('sha256', $ep), 0, 32); }

function kk_vapid() {
  $f = KK_DIR . '/vapid.json';
  $v = kk_read($f);
  if ($v) return $v;
  $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
  openssl_pkey_export($k, $pem);
  $d = openssl_pkey_get_details($k);
  $pub = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
  $v = ['pem' => $pem, 'pub' => kk_b64u($pub)];
  kk_write($f, $v);
  return $v;
}

function kk_der2raw($der) {
  $o = 2; if (ord($der[1]) & 0x80) $o += ord($der[1]) & 0x7f;
  $out = '';
  for ($i = 0; $i < 2; $i++) {
    $len = ord($der[$o + 1]); $n = substr($der, $o + 2, $len); $o += 2 + $len;
    $n = ltrim($n, "\0"); $out .= str_pad($n, 32, "\0", STR_PAD_LEFT);
  }
  return $out;
}

function kk_jwt($endpoint) {
  $v = kk_vapid();
  $p = parse_url($endpoint);
  $aud = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
  $h = kk_b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
  $c = kk_b64u(json_encode(['aud' => $aud, 'exp' => time() + 43200, 'sub' => 'mailto:kelimekart@alperenyucedag.com.tr']));
  openssl_sign("$h.$c", $der, $v['pem'], OPENSSL_ALGO_SHA256);
  return ["$h.$c." . kk_b64u(kk_der2raw($der)), $v['pub']];
}

// Yük (payload) yok: servis çalışanı uyanır ve kelimeyi lock.php'den kendisi çeker.
function kk_send($endpoint) {
  [$jwt, $pub] = kk_jwt($endpoint);
  $hdr = ["TTL: 3600", "Urgency: high", "Topic: kelimekart", "Content-Length: 0", "Authorization: vapid t=$jwt, k=$pub"];
  if (function_exists('curl_init')) {
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_HTTPHEADER => $hdr, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return $code;
  }
  $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $hdr), 'content' => '', 'ignore_errors' => true, 'timeout' => 15]]);
  @file_get_contents($endpoint, false, $ctx);
  return isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int)$m[1] : 0;
}

// Bir kullanıcının bütün aboneliklerine gönder; ölü abonelikleri temizle.
function kk_push_user($uf, &$rec) {
  $sent = 0;
  foreach (($rec['subs'] ?? []) as $eh => $s) {
    $code = kk_send($s['endpoint']);
    if ($code >= 200 && $code < 300) $sent++;
    elseif ($code == 404 || $code == 410) {
      unset($rec['subs'][$eh]);
      $idx = kk_read(KK_DIR . '/_subs.json') ?: []; unset($idx[$eh]); kk_write(KK_DIR . '/_subs.json', $idx);
    }
  }
  return $sent;
}
