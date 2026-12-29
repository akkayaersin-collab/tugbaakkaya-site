<?php
declare(strict_types=1);
/* Online cilt analizi ayarları */
const SAKLAMA_GUN = 30;                                   // kayıtlar bu kadar gün sonra silinir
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
