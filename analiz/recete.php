<?php
/* Danışanın gördüğü kişisel cilt bakım reçetesi (gizli bağlantı) */
declare(strict_types=1);
require __DIR__ . '/ayarlar.php';
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store, private'); header('Referrer-Policy: no-referrer');
$tok = (string)($_GET['k'] ?? '');
$id = preg_match('/^[a-f0-9]{32}$/', $tok) ? trim((string)@file_get_contents(recete_dizini() . '/' . $tok)) : '';
$k = $id ? kayit_oku($id) : null;
$r = null; if ($k) foreach (receteler($k) as $x) if (hash_equals($x['token'], $tok)) $r = $x;
if (!$r) {
    http_response_code(404);
    exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><p style="font:16px system-ui;padding:24px">Bu reçete bulunamadı veya süresi doldu. Bize WhatsApp’tan yazabilirsiniz: <a href="https://wa.me/905461501554">0546 150 15 54</a></p>');
}
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$EN = ($r['dil'] ?? 'tr') === 'en'; $L = fn($tr, $en) => $EN ? $en : $tr;
$gun = fn($iso) => $EN ? (($t = strtotime((string)$iso)) ? date('j F Y', $t) : '') : tarih_tr($iso);
$ad = $k['veri']['ad']['deger'] ?? '';
$satirlar = fn($s) => array_values(array_filter(array_map('trim', explode("\n", (string)$s)), 'strlen'));
$paragraf = fn($s) => nl2br($e($s));
$ay = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
$tarih = function ($iso) use ($ay) { $t = strtotime((string)$iso); return $t ? date('j', $t) . ' ' . $ay[(int)date('n', $t)] . ' ' . date('Y', $t) : ''; };
$wa = [$L("Merhaba, cilt bakım reçetemdeki ürünleri sipariş etmek istiyorum.", "Hello, I would like to order the products in my skincare plan."), ""];
foreach ($r['urunler'] as $u) { $p = $u['ind'] ? $u['d'] : $u['f']; $wa[] = '• ' . $u['n'] . ($p ? ' (' . fiyat_yaz($p) . ')' : ''); }
$wa[] = ""; $wa[] = $L("Ad soyad: ", "Name: ") . $ad;
$waTum = 'https://wa.me/905461501554?text=' . rawurlencode(implode("\n", $wa));
?><!doctype html><html lang="<?= $EN ? 'en' : 'tr' ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= $L('Cilt bakım reçeteniz', 'Your skincare plan') ?> | Tuğba Akkaya Güzellik ve Estetik Merkezi</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Manrope:wght@400;500;600;700&display=swap">
<style>
:root{--bg:#F7F7F2;--ink:#1F2A27;--acc:#4D6A5A;--tint:#E4EBE3;--dark:#24342E;--light:#BFD2C4;--line:#DCE2D8;--mut:#56625D;--body:#3C4944}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--body);font:16px/1.65 Manrope,system-ui,sans-serif}
.pg{max-width:860px;margin:0 auto;padding:28px 18px 60px}
.hd{text-align:center;padding:26px 20px 30px;background:#fff;border:1px solid var(--line);border-radius:24px;position:relative;overflow:hidden}
.hd::before{content:"";position:absolute;inset:0 0 auto 0;height:6px;background:linear-gradient(90deg,var(--acc),var(--light),var(--acc))}
.hd img{width:150px;height:auto;margin:6px auto 14px;display:block}
.ey{letter-spacing:.22em;text-transform:uppercase;font-size:12px;font-weight:700;color:var(--acc);margin:0}
h1{font:500 clamp(30px,6vw,44px)/1.1 "Cormorant Garamond",Georgia,serif;color:var(--ink);margin:8px 0 10px}
.to{margin:0;font-size:17px}.to b{color:var(--ink)}.dt{color:var(--mut);font-size:14px;margin:4px 0 0}
.card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px 24px;margin-top:18px}
h2{font:600 26px/1.2 "Cormorant Garamond",Georgia,serif;color:var(--ink);margin:0 0 12px;display:flex;align-items:center;gap:10px}
h2 .n{font:700 13px Manrope,sans-serif;width:28px;height:28px;border-radius:50%;background:var(--tint);color:var(--dark);display:inline-grid;place-items:center;flex:none}
.chip{display:inline-block;background:var(--tint);color:var(--dark);border-radius:999px;padding:6px 14px;font-weight:700;font-size:14px;margin:0 0 12px}
p{margin:0 0 10px}.cols{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.rt{background:var(--bg);border-radius:16px;padding:16px 18px}.rt h3{margin:0 0 8px;font-size:15px;color:var(--ink);letter-spacing:.04em}
ol{margin:0;padding-left:20px}ol li{margin:4px 0}ol li::marker{color:var(--acc);font-weight:700}
.pr{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px}
.pc{border:1px solid var(--line);border-radius:18px;padding:14px;display:flex;flex-direction:column;position:relative;background:#fff}
.pc .im{background:var(--bg);border-radius:12px;aspect-ratio:1;display:grid;place-items:center;margin-bottom:12px;overflow:hidden}.pc .im img{width:88%;height:88%;object-fit:contain}
.disc{position:absolute;top:22px;left:22px;background:#C8423F;color:#fff;font-weight:800;font-size:12.5px;border-radius:999px;padding:4px 10px;letter-spacing:.02em}
.pc .br{font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--acc);font-weight:700}.pc .nm{font-weight:700;color:var(--ink);line-height:1.35;margin:4px 0 8px}
.pc .ku{font-size:14px;color:var(--mut);background:var(--bg);border-radius:10px;padding:8px 10px;margin:0 0 10px}
.pc .pz{margin-top:auto;display:flex;align-items:baseline;gap:8px;flex-wrap:wrap}.pc .pz b{font-size:19px;color:var(--ink)}.pc .pz s{color:var(--mut);font-size:14px}
.pc .kdv{font-size:12px;color:var(--mut);margin:2px 0 10px}.pc .ask{font-size:14px;color:var(--acc);font-weight:600;margin:auto 0 10px}
.pc .bt{display:block;text-align:center;background:var(--dark);color:#fff;text-decoration:none;font-weight:700;font-size:14px;border-radius:999px;padding:10px 12px}
.note{background:var(--tint);border-radius:16px;padding:16px 18px;color:var(--dark);font-weight:600;margin-top:18px;display:flex;gap:12px;align-items:flex-start}.note span{font-size:20px;line-height:1.2}
.ctl{display:flex;gap:14px;align-items:center}.ctl .d{font:600 22px "Cormorant Garamond",serif;color:var(--ink)}
.act{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}.act a,.act button{border:0;border-radius:999px;padding:14px 22px;font:700 15px Manrope,sans-serif;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.wa{background:#25A55F;color:#fff}.pdf{background:#fff;color:var(--dark);border:1px solid var(--line)!important}
.sig{text-align:center;margin-top:30px}.sig .nm{font:italic 500 28px "Cormorant Garamond",serif;color:var(--ink);margin:0}.sig .un{font-size:13px;letter-spacing:.12em;text-transform:uppercase;color:var(--acc);font-weight:700}
.ft{text-align:center;color:var(--mut);font-size:13px;margin-top:26px;line-height:1.6}.ft a{color:var(--acc)}
@media(max-width:640px){.ctl{flex-direction:column;align-items:flex-start}.ctl p{margin:0!important}.cols{grid-template-columns:1fr}.card{padding:20px 18px}.pr{grid-template-columns:1fr 1fr;gap:10px}.pc{padding:10px}.disc{top:16px;left:16px}.pc .pz b{font-size:16px}}
@media print{body{background:#fff}.act,.pc .bt{display:none!important}.card,.hd{break-inside:avoid;border-color:#ccc}.pc{break-inside:avoid}.pg{padding:0}}
</style></head><body><div class="pg">
<header class="hd"><img src="/assets/logo.png" alt="Tuğba Akkaya Güzellik ve Estetik Merkezi" width="150" height="68">
<p class="ey"><?= $L('Online cilt analizi', 'Online skin analysis') ?></p><h1><?= $L('Kişiye özel cilt bakım reçeteniz', 'Your personalised skincare plan') ?></h1>
<p class="to"><?= $L('Sayın', 'Dear') ?> <b><?= $e($ad) ?></b></p><p class="dt"><?= $L('Reçete tarihi', 'Date') ?>: <?= $e($gun($r['olusturma'])) ?><?php if (substr((string)($r['guncelleme'] ?? ''), 0, 10) !== substr((string)$r['olusturma'], 0, 10)): ?> · <?= $L('Güncellendi', 'Updated') ?>: <?= $e($gun($r['guncelleme'])) ?><?php endif; ?></p></header>
<?php $no = 0; ?>
<?php if ($r['cilt_tipi'] || $r['bulgular']): ?><section class="card"><h2><span class="n"><?= ++$no ?></span><?= $L('Cilt değerlendirmeniz', 'Your skin assessment') ?></h2>
<?php if ($r['cilt_tipi']): ?><span class="chip"><?= $L('Cilt tipi', 'Skin type') ?>: <?= $e($r['cilt_tipi']) ?></span><?php endif; ?>
<?php if ($r['bulgular']): ?><p><?= $paragraf($r['bulgular']) ?></p><?php endif; ?></section><?php endif; ?>
<?php $sb = $satirlar($r['sabah']); $ak = $satirlar($r['aksam']); if ($sb || $ak || $r['haftalik']): ?>
<section class="card"><h2><span class="n"><?= ++$no ?></span><?= $L('Bakım rutininiz', 'Your routine') ?></h2><div class="cols">
<?php if ($sb): ?><div class="rt"><h3>☀ <?= $L('SABAH', 'MORNING') ?></h3><ol><?php foreach ($sb as $s): ?><li><?= $e($s) ?></li><?php endforeach; ?></ol></div><?php endif; ?>
<?php if ($ak): ?><div class="rt"><h3>☾ <?= $L('AKŞAM', 'EVENING') ?></h3><ol><?php foreach ($ak as $s): ?><li><?= $e($s) ?></li><?php endforeach; ?></ol></div><?php endif; ?></div>
<?php if ($r['haftalik']): ?><div class="rt" style="margin-top:14px"><h3>✦ <?= $L('HAFTALIK', 'WEEKLY') ?></h3><p style="margin:0"><?= $paragraf($r['haftalik']) ?></p></div><?php endif; ?></section><?php endif; ?>
<?php if ($r['urunler']): ?><section class="card"><h2><span class="n"><?= ++$no ?></span><?= $L('Size önerdiğimiz ürünler', 'Recommended products') ?></h2><div class="pr">
<?php foreach ($r['urunler'] as $u): $fiyat = $u['ind'] ? $u['d'] : $u['f'];
$msg = 'https://wa.me/905461501554?text=' . rawurlencode($L("Merhaba, cilt bakım reçetemdeki şu ürünü sipariş etmek istiyorum: ", "Hello, I would like to order this product from my skincare plan: ") . $u['n'] . ($fiyat ? ' (' . fiyat_yaz($fiyat) . ')' : '') . "\n" . $L("Ad soyad: ", "Name: ") . $ad); ?>
<article class="pc"><?php if ($u['ind']): ?><?php $yz = (int)round((1 - $u['d'] / $u['f']) * 100); ?><span class="disc"><?= $EN ? $yz . '% OFF' : '%' . $yz . ' İNDİRİM' ?></span><?php endif; ?>
<div class="im"><?php if ($u['i']): ?><img src="<?= $e($u['i']) ?>" alt="<?= $e($u['n']) ?>" loading="lazy"><?php endif; ?></div>
<span class="br"><?= $e($u['b']) ?></span><span class="nm"><?= $e($u['n']) ?></span>
<?php if ($u['k']): ?><p class="ku"><?= $e($u['k']) ?></p><?php endif; ?>
<?php if ($fiyat): ?><div class="pz"><b><?= $e(fiyat_yaz($fiyat)) ?></b><?php if ($u['ind']): ?><s><?= $e(fiyat_yaz($u['f'])) ?></s><?php endif; ?></div><p class="kdv"><?= $L('KDV dahil', 'VAT included') ?></p>
<?php else: ?><p class="ask"><?= $L('Fiyat bilgisi için bize yazın', 'Message us for the price') ?></p><?php endif; ?>
<a class="bt" href="<?= $e($msg) ?>" target="_blank" rel="noopener"><?= $L('Sipariş ver', 'Order') ?></a></article>
<?php endforeach; ?></div>
<?php if (!empty($r['ucret_notu'])): ?><div class="note"><span>✓</span><div><?= $L('Bu reçetedeki ürünleri merkezimizden aldığınızda ' . ANALIZ_UCRETI . ' online analiz ücreti alınmaz.', 'If you buy the products in this plan from our centre, the ' . str_replace('.', ',', ANALIZ_UCRETI) . ' online analysis fee is waived.') ?></div></div><?php endif; ?></section><?php endif; ?>
<?php if ($r['islemler']): ?><section class="card"><h2><span class="n"><?= ++$no ?></span><?= $L('Merkezimizde önerilen uygulamalar', 'Recommended treatments at our centre') ?></h2><p><?= $paragraf($r['islemler']) ?></p></section><?php endif; ?>
<?php if ($r['notlar']): ?><section class="card"><h2><span class="n"><?= ++$no ?></span><?= $L('Dikkat etmeniz gerekenler', 'Important notes') ?></h2><p><?= $paragraf($r['notlar']) ?></p></section><?php endif; ?>
<?php if ($r['kontrol']): ?><section class="card ctl"><div><p class="ey" style="margin-bottom:4px"><?= $L('Kontrol', 'Follow-up') ?></p><span class="d"><?= $e($gun($r['kontrol'])) ?></span></div><p style="margin:0 0 0 auto;max-width:360px;font-size:14px"><?= $L('Bu tarihte cildinizin nasıl değiştiğine birlikte bakalım. Yeni fotoğraflarınızı WhatsApp’tan gönderebilirsiniz.', 'On this date we will review how your skin has changed. You can send new photos on WhatsApp.') ?></p></section><?php endif; ?>
<div class="act"><?php if ($r['urunler']): ?><a class="wa" href="<?= $e($waTum) ?>" target="_blank" rel="noopener"><?= $L('Tüm ürünleri WhatsApp’tan sipariş et', 'Order all products on WhatsApp') ?></a><?php endif; ?>
<a class="wa" style="background:var(--dark)" href="https://wa.me/905461501554?text=<?= rawurlencode($L('Merhaba, cilt bakım reçetemle ilgili bir sorum var.', 'Hello, I have a question about my skincare plan.')) ?>" target="_blank" rel="noopener"><?= $L('Soru sor', 'Ask a question') ?></a>
<button class="pdf" type="button" onclick="window.print()"><?= $L('PDF olarak kaydet', 'Save as PDF') ?></button></div>
<div class="sig"><p class="nm">Tuğba Akkaya</p><span class="un"><?= $L('Usta Öğretici · Uzman Estetisyen', 'Master Trainer · Expert Aesthetician') ?></span></div>
<p class="ft"><?= $L('Bu reçete gönderdiğiniz fotoğraf ve bilgilere dayanan kişisel bir bakım önerisidir; tıbbi muayene veya teşhis yerine geçmez.', 'This plan is personal skincare advice based on the photos and information you sent; it does not replace a medical examination or diagnosis.') ?><br>
Tuğba Akkaya Güzellik ve Estetik Merkezi · Kemalpaşa Mah. Kenan Sofuoğlu Cad. Adatepe Plaza No:2/B, Serdivan / Sakarya · <a href="tel:+905461501554"><?= $L('0546 150 15 54', '+90 546 150 15 54') ?></a></p>
</div></body></html>
