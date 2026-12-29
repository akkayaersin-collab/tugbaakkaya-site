<?php
/* Online cilt analizi kayıtları: tüm başvuruların listesi */
declare(strict_types=1);
require __DIR__ . '/oturum.php';
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

/* ilk kurulum: şifre belirleme */
if (!sifre_var()) {
    $kod = (string)($_GET['kurulum'] ?? $_POST['kurulum'] ?? '');
    if (!hash_equals(KURULUM_KODU, $kod)) { sayfa_bas('Analiz kayıtları'); echo '<div class="box"><h1>Panel henüz kurulmadı</h1><p class="m">Kurulum bağlantısıyla şifrenizi belirleyin.</p></div></body></html>'; exit; }
    $hata = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $s1 = (string)($_POST['s1'] ?? ''); $s2 = (string)($_POST['s2'] ?? '');
        if (mb_strlen($s1) < 8) $hata = 'Şifre en az 8 karakter olmalı.';
        elseif ($s1 !== $s2) $hata = 'Şifreler aynı değil.';
        else {
            file_put_contents(sifre_dosyasi(), json_encode(['hash' => password_hash($s1, PASSWORD_DEFAULT), 'tarih' => date('c')]), LOCK_EX); @chmod(sifre_dosyasi(), 0600);
            oturum_baslat(); session_regenerate_id(true); $_SESSION['giris'] = time(); header('Location: panel.php', true, 303); exit;
        }
    }
    sayfa_bas('Şifre belirle · Analiz kayıtları');
    echo '<form class="box" method="post"><h1>Panel şifresini belirleyin</h1><p class="m">Online cilt analizi kayıtlarını bu şifreyle açacaksınız. Kimseyle paylaşmayın.</p>' . ($hata ? '<p class="hata">' . $e($hata) . '</p>' : '') .
        '<input type="hidden" name="kurulum" value="' . $e($kod) . '"><label for="a">Yeni şifre (en az 8 karakter)</label><input id="a" type="password" name="s1" autocomplete="new-password" required minlength="8">' .
        '<label for="b">Şifre tekrar</label><input id="b" type="password" name="s2" autocomplete="new-password" required minlength="8"><p><button class="btn">Kaydet ve gir</button></p></form></body></html>';
    exit;
}
giris_gerekli();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_kontrol();
    if (isset($_POST['cikis'])) { $_SESSION = []; session_destroy(); header('Location: panel.php', true, 303); exit; }
    if (isset($_POST['eski'], $_POST['y1'], $_POST['y2'])) {
        $h = json_decode((string)file_get_contents(sifre_dosyasi()), true)['hash'] ?? '';
        if (!password_verify((string)$_POST['eski'], $h)) $msg = ['hata', 'Mevcut şifre hatalı.'];
        elseif (mb_strlen((string)$_POST['y1']) < 8 || $_POST['y1'] !== $_POST['y2']) $msg = ['hata', 'Yeni şifre en az 8 karakter olmalı ve iki kutu aynı olmalı.'];
        else { file_put_contents(sifre_dosyasi(), json_encode(['hash' => password_hash((string)$_POST['y1'], PASSWORD_DEFAULT), 'tarih' => date('c')]), LOCK_EX); $msg = ['ok', 'Şifre değiştirildi.']; }
    }
}

$base = analiz_klasoru(); $liste = [];
foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $d) {
    $id = basename($d); if (!preg_match('/^[a-f0-9]{32}$/', $id)) continue;
    $k = kayit_oku($id); if (!$k) continue;
    $k['_id'] = $id; $k['_t'] = kayit_zamani($k, $d); $liste[] = $k;
}
usort($liste, fn($a, $b) => $b['_t'] <=> $a['_t']);
$say = array_count_values(array_map(fn($k) => $k['durum'] ?? 'Yeni', $liste));
$v = fn($k, $n) => $k['veri'][$n]['deger'] ?? '';

