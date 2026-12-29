<?php
/* Panel: danışana gönderilecek kişisel bakım reçetesini hazırla */
declare(strict_types=1);
require __DIR__ . '/oturum.php';
giris_gerekli();
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$id = (string)($_GET['id'] ?? '');
$k = kayit_oku($id);
if (!$k) { http_response_code(404); exit('Kayıt bulunamadı.'); }
$v = fn($n) => $k['veri'][$n]['deger'] ?? '';
$liste = receteler($k);
$rt = (string)($_GET['r'] ?? $_POST['r'] ?? '');
$sira = null; foreach ($liste as $i => $x) if (hash_equals($x['token'], $rt)) $sira = $i;
$r = $sira !== null ? $liste[$sira] : [];
/* kopyadan yeni reçete */
$kopya = (string)($_GET['kopya'] ?? ''); if (!$r && $kopya !== '') foreach ($liste as $x) if (hash_equals($x['token'], $kopya)) { $r = $x; unset($r['token'], $r['olusturma'], $r['guncelleme'], $r['gonderim']); }

$tel = preg_replace('/\D/', '', $v('telefon')); if (str_starts_with($tel, '0')) $tel = '9' . $tel; if (strlen($tel) === 10) $tel = '90' . $tel;
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$link = fn($t) => $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'tugbaakkaya.com') . '/analiz/recete.php?k=' . $t;

/* WhatsApp'a gönder: durumu güncelle, WhatsApp'ı aç */
if (isset($_GET['gonder']) && $sira !== null) {
    if (!hash_equals(csrf(), (string)$_GET['gonder'])) { http_response_code(400); exit('Geçersiz istek.'); }
    $liste[$sira]['gonderim'] = date('c'); $k['receteler'] = $liste; unset($k['recete']); $k['durum'] = 'Analiz gönderildi'; kayit_yaz($id, $k);
    $yenimi = count(array_filter($liste, fn($x) => !empty($x['gonderim']))) > 1;
    $ad = trim(explode(' ', trim($v('ad')))[0] ?? '');
    $en = ($liste[$sira]['dil'] ?? 'tr') === 'en';
    $msg = $en ? "Hello $ad, " . ($yenimi ? "your new personalised skincare plan is ready. You can view it here:" : "your online skin analysis is complete. You can view your personalised skincare plan here:") . "\n\n" . $link($r['token']) . "\n\nFeel free to message us here with any questions.\nTuğba Akkaya Güzellik ve Estetik Merkezi" : "Merhaba $ad, " . ($yenimi ? "size özel hazırladığımız yeni cilt bakım reçeteniz hazır. Aşağıdaki bağlantıdan görebilirsiniz:" : "online cilt analiziniz tamamlandı. Size özel hazırladığımız cilt bakım reçetenizi aşağıdaki bağlantıdan görebilirsiniz:") . "\n\n" . $link($r['token']) . "\n\nSorularınız için buradan yazabilirsiniz.\nTuğba Akkaya Güzellik ve Estetik Merkezi";
    header('Location: https://wa.me/' . $tel . '?text=' . rawurlencode($msg), true, 303); exit;
}

