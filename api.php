<?php
/**
 * Kur'an-ı Kerim JSON API Endpoint
 * Çeviri: Prof. Dr. Yaşar Nuri Öztürk
 * Karşılaştırmalı Mealler: Elmalılı Hamdi Yazır, Süleyman Ateş, Diyanet İşleri
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/db.php';

// Push anahtar ve abonelik dizini. Ortam değişkeniyle değiştirilebilir (kod düzenlemeden kurulum).
$pushDizin = rtrim((string)(getenv('KURAN_PUSH_DIR') ?: '/var/lib/kuran-push'), '/\\');

/**
 * IP başına basit sabit pencere sınırı (dakikada en fazla $limit istek).
 * Sınır denetimi yapılamazsa (dosya açılamazsa) isteği engellemez.
 * Not: Arkada bir ters vekil (proxy) varsa REMOTE_ADDR vekilin adresidir; o durumda sınır paylaşılır.
 */
function kuranHizSiniriAsildi(int $limit = 20): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'bilinmeyen';
    $dosya = sys_get_temp_dir() . '/kuran-hiz-' . hash('sha256', $ip) . '.json';
    $fp = @fopen($dosya, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    $simdi = time();
    $durum = json_decode((string)stream_get_contents($fp), true);
    if (!is_array($durum) || ($simdi - (int)($durum['t'] ?? 0)) >= 60) {
        $durum = ['t' => $simdi, 'n' => 0];
    }
    $durum['n']++;
    ftruncate($fp, 0); rewind($fp);
    fwrite($fp, json_encode($durum));
    fflush($fp); flock($fp, LOCK_UN); fclose($fp);
    return $durum['n'] > $limit;
}

$action = $_GET['action'] ?? 'search';

