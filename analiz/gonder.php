<?php
/* Online cilt analizi: form + fotoğrafları alır, web kökünün dışında saklar,
   uzmanın göreceği gizli bağlantıyı döndürür. */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function out(array $a, int $code = 200): void { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(['ok' => false, 'hata' => 'Geçersiz istek'], 405);
if (!empty($_POST['web'])) out(['ok' => true, 'id' => '', 'url' => '']); // bot tuzağı

require __DIR__ . '/ayarlar.php';
$base = analiz_klasoru();

/* basit hız sınırı: aynı IP saatte en çok 6 gönderim */
$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . 'ta-salt');
$rl = $base . '/.hiz_' . substr($ipHash, 0, 16);
$now = time();
$hits = array_filter(array_map('intval', @file($rl, FILE_IGNORE_NEW_LINES) ?: []), fn($t) => $t > $now - 3600);
if (count($hits) >= 6) out(['ok' => false, 'hata' => 'Çok fazla deneme yapıldı. Lütfen biraz sonra tekrar deneyin veya WhatsApp’tan yazın.'], 429);
$hits[] = $now; @file_put_contents($rl, implode("\n", $hits));

/* zorunlu onaylar */
if (($_POST['kvkk'] ?? '') !== 'evet' || ($_POST['ucret'] ?? '') !== 'evet') out(['ok' => false, 'hata' => 'Lütfen onay kutularını işaretleyin.'], 400);

function al(string $k, int $max = 300): string {
    $v = $_POST[$k] ?? '';
    if (is_array($v)) $v = implode(', ', array_map('strval', $v));
    $v = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v)));
    return mb_substr($v, 0, $max);
}
$alanlar = [
    'ad' => ['Ad soyad', 80], 'telefon' => ['Telefon', 30], 'yas' => ['Yaş aralığı', 20], 'sehir' => ['Şehir', 60],
    'cilt_tipi' => ['Cilt tipi (kendi gözlemi)', 60], 'parlama' => ['Yıkadıktan 2-3 saat sonra', 80],
    'gerginlik' => ['Gerginlik / pullanma', 30], 'hassasiyet' => ['Kızarıklık / yanma / batma', 30],
    'sorunlar' => ['Öne çıkan sorunlar', 400], 'gunes' => ['Güneş koruyucu', 30], 'rutin' => ['Mevcut rutin', 300],
    'urunler' => ['Şu an kullandığı ürünler', 500], 'alerji' => ['Bilinen alerji / hassasiyet', 300],
    'ozel' => ['Özel durum', 120], 'problem' => ['Kendi anlatımı', 1500],
];
$veri = [];
foreach ($alanlar as $k => [$etiket, $max]) $veri[$k] = ['etiket' => $etiket, 'deger' => al($k, $max)];
foreach (['ad', 'telefon', 'yas', 'cilt_tipi', 'problem'] as $z) if ($veri[$z]['deger'] === '') out(['ok' => false, 'hata' => 'Lütfen zorunlu alanları doldurun.'], 400);

/* fotoğraflar */
$izinli = ['on_yuz' => 'Önden tüm yüz', 'sag' => 'Sağ taraf', 'sol' => 'Sol taraf', 'yakin' => 'Yakın çekim',
           'problem1' => 'Problemli bölge 1', 'problem2' => 'Problemli bölge 2'];
foreach (['on_yuz', 'sag', 'sol', 'yakin'] as $z) if (empty($_FILES[$z]['tmp_name'])) out(['ok' => false, 'hata' => 'Lütfen zorunlu 4 fotoğrafı ekleyin.'], 400);

$id = bin2hex(random_bytes(16));
$dir = $base . '/' . $id;
if (!@mkdir($dir, 0700, true)) out(['ok' => false, 'hata' => 'Kayıt oluşturulamadı.'], 500);
$fotolar = [];
foreach ($izinli as $k => $etiket) {
    if (empty($_FILES[$k]['tmp_name']) || ($_FILES[$k]['error'] ?? 1) !== UPLOAD_ERR_OK) continue;
    $tmp = $_FILES[$k]['tmp_name'];
    if (filesize($tmp) > 12 * 1024 * 1024) continue;
    $head = (string)file_get_contents($tmp, false, null, 0, 32);
    $ext = null;
    $info = @getimagesize($tmp);
    if ($info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]];
    } elseif (str_contains(substr($head, 4, 12), 'ftyphei') || str_contains(substr($head, 4, 12), 'ftypmif')) {
        $ext = 'heic';
    }
    if (!$ext) continue;
    $ad = $k . '.' . $ext;
    if (move_uploaded_file($tmp, $dir . '/' . $ad)) { chmod($dir . '/' . $ad, 0600); $fotolar[] = ['dosya' => $ad, 'etiket' => $etiket]; }
}
if (count($fotolar) < 4) { array_map('unlink', glob($dir . '/*') ?: []); @rmdir($dir); out(['ok' => false, 'hata' => 'Fotoğraflar okunamadı. Lütfen JPG/PNG olarak tekrar deneyin.'], 400); }

$kayit = ['tarih' => date('c'), 'dil' => (($_POST['dil'] ?? '') === 'en' ? 'en' : 'tr'), 'durum' => 'Yeni', 'not' => '', 'veri' => $veri, 'fotolar' => $fotolar, 'onay' => ['kvkk' => true, 'ucret' => true]];
file_put_contents($dir . '/kayit.json', json_encode($kayit, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
chmod($dir . '/kayit.json', 0600);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$url = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'tugbaakkaya.com') . '/analiz/goruntule.php?id=' . $id;

/* yedek bildirim e-postası (fotoğraf eklenmez, yalnızca bağlantı) */
if (defined('BILDIRIM_EPOSTA') && BILDIRIM_EPOSTA && ($_POST['test'] ?? '') !== '1') {
    $govde = "Yeni online cilt analizi başvurusu\n\n";
    foreach ($veri as $v) if ($v['deger'] !== '') $govde .= $v['etiket'] . ': ' . $v['deger'] . "\n";
    $govde .= "\nFotoğraflar ve tüm bilgiler (panel şifresiyle açılır): $url\nTüm kayıtlar: " . preg_replace('~goruntule\.php.*$~', 'panel.php', $url) . "\n";
    $konu = '=?UTF-8?B?' . base64_encode('Online cilt analizi: ' . $veri['ad']['deger']) . '?=';
    @mail(BILDIRIM_EPOSTA, $konu, $govde, "From: Online Analiz <noreply@tugbaakkaya.com>\r\nContent-Type: text/plain; charset=UTF-8");
}

/* eski kayıtları temizle */
foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $d) {
    if (!preg_match('/^[a-f0-9]{32}$/', basename($d))) continue;
    $kk = json_decode((string)@file_get_contents($d . '/kayit.json'), true) ?: [];
    if (kayit_zamani($kk, $d) < $now - SAKLAMA_GUN * 86400) kayit_sil(basename($d));
}
out(['ok' => true, 'id' => $id, 'url' => $url]);