$kaydedildi = isset($_GET['ok']);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_kontrol();
    $t = fn($n, $m = 3000) => mb_substr(trim(str_replace("\r", '', (string)($_POST[$n] ?? ''))), 0, $m);
    $urunler = [];
    foreach ((array)json_decode((string)($_POST['urunler_json'] ?? '[]'), true) as $u) {
        if (!is_array($u) || empty($u['n'])) continue;
        $f = fiyat_sayi((string)($u['f'] ?? '')); $d = fiyat_sayi((string)($u['d'] ?? ''));
        $urunler[] = ['s' => preg_replace('/[^a-z0-9\-]/', '', (string)($u['s'] ?? '')), 'b' => mb_substr((string)($u['b'] ?? ''), 0, 60), 'n' => mb_substr((string)$u['n'], 0, 160),
            'i' => preg_match('~^/assets/img/[\w\-.]+$~', (string)($u['i'] ?? '')) ? $u['i'] : '', 'f' => $f, 'd' => $d, 'ind' => !empty($u['ind']) && $f && $d && $d < $f,
            'k' => mb_substr(trim((string)($u['k'] ?? '')), 0, 300)];
        if (count($urunler) >= 20) break;
    }
    $yeniR = ['token' => $r['token'] ?? bin2hex(random_bytes(16)), 'olusturma' => $r['olusturma'] ?? date('c'), 'guncelleme' => date('c'), 'gonderim' => $r['gonderim'] ?? null,
        'cilt_tipi' => $t('cilt_tipi', 80), 'bulgular' => $t('bulgular'), 'sabah' => $t('sabah'), 'aksam' => $t('aksam'), 'haftalik' => $t('haftalik', 1500),
        'islemler' => $t('islemler', 1500), 'notlar' => $t('notlar'), 'kontrol' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['kontrol'] ?? '')) ? $_POST['kontrol'] : '',
        'ucret_notu' => !empty($_POST['ucret_notu']), 'dil' => (($_POST['dil'] ?? '') === 'en' ? 'en' : 'tr'), 'urunler' => $urunler];
    if ($sira !== null) $liste[$sira] = $yeniR; else { $liste[] = $yeniR; $sira = count($liste) - 1; }
    $k['receteler'] = $liste; unset($k['recete']);
    if (($k['durum'] ?? 'Yeni') === 'Yeni') $k['durum'] = 'İncelendi';
    kayit_yaz($id, $k);
    @file_put_contents(recete_dizini() . '/' . $yeniR['token'], $id);
    header('Location: recete_duzenle.php?id=' . $id . '&r=' . $yeniR['token'] . '&ok=1', true, 303); exit;
}
$yeni = empty($r['token']);
$no = $sira !== null ? $sira + 1 : count($liste) + 1;
$ctEn = ['Yağlı' => 'Oily', 'Kuru' => 'Dry', 'Karma (T bölgesi yağlı)' => 'Combination', 'Normal' => 'Normal', 'Emin değilim' => ''];
$r += ['dil' => $k['dil'] ?? 'tr', 'cilt_tipi' => (($k['dil'] ?? 'tr') === 'en' ? ($ctEn[$v('cilt_tipi')] ?? $v('cilt_tipi')) : $v('cilt_tipi')), 'bulgular' => '', 'sabah' => '', 'aksam' => '', 'haftalik' => '', 'islemler' => '', 'notlar' => '', 'kontrol' => '', 'ucret_notu' => true, 'urunler' => []];
$secili = array_map(fn($u) => ['s' => $u['s'], 'b' => $u['b'], 'n' => $u['n'], 'i' => $u['i'], 'f' => $u['f'] === null ? '' : fiyat_yaz($u['f']), 'd' => $u['d'] === null ? '' : fiyat_yaz($u['d']), 'ind' => $u['ind'], 'k' => $u['k']], $r['urunler']);
$tumu = (string)@file_get_contents(__DIR__ . '/urunler.json') ?: '[]';
$ilk = $k['fotolar'][0]['dosya'] ?? '';
sayfa_bas('Reçete: ' . $v('ad'));
?>
<style>.w{max-width:900px}.sec{background:#fff;border:1px solid #DCE2D8;border-radius:16px;padding:18px 20px;margin:0 0 16px}.sec h2{font-size:17px;margin:0 0 10px}
textarea{min-height:84px;resize:vertical}.cols textarea{min-height:130px}.hint{color:#56625D;font-size:13.5px;margin:4px 0 0}.cols{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.who{display:flex;gap:14px;align-items:center}.who img{width:64px;height:80px;object-fit:cover;border-radius:10px}.who p{margin:0}
.pick{position:relative}.res{position:absolute;z-index:5;left:0;right:0;top:100%;background:#fff;border:1px solid #C9D2C6;border-radius:12px;max-height:340px;overflow:auto;box-shadow:0 10px 30px rgba(0,0,0,.12)}
.res button{display:flex;gap:10px;align-items:center;width:100%;border:0;background:none;padding:8px 10px;text-align:left;font:inherit;font-size:14px;cursor:pointer;border-bottom:1px solid #EEF1EC}.res button:hover{background:#F2F5F0}
.res img,.it img{width:46px;height:46px;object-fit:contain;border-radius:8px;background:#F7F7F2;flex:none}.res small{color:#56625D;display:block}
.it{border:1px solid #DCE2D8;border-radius:12px;padding:12px;margin-top:10px;display:grid;grid-template-columns:46px 1fr auto;gap:10px 12px;align-items:start}
.it .nm{font-weight:700;font-size:14.5px}.it .br{color:#56625D;font-size:13px}.it .x{border:0;background:#F2F5F0;border-radius:8px;width:32px;height:32px;cursor:pointer;font-size:16px}
.it .fx{grid-column:1/-1;display:grid;grid-template-columns:auto 1fr 1fr;gap:10px;align-items:end}.it .fx label{margin:0;font-size:13px}.it .fx input[type=text]{padding:8px 10px}
.it .fx .tg{display:flex;gap:8px;align-items:center;font-weight:700;font-size:14px;padding-bottom:9px;white-space:nowrap}.it .fx .tg input{width:20px;height:20px}
.it .kl{grid-column:1/-1}.it .kl input{padding:8px 10px}.it input[type=text]{width:100%;box-sizing:border-box;border:1px solid #C9D2C6;border-radius:10px;font:inherit}
.it .off{opacity:.45}.ac{position:sticky;bottom:0;background:#F7F7F2;padding:12px 0;display:flex;gap:10px;flex-wrap:wrap;align-items:center;border-top:1px solid #DCE2D8}
.wa{background:#25A55F}.bos{color:#56625D;font-size:14px;margin:10px 0 0}
@media(max-width:640px){.cols{grid-template-columns:1fr}.it .fx{grid-template-columns:1fr 1fr}.it .fx .tg{grid-column:1/-1;padding:0}}</style>
<div class="w">
<a href="goruntule.php?id=<?= $e($id) ?>#receteler">‹ Başvuruya ve tüm reçetelere dön</a>
<h1 style="margin-top:10px">Reçete <?= $no ?><?= $yeni ? ' (yeni)' : '' ?></h1>
<p class="hint" style="margin:0 0 14px"><?php if ($yeni): ?>Oluşturma tarihi kaydettiğinizde eklenir: <?= $e(tarih_tr(date('c'))) ?><?php else: ?>Oluşturma: <?= $e(tarih_tr($r['olusturma'], true)) ?><?php if (($r['guncelleme'] ?? '') !== ($r['olusturma'] ?? '')): ?> · Son düzenleme: <?= $e(tarih_tr($r['guncelleme'], true)) ?><?php endif; ?><?php if (!empty($r['gonderim'])): ?> · Gönderildi: <?= $e(tarih_tr($r['gonderim'], true)) ?><?php endif; ?><?php endif; ?></p>
<?php if ($kaydedildi): ?><p class="ok">Reçete kaydedildi ✓ Önizleyip danışana gönderebilirsiniz.</p><?php endif; ?>
<div class="sec who"><?php if ($ilk): ?><img src="goruntule.php?id=<?= $e($id) ?>&amp;f=<?= $e(rawurlencode($ilk)) ?>" alt=""><?php endif; ?>
<div><p><b><?= $e($v('ad')) ?></b> · <?= $e($v('yas')) ?> · kendi gözlemi: <?= $e($v('cilt_tipi')) ?></p><p class="hint"><?= $e($v('problem')) ?></p></div></div>
<form method="post" id="rf"><input type="hidden" name="csrf" value="<?= $e(csrf()) ?>"><input type="hidden" name="urunler_json" id="uj"><input type="hidden" name="r" value="<?= $e($r['token'] ?? '') ?>">
<div class="sec"><label style="margin-top:0">Reçete dili</label><select name="dil"><option value="tr"<?= $r['dil'] === 'tr' ? ' selected' : '' ?>>Türkçe</option><option value="en"<?= $r['dil'] === 'en' ? ' selected' : '' ?>>English (İngilizce)</option></select>
<p class="hint">English seçerseniz danışanın sayfasındaki başlıklar, düğmeler ve WhatsApp mesajı İngilizce olur. Değerlendirme ve rutin metinlerini de İngilizce yazın.</p></div>
<div class="sec"><h2>Cilt değerlendirmesi</h2>
<label>Cilt tipi</label><input type="text" name="cilt_tipi" value="<?= $e($r['cilt_tipi']) ?>" list="tipler" style="width:100%;box-sizing:border-box;border:1px solid #C9D2C6;border-radius:10px;padding:11px 12px;font:inherit">
<datalist id="tipler"><option>Yağlı</option><option>Kuru</option><option>Karma</option><option>Normal</option><option>Hassas</option><option>Karma, hassas</option><option>Nemsiz (dehidrate)</option><option>Oily</option><option>Dry</option><option>Combination</option><option>Sensitive</option><option>Dehydrated</option></datalist>
<label>Analiz sonucu / bulgular</label><textarea name="bulgular" placeholder="Örn. Yanaklarda güneş kaynaklı leke, T bölgesinde genişlemiş gözenek ve yağlanma, cilt bariyeri hassas."><?= $e($r['bulgular']) ?></textarea></div>
<div class="sec"><h2>Bakım rutini</h2><p class="hint" style="margin-top:-6px">Her adımı ayrı satıra yazın; danışanın sayfasında numaralı liste olarak görünür.</p>
<div class="cols"><div><label>☀ Sabah</label><textarea name="sabah" placeholder="Temizleme jeli ile yıkayın&#10;C vitamini serumu&#10;Nemlendirici&#10;SPF 50 güneş koruyucu"><?= $e($r['sabah']) ?></textarea></div>
<div><label>☾ Akşam</label><textarea name="aksam" placeholder="Makyaj temizleme&#10;Temizleme jeli&#10;Leke serumu&#10;Nemlendirici"><?= $e($r['aksam']) ?></textarea></div></div>
<label>Haftalık bakım (isteğe bağlı)</label><textarea name="haftalik" style="min-height:56px" placeholder="Örn. Haftada 1 kez enzim peeling maskesi"><?= $e($r['haftalik']) ?></textarea></div>
<div class="sec"><h2>Önerilen ürünler</h2>
<div class="pick"><input type="search" id="ara" placeholder="Ürün veya marka ara… (örn. genosys, leke, serum)" autocomplete="off"><div class="res" id="res" hidden></div></div>
<div id="sel"></div><p class="bos" id="bos">Henüz ürün eklenmedi. Yukarıdan arayıp ekleyin.</p>
<p class="hint">“İndirim” kutusunu işaretlerseniz danışan indirim oranını, eski ve yeni fiyatı görür. İşaretlemezseniz yalnızca normal fiyat görünür, indirim yazısı çıkmaz. Fiyatı boş bırakırsanız “Fiyat bilgisi için bize yazın” görünür.</p></div>
<div class="sec"><h2>Ek bilgiler</h2>
<label>Merkezde önerilen uygulamalar (isteğe bağlı)</label><textarea name="islemler" style="min-height:56px" placeholder="Örn. 4 seans Green Peel, 15 gün arayla"><?= $e($r['islemler']) ?></textarea>
<label>Dikkat edilecekler / notlar</label><textarea name="notlar" style="min-height:56px" placeholder="Örn. Retinol kullandığınız akşamlarda peeling yapmayın. Güneş koruyucuyu 2-3 saatte bir yenileyin."><?= $e($r['notlar']) ?></textarea>
<div class="cols"><div><label>Kontrol tarihi (isteğe bağlı)</label><input type="date" name="kontrol" value="<?= $e($r['kontrol']) ?>" style="width:100%;box-sizing:border-box;border:1px solid #C9D2C6;border-radius:10px;padding:10px 12px;font:inherit"></div>
<label style="display:flex;gap:10px;align-items:center;font-weight:500;margin-top:30px"><input type="checkbox" name="ucret_notu" value="1"<?= $r['ucret_notu'] ? ' checked' : '' ?> style="width:20px;height:20px"> “Ürünleri bizden alırsanız <?= ANALIZ_UCRETI ?> analiz ücreti alınmaz” notu görünsün</label></div></div>
<div class="ac"><button class="btn">Reçeteyi kaydet</button>
<?php if (!$yeni && !empty($r['token'])): ?><a class="btn lt" href="recete.php?k=<?= $e($r['token']) ?>" target="_blank" rel="noopener">Danışanın göreceği hali</a>
<a class="btn wa" href="recete_duzenle.php?id=<?= $e($id) ?>&amp;r=<?= $e($r['token']) ?>&amp;gonder=<?= $e(csrf()) ?>" target="_blank" rel="noopener">WhatsApp’tan danışana gönder</a><?php endif; ?></div>
</form></div>
<script>(function(){
var ALL=<?= $tumu ?>,SEL=<?= json_encode($secili, JSON_UNESCAPED_UNICODE) ?>;
var q=document.getElementById("ara"),res=document.getElementById("res"),sel=document.getElementById("sel"),bos=document.getElementById("bos");
function esc(s){return String(s==null?"":s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]})}
function norm(s){return String(s).toLocaleLowerCase("tr").normalize("NFD").replace(/[\u0300-\u036f]/g,"")}
function draw(){sel.innerHTML="";bos.hidden=SEL.length>0;SEL.forEach(function(u,i){var d=document.createElement("div");d.className="it";
d.innerHTML='<img src="'+esc(u.i)+'" alt=""><div><div class="nm">'+esc(u.n)+'</div><div class="br">'+esc(u.b)+'</div></div><button type="button" class="x" title="Çıkar">✕</button>'+
'<div class="fx"><label class="tg"><input type="checkbox" class="ind"'+(u.ind?" checked":"")+'> İndirim</label><label>Normal fiyat<input type="text" class="f" value="'+esc(u.f)+'" placeholder="Örn. 3.500"></label>'+
'<label class="dl">İndirimli fiyat<input type="text" class="d" value="'+esc(u.d)+'" placeholder="Örn. 2.000"></label></div>'+
'<div class="kl"><input type="text" class="k" value="'+esc(u.k)+'" placeholder="Kullanım (isteğe bağlı): örn. Akşam, temiz cilde 2-3 damla"></div>';
var ind=d.querySelector(".ind"),dl=d.querySelector(".dl");function t(){dl.classList.toggle("off",!ind.checked)}t();
ind.onchange=function(){u.ind=ind.checked;t()};d.querySelector(".f").oninput=function(e){u.f=e.target.value};d.querySelector(".d").oninput=function(e){u.d=e.target.value};
d.querySelector(".k").oninput=function(e){u.k=e.target.value};d.querySelector(".x").onclick=function(){SEL.splice(i,1);draw()};sel.appendChild(d)})}
function search(){var t=norm(q.value.trim());if(!t){res.hidden=true;return}var w=t.split(/\s+/),out=ALL.filter(function(p){var h=norm(p.b+" "+p.n);return w.every(function(x){return h.indexOf(x)>-1})}).slice(0,40);
res.innerHTML=out.length?"":'<button type="button" disabled>Sonuç yok</button>';out.forEach(function(p){var b=document.createElement("button");b.type="button";
b.innerHTML='<img src="'+esc(p.i)+'" alt=""><span>'+esc(p.n)+'<small>'+esc(p.b)+(p.f?" · "+esc(p.d||p.f):" · fiyat yok")+'</small></span>';
b.onclick=function(){if(!SEL.some(function(u){return u.s===p.s}))SEL.push({s:p.s,b:p.b,n:p.n,i:p.i,f:p.f,d:p.d,ind:!!p.d,k:""});draw();q.value="";res.hidden=true;q.focus()};res.appendChild(b)});res.hidden=false}
q.addEventListener("input",search);q.addEventListener("focus",search);document.addEventListener("click",function(e){if(!e.target.closest(".pick"))res.hidden=true});
q.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();var b=res.querySelector("button:not([disabled])");if(b)b.click()}});
document.getElementById("rf").addEventListener("submit",function(){document.getElementById("uj").value=JSON.stringify(SEL)});draw()})();</script>
</body></html>
