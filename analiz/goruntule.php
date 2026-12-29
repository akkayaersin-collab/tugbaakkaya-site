<?php
/* Uzman görünümü: gizli bağlantıyla başvuruyu ve fotoğrafları gösterir. */
declare(strict_types=1);
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
require __DIR__ . '/oturum.php';
giris_gerekli();

$id = (string)($_GET['id'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $id)) { http_response_code(404); exit('Kayıt bulunamadı.'); }
$dir = analiz_klasoru() . '/' . $id;
$json = $dir . '/kayit.json';
if (!is_file($json)) { http_response_code(404); exit('Bu kayıt bulunamadı veya süresi dolduğu için silindi.'); }
$k = json_decode((string)file_get_contents($json), true);

/* fotoğraf servis et */
if (isset($_GET['f'])) {
    $f = basename((string)$_GET['f']);
    $ok = false; foreach ($k['fotolar'] as $p) if ($p['dosya'] === $f) $ok = true;
    $path = $dir . '/' . $f;
    if (!$ok || !is_file($path)) { http_response_code(404); exit; }
    $tip = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic'][pathinfo($f, PATHINFO_EXTENSION)] ?? 'application/octet-stream';
    header('Content-Type: ' . $tip);
    if (isset($_GET['indir'])) header('Content-Disposition: attachment; filename="' . $f . '"');
    readfile($path); exit;
}
/* kaydı sil / durum ve not kaydet */
$kaydedildi = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_kontrol();
    if (($_POST['sil'] ?? '') === $id) {
        kayit_sil($id);
        exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><p style="font:16px system-ui;padding:24px">Kayıt ve fotoğraflar silindi. <a href="panel.php">Tüm kayıtlara dön</a></p>');
    }
    if (isset($_POST['recete_sil'])) {
        $l = receteler($k); $t = (string)$_POST['recete_sil'];
        $k['receteler'] = array_values(array_filter($l, fn($x) => !hash_equals($x['token'], $t))); unset($k['recete']);
        if (preg_match('/^[a-f0-9]{32}$/', $t)) @unlink(recete_dizini() . '/' . $t);
        kayit_yaz($id, $k); header('Location: goruntule.php?id=' . $id . '#receteler', true, 303); exit;
    }
    if (isset($_POST['durum'])) {
        if (in_array($_POST['durum'], DURUMLAR, true)) $k['durum'] = $_POST['durum'];
        $k['not'] = mb_substr(trim((string)($_POST['not'] ?? '')), 0, 2000);
        kayit_yaz($id, $k); $kaydedildi = true;
    }
}
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$silinme = date('d.m.Y', kayit_zamani($k, $dir) + SAKLAMA_GUN * 86400);
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Online cilt analizi: <?= $e($k['veri']['ad']['deger']) ?></title>
<style>body{margin:0;font:15.5px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif;background:#F7F7F2;color:#1F2A27}
.w{max-width:980px;margin:0 auto;padding:24px 18px 60px}h1{font-size:24px;margin:0 0 4px}.m{color:#56625D;font-size:14px;margin:0 0 22px}
table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #DCE2D8;border-radius:12px;overflow:hidden}
td{padding:10px 14px;border-bottom:1px solid #EEF1EC;vertical-align:top}td:first-child{width:34%;color:#56625D;font-weight:600}
.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;margin-top:22px}
figure{margin:0;background:#fff;border:1px solid #DCE2D8;border-radius:12px;overflow:hidden}figure img{width:100%;display:block;aspect-ratio:3/4;object-fit:cover;background:#eee}
figcaption{padding:8px 12px;font-size:14px;display:flex;justify-content:space-between}a{color:#4D6A5A}
.b{margin-top:26px;display:flex;gap:10px;flex-wrap:wrap}.btn{border:0;border-radius:999px;padding:12px 20px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
.wa{background:#25A55F;color:#fff}.rc{background:#24342E;color:#fff}.rl{background:#fff;border:1px solid #DCE2D8;border-radius:12px;padding:16px;margin:0 0 18px}.rh{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px}.rh h2{margin:0;font-size:19px}.rh .btn{padding:10px 16px}.ri{border-top:1px solid #EEF1EC;padding:12px 0;display:grid;gap:8px}.ra{display:flex;gap:6px 14px;flex-wrap:wrap;align-items:center;font-size:14px;font-weight:600}.ra button{border:0;background:none;color:#C8423F;font:inherit;cursor:pointer;padding:0}.sent{color:#2F6A47;font-weight:600}.ns{color:#8A5A00}.ri .m{margin:0}.dn{background:#fff;border:1px solid #DCE2D8;border-radius:12px;padding:14px 16px;margin:0 0 18px;display:grid;gap:10px}.dn select,.dn textarea{width:100%;box-sizing:border-box;border:1px solid #C9D2C6;border-radius:10px;padding:10px;font:inherit}.dn .sv{background:#24342E;color:#fff;justify-self:start}.ok{color:#2F6A47;font-weight:600}.bk{display:inline-block;margin-bottom:14px}.del{background:#fff;color:#C8423F;border:1px solid #C8423F}</style></head><body><div class="w">
<a class="bk" href="panel.php">‹ Tüm kayıtlar</a>
<h1>Online cilt analizi başvurusu<?= ($k['dil'] ?? 'tr') === 'en' ? ' <small style="font-size:14px;background:#24342E;color:#fff;border-radius:6px;padding:3px 8px;vertical-align:4px">İngilizce form</small>' : '' ?></h1>
<p class="m">Gönderim: <?= $e(date('d.m.Y H:i', strtotime($k['tarih']))) ?> · Bu kayıt <?= $e($silinme) ?> tarihinde otomatik silinir.</p>
<form class="dn" method="post"><input type="hidden" name="csrf" value="<?= $e(csrf()) ?>"><label><b>Durum</b> <select name="durum"><?php foreach (DURUMLAR as $d): ?><option<?= ($k['durum'] ?? 'Yeni') === $d ? ' selected' : '' ?>><?= $e($d) ?></option><?php endforeach; ?></select></label>
<label><b>Not</b> (yalnızca siz görürsünüz)<textarea name="not" rows="3" placeholder="Örn. önerilen ürünler, ödeme bilgisi, takip tarihi…"><?= $e($k['not'] ?? '') ?></textarea></label>
<button class="btn sv">Kaydet</button><?php if ($kaydedildi): ?><span class="ok">Kaydedildi ✓</span><?php endif; ?></form>
<section id="receteler" class="rl"><div class="rh"><h2>Reçeteler</h2><a class="btn rc" href="recete_duzenle.php?id=<?= $e($id) ?>">+ Yeni reçete oluştur</a></div>
<?php $rl = receteler($k); if (!$rl): ?><p class="m" style="margin:0">Henüz reçete yok. “Yeni reçete oluştur” ile ilk reçeteyi hazırlayın.</p><?php endif; ?>
<?php foreach (array_reverse($rl, true) as $i => $rc): ?><div class="ri"><div><b>Reçete <?= $i + 1 ?></b> <span class="m">· Oluşturma: <?= $e(tarih_tr($rc['olusturma'], true)) ?><?php if (!empty($rc['gonderim'])): ?> · <span class="sent">Gönderildi <?= $e(tarih_tr($rc['gonderim'])) ?></span><?php else: ?> · <span class="ns">Gönderilmedi</span><?php endif; ?></span>
<div class="m"><?= count($rc['urunler'] ?? []) ?> ürün<?= !empty($rc['cilt_tipi']) ? ' · ' . $e($rc['cilt_tipi']) : '' ?></div></div>
<div class="ra"><a href="recete_duzenle.php?id=<?= $e($id) ?>&amp;r=<?= $e($rc['token']) ?>">Düzenle</a><a href="recete.php?k=<?= $e($rc['token']) ?>" target="_blank" rel="noopener">Danışan görünümü</a>
<a href="recete_duzenle.php?id=<?= $e($id) ?>&amp;r=<?= $e($rc['token']) ?>&amp;gonder=<?= $e(csrf()) ?>" target="_blank" rel="noopener">WhatsApp’tan gönder</a><a href="recete_duzenle.php?id=<?= $e($id) ?>&amp;kopya=<?= $e($rc['token']) ?>">Kopyala, yeni reçete yap</a>
<form method="post" onsubmit="return confirm('Reçete <?= $i + 1 ?> silinsin mi? Danışana gönderilen bağlantı da çalışmaz.')"><input type="hidden" name="csrf" value="<?= $e(csrf()) ?>"><button name="recete_sil" value="<?= $e($rc['token']) ?>">Sil</button></form></div></div><?php endforeach; ?></section>
<table><?php foreach ($k['veri'] as $v): if ($v['deger'] === '') continue; ?><tr><td><?= $e($v['etiket']) ?></td><td><?= nl2br($e($v['deger'])) ?></td></tr><?php endforeach; ?></table>
<div class="g"><?php foreach ($k['fotolar'] as $p): $src = 'goruntule.php?id=' . $id . '&f=' . rawurlencode($p['dosya']); ?>
<figure><a href="<?= $e($src) ?>" target="_blank" rel="noopener"><img src="<?= $e($src) ?>" alt="<?= $e($p['etiket']) ?>" loading="lazy"></a>
<figcaption><span><?= $e($p['etiket']) ?></span><a href="<?= $e($src) ?>&indir=1">İndir</a></figcaption></figure><?php endforeach; ?></div>
<?php $tel = preg_replace('/\D/', '', $k['veri']['telefon']['deger']); if (str_starts_with($tel, '0')) $tel = '9' . $tel; if (strlen($tel) === 10) $tel = '90' . $tel; ?>
<div class="b"><a class="btn wa" href="https://wa.me/<?= $e($tel) ?>" target="_blank" rel="noopener">Danışana WhatsApp’tan yaz</a>
<form method="post" onsubmit="return confirm('Kayıt ve fotoğraflar kalıcı olarak silinsin mi?')"><input type="hidden" name="csrf" value="<?= $e(csrf()) ?>"><input type="hidden" name="sil" value="<?= $e($id) ?>"><button class="btn del">Kaydı sil</button></form></div>
</div></body></html>