sayfa_bas('Analiz kayıtları');
?>
<style>.chips{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}.chip{border:1px solid #C9D2C6;background:#fff;border-radius:999px;padding:6px 12px;font:inherit;font-size:14px;cursor:pointer}.chip.on{background:#24342E;color:#fff;border-color:#24342E}
.list{display:grid;gap:10px}.row{display:grid;grid-template-columns:64px 1fr auto;gap:14px;align-items:center;background:#fff;border:1px solid #DCE2D8;border-radius:14px;padding:10px 14px;text-decoration:none;color:inherit}
.row:hover{border-color:#4D6A5A}.row img{width:64px;height:80px;object-fit:cover;border-radius:8px;background:#EEF1EC}.row b{font-size:16px}.row .s{color:#56625D;font-size:14px}
.row .p{font-size:14px;color:#3C4944;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.d{font-size:12.5px;font-weight:700;border-radius:999px;padding:4px 10px;white-space:nowrap;background:#E4EBE3;color:#24342E}.d.Yeni{background:#FDF0D5;color:#8A5A00}
.en{font-size:11px;font-weight:800;background:#24342E;color:#fff;border-radius:6px;padding:2px 6px;vertical-align:2px}.bos{background:#fff;border:1px dashed #C9D2C6;border-radius:14px;padding:30px;text-align:center;color:#56625D}details{margin-top:30px}summary{cursor:pointer;color:#56625D}
@media(max-width:560px){.row{grid-template-columns:52px 1fr}.row img{width:52px;height:66px}.row .d{grid-column:2;justify-self:start}}</style>
<div class="w">
<div class="top"><div><h1>Online cilt analizi kayıtları</h1><p class="m" style="margin:0"><?= count($liste) ?> kayıt · kayıtlar <?= SAKLAMA_GUN === 730 ? '2 yıl' : SAKLAMA_GUN . ' gün' ?> saklanır</p></div>
<form method="post"><input type="hidden" name="csrf" value="<?= $e(csrf()) ?>"><button class="btn lt" name="cikis" value="1">Çıkış</button></form></div>
<?php if (!empty($msg)): ?><p class="<?= $e($msg[0]) ?>"><?= $e($msg[1]) ?></p><?php endif; ?>
<input type="search" id="ara" placeholder="İsim, telefon veya şikâyet ara…" style="margin-bottom:12px">
<div class="chips"><button class="chip on" data-d="">Tümü (<?= count($liste) ?>)</button><?php foreach (DURUMLAR as $d): ?><button class="chip" data-d="<?= $e($d) ?>"><?= $e($d) ?> (<?= (int)($say[$d] ?? 0) ?>)</button><?php endforeach; ?></div>
<div class="list">
<?php if (!$liste): ?><div class="bos">Henüz başvuru yok.</div><?php endif; ?>
<?php foreach ($liste as $k): $id = $k['_id']; $ilk = $k['fotolar'][0]['dosya'] ?? ''; $dr = $k['durum'] ?? 'Yeni';
$ara = mb_strtolower($v($k, 'ad') . ' ' . $v($k, 'telefon') . ' ' . $v($k, 'problem') . ' ' . $v($k, 'sehir') . ' ' . ($k['not'] ?? '')); ?>
<a class="row" href="goruntule.php?id=<?= $id ?>" data-ara="<?= $e($ara) ?>" data-d="<?= $e($dr) ?>">
<img src="goruntule.php?id=<?= $id ?>&amp;f=<?= $e(rawurlencode($ilk)) ?>" alt="" loading="lazy">
<span><b><?= $e($v($k, 'ad')) ?></b><?= ($k['dil'] ?? 'tr') === 'en' ? ' <span class="en">EN</span>' : '' ?> <span class="s">· <?= $e($v($k, 'telefon')) ?> · <?= $e(date('d.m.Y H:i', $k['_t'])) ?><?= $v($k, 'cilt_tipi') ? ' · ' . $e($v($k, 'cilt_tipi')) : '' ?></span>
<span class="p"><?= $e($v($k, 'problem')) ?></span><?php if (!empty($k['not'])): ?><span class="s">Not: <?= $e(mb_strimwidth($k['not'], 0, 90, '…')) ?></span><?php endif; ?></span>
<span class="d <?= $dr === 'Yeni' ? 'Yeni' : '' ?>"><?= $e($dr) ?><?= ($n = count(receteler($k))) ? ' · ' . $n . ' reçete' : '' ?></span></a>
<?php endforeach; ?>
</div>
<details><summary>Şifreyi değiştir</summary><form method="post" class="box" style="margin:14px 0;max-width:380px"><input type="hidden" name="csrf" value="<?= $e(csrf()) ?>">
<label>Mevcut şifre</label><input type="password" name="eski" autocomplete="current-password" required><label>Yeni şifre</label><input type="password" name="y1" autocomplete="new-password" minlength="8" required>
<label>Yeni şifre tekrar</label><input type="password" name="y2" autocomplete="new-password" minlength="8" required><p><button class="btn">Değiştir</button></p></form></details>
</div>
<script>(function(){var q=document.getElementById("ara"),cur="",rows=[].slice.call(document.querySelectorAll(".row"));
function f(){var t=q.value.toLocaleLowerCase("tr").trim();rows.forEach(function(r){r.hidden=!((!t||r.dataset.ara.indexOf(t)>-1)&&(!cur||r.dataset.d===cur))})}
q.addEventListener("input",f);document.querySelectorAll(".chip").forEach(function(c){c.addEventListener("click",function(){document.querySelectorAll(".chip").forEach(function(x){x.classList.remove("on")});c.classList.add("on");cur=c.dataset.d;f()})})})();</script>
</body></html>
