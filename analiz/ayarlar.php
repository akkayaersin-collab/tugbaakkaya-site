<?php
declare(strict_types=1);
/* Online cilt analizi ayarları */
const SAKLAMA_GUN = 730;                                  // kayıtlar 2 yıl saklanır, sonra otomatik silinir
const KURULUM_KODU = '9d67ab156e9d62a672823a36';            // panelin ilk şifresini belirleme kodu (şifre konduktan sonra işe yaramaz)
const BILDIRIM_EPOSTA = 'tugbaakkayaguzellik@gmail.com'; // yedek bildirim adresi ('' yaparsanız e-posta gitmez)

/* Fotoğraflar web kökünün dışında saklanır (tarayıcıdan doğrudan açılamaz). */
function analiz_klasoru(): string {
    $adaylar = [dirname(__DIR__, 3) . '/analiz_kayitlari', __DIR__ . '/_kayitlar'];
    foreach ($adaylar as $k) {
        if (is_dir($k) || @mkdir($k, 0700, true)) {
            if (is_writable($k)) {
                if (!file_exists($k . '/.htaccess')) @file_put_contents($k . '/.htaccess', "Require all denied\nDeny from all\n");
                return $k;
            }
        }
    }
    http_response_code(500); exit('Depolama klasörü oluşturulamadı.');
}

/* kayıt okuma yardımcıları */
function kayit_oku(string $id): ?array {
    if (!preg_match('/^[a-f0-9]{32}$/', $id)) return null;
    $j = analiz_klasoru() . '/' . $id . '/kayit.json';
    if (!is_file($j)) return null;
    $k = json_decode((string)file_get_contents($j), true);
    return is_array($k) ? $k : null;
}
function kayit_yaz(string $id, array $k): void {
    $j = analiz_klasoru() . '/' . $id . '/kayit.json';
    file_put_contents($j, json_encode($k, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    @chmod($j, 0600);
}
function kayit_sil(string $id): void {
    if (!preg_match('/^[a-f0-9]{32}$/', $id)) return;
    $d = analiz_klasoru() . '/' . $id;
    array_map('unlink', glob($d . '/*') ?: []); @rmdir($d);
}
function kayit_zamani(array $k, string $dir): int { $t = strtotime((string)($k['tarih'] ?? '')); return $t ?: (int)filemtime($dir); }
const DURUMLAR = ['Yeni', 'İncelendi', 'Analiz gönderildi', 'Ürün aldı (ücretsiz)', 'Analiz ücreti alındı'];

/* reçete yardımcıları */
function fiyat_sayi(string $s): ?float {
    $s = trim(str_replace(['₺', 'TL', 'tl', ' ', "\u{00A0}"], '', $s));
    if ($s === '') return null;
    if (str_contains($s, ',')) $s = str_replace(',', '.', str_replace('.', '', $s));
    elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
    return is_numeric($s) ? (float)$s : null;
}
function fiyat_yaz(?float $n): string { return $n === null ? '' : number_format($n, 2, ',', '.') . ' ₺'; }
function recete_dizini(): string { $d = analiz_klasoru() . '/.receteler'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
const UZMAN_UNVAN = 'Tuğba Akkaya · Usta Öğretici · Uzman Estetisyen';
const ANALIZ_UCRETI = '1.000 TL';

/* bir danışanın reçeteleri (eski tek reçeteli kayıtlar da listeye çevrilir) */
function receteler(array $k): array {
    $l = $k['receteler'] ?? [];
    if (!$l && !empty($k['recete']['token'])) $l = [$k['recete']];
    return array_values(array_filter($l, fn($r) => !empty($r['token'])));
}
function tarih_tr($iso, bool $saat = false): string {
    $ay = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $t = strtotime((string)$iso); if (!$t) return '';
    return date('j', $t) . ' ' . $ay[(int)date('n', $t)] . ' ' . date('Y', $t) . ($saat ? ' ' . date('H:i', $t) : '');
}
