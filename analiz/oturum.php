<?php
/* Panel girişi: şifre, oturum ve form güvenliği */
declare(strict_types=1);
require_once __DIR__ . '/ayarlar.php';

function sifre_dosyasi(): string { return analiz_klasoru() . '/.panel_sifre.json'; }
function sifre_var(): bool { return is_file(sifre_dosyasi()); }

function oturum_baslat(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $sd = analiz_klasoru() . '/.oturumlar';
    if (!is_dir($sd)) @mkdir($sd, 0700, true);
    ini_set('session.save_path', $sd);
    ini_set('session.gc_maxlifetime', (string)(30 * 86400));
    ini_set('session.use_strict_mode', '1');
    session_name('ta_panel');
    session_set_cookie_params(['lifetime' => 30 * 86400, 'path' => '/analiz/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
function girisli(): bool { oturum_baslat(); return !empty($_SESSION['giris']); }
function csrf(): string { oturum_baslat(); return $_SESSION['csrf']; }
function csrf_kontrol(): void { oturum_baslat(); if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Oturum süresi doldu, sayfayı yenileyin.'); } }

function deneme_dosyasi(): string { return analiz_klasoru() . '/.giris_' . substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . 'ta-giris'), 0, 16); }
function deneme_sayisi(): int { $t = time(); return count(array_filter(array_map('intval', @file(deneme_dosyasi(), FILE_IGNORE_NEW_LINES) ?: []), fn($x) => $x > $t - 900)); }
function deneme_ekle(): void { @file_put_contents(deneme_dosyasi(), time() . "\n", FILE_APPEND); }

function sayfa_bas(string $baslik): void {
    header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store, private'); header('Referrer-Policy: no-referrer');
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . htmlspecialchars($baslik) . '</title><style>' . panel_css() . '</style></head><body>';
}
function panel_css(): string { return 'body{margin:0;font:15.5px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif;background:#F7F7F2;color:#1F2A27}a{color:#4D6A5A}
.w{max-width:1100px;margin:0 auto;padding:24px 18px 60px}.box{max-width:380px;margin:12vh auto;background:#fff;border:1px solid #DCE2D8;border-radius:16px;padding:28px}
h1{font-size:23px;margin:0 0 6px}.m{color:#56625D;font-size:14px;margin:0 0 18px}label{display:block;font-weight:600;margin:12px 0 6px}
input[type=password],input[type=search],select,textarea{width:100%;box-sizing:border-box;border:1px solid #C9D2C6;border-radius:10px;padding:11px 12px;font:inherit;background:#fff}
.btn{display:inline-block;border:0;border-radius:999px;padding:11px 20px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none;background:#24342E;color:#fff}
.btn.lt{background:#fff;color:#24342E;border:1px solid #C9D2C6}.hata{background:#FCEBEA;color:#A23431;border-radius:10px;padding:10px 12px;font-size:14px}.ok{background:#E4EBE3;border-radius:10px;padding:10px 12px;font-size:14px}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}'; }

/* giriş yoksa giriş formunu gösterip durdurur */
function giris_gerekli(): void {
    if (girisli()) return;
    $hata = '';
    if (!sifre_var()) { sayfa_bas('Analiz kayıtları'); echo '<div class="box"><h1>Panel henüz kurulmadı</h1><p class="m">Kurulum bağlantısıyla şifrenizi belirleyin.</p></div></body></html>'; exit; }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['sifre'])) {
        if (deneme_sayisi() >= 8) $hata = 'Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.';
        else {
            $h = json_decode((string)file_get_contents(sifre_dosyasi()), true)['hash'] ?? '';
            if ($h && password_verify((string)$_POST['sifre'], $h)) { session_regenerate_id(true); $_SESSION['giris'] = time(); header('Location: ' . ($_SERVER['REQUEST_URI'] ?? 'panel.php'), true, 303); exit; }
            deneme_ekle(); $hata = 'Şifre hatalı.';
        }
    }
    sayfa_bas('Giriş · Analiz kayıtları');
    echo '<form class="box" method="post"><h1>Analiz kayıtları</h1><p class="m">Tuğba Akkaya Güzellik ve Estetik Merkezi</p>' . ($hata ? '<p class="hata">' . htmlspecialchars($hata) . '</p>' : '') .
        '<label for="s">Şifre</label><input id="s" type="password" name="sifre" autocomplete="current-password" required autofocus><p><button class="btn">Giriş yap</button></p><p class="m">Bu cihazda 30 gün açık kalır.</p></form></body></html>';
    exit;
}