try {
    switch ($action) {
        case 'search':
            $q = $_GET['q'] ?? '';
            $surah = isset($_GET['surah']) && is_numeric($_GET['surah']) ? (int)$_GET['surah'] : null;
            $revelation = $_GET['revelation'] ?? 'all';
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(5, (int)($_GET['limit'] ?? 25)));

            $data = QuranDB::search($q, $surah, $revelation, $page, $limit);
            echo json_encode([
                'status' => 'success',
                'data' => $data
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'surahs':
            $surahs = QuranDB::getSurahs();
            echo json_encode([
                'status' => 'success',
                'data' => $surahs
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'surah':
            $id = (int)($_GET['id'] ?? 1);
            $surah = QuranDB::getSurah($id);
            if (!$surah) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Sure bulunamadı']);
                break;
            }
            $offset = max(0, (int)($_GET['offset'] ?? 0));
            $limit = min(500, max(1, (int)($_GET['limit'] ?? 500)));
            $ayahs = QuranDB::getAyahsBySurah($id, $offset, $limit);

            echo json_encode([
                'status' => 'success',
                'surah' => $surah,
                'ayahs' => $ayahs
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'juz':
            $id = (int)($_GET['id'] ?? 1);
            if ($id < 1 || $id > 30) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Geçersiz Cüz numarası (1-30 olmalı)']);
                break;
            }
            $ayahs = QuranDB::getAyahsByJuz($id);
            echo json_encode([
                'status' => 'success',
                'juz' => $id,
                'ayahs' => $ayahs
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'page':
            $pageNum = (int)($_GET['id'] ?? 1);
            if ($pageNum < 1 || $pageNum > 604) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Geçersiz Sayfa numarası (1-604 olmalı)']);
                break;
            }
            $ayahs = QuranDB::getAyahsByPage($pageNum);
            echo json_encode([
                'status' => 'success',
                'page' => $pageNum,
                'ayahs' => $ayahs
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'favorites':
            $rawIds = $_GET['ids'] ?? '';
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $ayahs = QuranDB::getAyahsByIds($ids);
            echo json_encode([
                'status' => 'success',
                'count' => count($ayahs),
                'ayahs' => $ayahs
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'sajdah':
            $ayahs = QuranDB::getSajdahAyahs();
            echo json_encode([
                'status' => 'success',
                'count' => count($ayahs),
                'ayahs' => $ayahs
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'stats':
            $stats = QuranDB::getStats();
            echo json_encode([
                'status' => 'success',
                'stats' => $stats
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'hadiths':
            $category = $_GET['category'] ?? null;
            $q = $_GET['q'] ?? null;
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(5, (int)($_GET['limit'] ?? 30)));
            $data = QuranDB::getHadiths($category, $q, $page, $limit);
            echo json_encode([
                'status' => 'success',
                'data' => $data
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'hadith_categories':
            $categories = QuranDB::getHadithCategories();
            echo json_encode([
                'status' => 'success',
                'categories' => $categories
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'hadith':
            $id = (int)($_GET['id'] ?? 1);
            $hadith = QuranDB::getHadith($id);
            if (!$hadith) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Hadis bulunamadı']);
                break;
            }
            echo json_encode([
                'status' => 'success',
                'hadith' => $hadith
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'tebrik':
            // Tebrik kartları: data/tebrik.json; yalnızca biçim kurallarından geçen kartlar döner
            $kartlar = [];
            $dosya = __DIR__ . '/data/tebrik.json';
            if (is_file($dosya)) {
                $veri = json_decode((string)file_get_contents($dosya), true);
                $gecerli = ['cuma', 'ramazan', 'kadir', 'bayram', 'kandil', 'dua', 'ozturk'];
                $alanlar = ['id', 'category', 'categoryLabel', 'icon', 'title', 'arabic', 'verseRef', 'translation', 'dua'];
                $gorulen = [];
                foreach (($veri['kartlar'] ?? []) as $k) {
                    if (!is_array($k)) continue;
                    foreach ($alanlar as $alan) {
                        if (!isset($k[$alan]) || !is_string($k[$alan]) || trim($k[$alan]) === '') continue 2;
                    }
                    if (!in_array($k['category'], $gecerli, true)) continue;
                    if (!preg_match('/^[a-z0-9-]{1,40}$/', $k['id']) || isset($gorulen[$k['id']])) continue;
                    if (mb_strlen($k['title']) > 60 || mb_strlen($k['dua']) > 200) continue;
                    $gorulen[$k['id']] = true;
                    $kartlar[] = array_intersect_key($k, array_flip($alanlar));
                }
            }
            header('Cache-Control: public, max-age=300');
            echo json_encode(['status' => 'success', 'kartlar' => $kartlar], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            break;

        case 'push_key':
            // Tarayıcının abone olması için açık (genel) VAPID anahtarı
            $anahtar = trim((string)@file_get_contents($pushDizin . '/public.txt'));
            echo json_encode(['status' => 'success', 'key' => $anahtar], JSON_UNESCAPED_UNICODE);
            break;

        case 'push_subscribe':
        case 'push_unsubscribe':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['status' => 'error', 'message' => 'POST gerekli']);
                break;
            }
            if (kuranHizSiniriAsildi()) {
                http_response_code(429);
                header('Retry-After: 60');
                echo json_encode(['status' => 'error', 'message' => 'Çok fazla istek. Lütfen bir dakika sonra tekrar deneyin.']);
                break;
            }
            $girdi = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
            if (!is_array($girdi)) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Geçersiz istek']);
                break;
            }
            $sub = is_array($girdi['subscription'] ?? null) ? $girdi['subscription'] : [];
            $uc = (string)($sub['endpoint'] ?? ($girdi['endpoint'] ?? ''));
            if (!preg_match('#^https://[A-Za-z0-9._~:/?\#\[\]@!$&\'()*+,;=%-]{10,600}$#', $uc)) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Geçersiz abonelik adresi']);
                break;
            }
            $dosya = $pushDizin . '/subs.json';
            $fp = @fopen($dosya, 'c+');
            if (!$fp) {
                http_response_code(503);
                echo json_encode(['status' => 'error', 'message' => 'Hizmet geçici olarak kullanılamıyor']);
                break;
            }
            flock($fp, LOCK_EX);
            $liste = json_decode((string)stream_get_contents($fp), true);
            if (!is_array($liste)) $liste = [];

            if ($action === 'push_unsubscribe') {
                $liste = array_values(array_filter($liste, fn($s) => ($s['endpoint'] ?? '') !== $uc));
            } else {
                $p256 = (string)($sub['keys']['p256dh'] ?? '');
                $auth = (string)($sub['keys']['auth'] ?? '');
                $sehir = (string)($girdi['city'] ?? '');
                $sehirAd = mb_substr(strip_tags((string)($girdi['cityAd'] ?? $sehir)), 0, 40);
                if (!preg_match('/^[A-Za-z0-9_\-]{10,200}$/', $p256) || !preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $auth) || !preg_match('/^[A-Za-z][A-Za-z\s\'-]{1,39}$/', $sehir)) {
                    flock($fp, LOCK_UN); fclose($fp);
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'Eksik abonelik bilgisi']);
                    break;
                }
                $kayit = ['endpoint' => $uc, 'keys' => ['p256dh' => $p256, 'auth' => $auth], 'city' => $sehir, 'cityAd' => $sehirAd];
                $bulundu = false;
                foreach ($liste as $i => $s) {
                    if (($s['endpoint'] ?? '') === $uc) { $liste[$i] = $kayit; $bulundu = true; break; }
                }
                if (!$bulundu) {
                    if (count($liste) >= 5000) {
                        flock($fp, LOCK_UN); fclose($fp);
                        http_response_code(503);
                        echo json_encode(['status' => 'error', 'message' => 'Kapasite doldu']);
                        break;
                    }
                    $liste[] = $kayit;
                }
            }
            ftruncate($fp, 0); rewind($fp);
            fwrite($fp, json_encode(array_values($liste), JSON_UNESCAPED_UNICODE));
            fflush($fp); flock($fp, LOCK_UN); fclose($fp);
            echo json_encode(['status' => 'success']);
            break;

        default:
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Geçersiz işlem: ' . htmlspecialchars($action)
            ]);
            break;
    }
} catch (Exception $e) {
    // Dahili hata ayrıntısı (dosya yolu vb.) istemciye gönderilmez; sunucu günlüğüne yazılır.
    error_log('[kuran-api] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Sunucu hatası oluştu.'
    ], JSON_UNESCAPED_UNICODE);
}
