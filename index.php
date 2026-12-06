<?php
require_once __DIR__ . '/db.php';

$surahs = QuranDB::getSurahs();
$stats = QuranDB::getStats();

// URL parametreleri
$initialQuery = $_GET['q'] ?? '';
$initialSurah = isset($_GET['sure']) ? (int)$_GET['sure'] : 0;
$initialAyah = isset($_GET['ayet']) ? (int)$_GET['ayet'] : 0;
$initialView = $_GET['view'] ?? ($initialSurah > 0 ? 'reader' : 'search');
?>
<!DOCTYPE html>
<html lang="tr" class="light">
<head>
    <!-- Tema, sayfa çizilmeden uygulanır (açılışta beyaz yanıp sönmeyi önler) -->
    <script>try { if (localStorage.getItem('quran_theme_v1') === 'dark') { document.documentElement.className = 'dark'; } } catch (e) {}</script>
    <style>html{background:#faf6ee}html.dark{background:#030712}</style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kur'an-ı Kerim Meali & Akıllı Arama Portalı</title>
    <meta name="description" content="Kur'an-ı Kerim mealleri, karşılaştırmalı mealler, Arapça orijinal metin, sesli dinleme, Sahih Hadisler ve Cuma & özel gün WhatsApp paylaşımları.">
    
    <!-- Tailwind CSS (derlenmiş, CDN yok) -->
    <link rel="stylesheet" href="assets/tailwind.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri+Quran&family=Amiri:ital,wght@0,400;0,700;1,400&family=Inter:wght@300;400;500;600;700;800&family=Cinzel:wght@600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="assets/app.css">
    <link rel="manifest" href="manifest.webmanifest">
    <meta name="theme-color" content="#047857">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Kur&#39;an Portalı">
    <link rel="apple-touch-icon" href="icons/icon-192.png">
</head>
<body class="bg-gray-950 text-gray-100 min-h-screen font-sans antialiased selection:bg-emerald-600 selection:text-white transition-colors duration-200">

    <!-- Üst Başlık & Navigasyon (Kusursuz Hiza, Sıfır Taşma & Ferah Tasarım) -->
    <header class="sticky top-0 z-40 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-b border-gray-200 dark:border-gray-800 shadow-sm transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- 1. Kademe: Marka / Logo ve Hızlı Ayarlar -->
            <div class="flex items-center justify-between h-16 border-b border-gray-100 dark:border-gray-800/60">
                <!-- Logo & Başlık -->
                <div class="flex items-center gap-3 cursor-pointer group" onclick="switchView('search');">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-700 flex items-center justify-center shadow-md shadow-emerald-900/20 group-hover:scale-105 transition-transform duration-200">
                        <i class="fa-solid fa-book-quran text-white text-lg sm:text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-base sm:text-lg font-bold tracking-tight text-gray-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                            Kur'an-ı Kerim
                        </h1>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 hidden sm:block">Arapça Orijinal Metin &bull; Türkçe Mealler &bull; Sesli Dinleme &bull; Sahih Hadisler</p>
                    </div>
                </div>

                <!-- Sağ Araçlar (Okunuş, Font Boyutu & Tema Değiştirici) -->
                <div class="flex items-center gap-2">
                    <!-- Okunuş Göster/Gizle Butonu -->
                    <button onclick="toggleTransliteration()" id="transliteration-toggle" title="Türkçe Okunuşu Göster/Gizle" class="flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 rounded-xl text-xs text-gray-700 dark:text-gray-300 transition">
                        <i class="fa-solid fa-language text-emerald-600 dark:text-emerald-400"></i>
                        <span class="hidden sm:inline font-medium">Okunuş</span>
                    </button>

                    <!-- Arapça Font Boyutu Kontrolü -->
                    <div class="flex items-center bg-gray-100 dark:bg-gray-800 rounded-xl p-0.5 border border-gray-200 dark:border-gray-700 text-xs text-gray-700 dark:text-gray-300">
                        <button onclick="changeFontSize(-2)" title="Arapça Yazıyı Küçült" class="px-2 py-1 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg transition font-bold">A-</button>
                        <span id="font-size-label" class="px-1.5 font-mono text-[11px] font-bold text-emerald-700 dark:text-emerald-400">28px</span>
                        <button onclick="changeFontSize(2)" title="Arapça Yazıyı Büyüt" class="px-2 py-1 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg transition font-bold">A+</button>
                    </div>

                    <!-- Tema Değiştirici (Ferah Krem & Koyu Mod) -->
                    <!-- Mini Namaz Vakti & Şehir Seçici -->
                <div class="hidden md:flex items-center gap-2 bg-gray-100 dark:bg-gray-900 border border-gray-300 dark:border-gray-800 rounded-xl px-2.5 py-1 text-xs text-gray-700 dark:text-gray-300 shadow-inner">
                    <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 text-xs"></i>
                    <select id="header-city-select" onchange="onCityChange(this.value)" class="bg-transparent font-bold text-emerald-800 dark:text-emerald-300 outline-none cursor-pointer text-xs">
                        <!-- 81 İl JS tarafından doldurulacak -->
                    </select>
                    <span class="text-gray-300 dark:text-gray-700">|</span>
                    <div class="flex items-center gap-1.5 cursor-pointer" onclick="switchView('prayer')">
                        <span id="header-prayer-name" class="text-gray-600 dark:text-gray-400 font-medium">Vakit...</span>
                        <span id="header-prayer-countdown" class="font-mono font-bold text-amber-600 dark:text-amber-400">--:--:--</span>
                    </div>
                </div>

                <button onclick="toggleTheme()" id="theme-btn" title="Koyu / Ferah Krem Tema Değiştir" class="p-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-700 dark:text-gray-300 transition flex items-center justify-center">
                        <i class="fa-solid fa-sun text-amber-500 text-sm" id="theme-icon"></i>
                    </button>
                </div>
            </div>

            <!-- 2. Kademe: Birleşik Responsive Navigasyon Sekmeleri (Asla Taşmaz, Her Ekrana Tam Oturur) -->
            <div class="py-2.5">
                <nav class="flex flex-nowrap sm:flex-wrap items-center justify-start gap-1.5 sm:gap-2 w-full overflow-x-auto sm:overflow-visible pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden [&>*]:shrink-0 [&>*]:whitespace-nowrap">
                    <button onclick="switchView('search')" id="nav-search" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-bold transition-all bg-emerald-600 text-white shadow-sm flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i> Arama
                    </button>
                    <button onclick="switchView('learn')" id="nav-learn" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-100/60 dark:bg-emerald-950/80 border border-emerald-500/60 hover:bg-emerald-600 hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap shadow-sm">
                        <i class="fa-solid fa-graduation-cap text-emerald-600 dark:text-emerald-400 text-sm"></i> Kur'an Öğreniyorum
                        <span class="px-1.5 py-0.2 rounded-full bg-amber-500 text-gray-950 text-[9px] font-extrabold shadow-sm">YENİ</span>
                    </button>
                    <button onclick="switchView('prayer')" id="nav-prayer" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-bold text-teal-700 dark:text-teal-300 bg-teal-100/60 dark:bg-teal-950/80 border border-teal-500/60 hover:bg-teal-600 hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap shadow-sm">
                        <i class="fa-solid fa-mosque text-teal-600 dark:text-teal-400 text-xs"></i> Namaz Vakitleri
                    </button>
                    <button onclick="switchView('history')" id="nav-history" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-100/60 dark:bg-amber-950/80 border border-amber-500/60 hover:bg-amber-600 hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap shadow-sm">
                        <i class="fa-solid fa-landmark-dome text-amber-600 dark:text-amber-400 text-xs"></i> İslam Tarihi
                    </button>
                    <button onclick="switchView('surahs')" id="nav-surahs" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-list-ol text-xs"></i> Sureler
                    </button>
                    <button onclick="switchView('juz')" id="nav-juz" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-bookmark text-xs"></i> Cüzler
                    </button>
                    <button onclick="switchView('pages')" id="nav-pages" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-file-lines text-xs"></i> Sayfalar
                    </button>
                    <button onclick="switchView('hadiths')" id="nav-hadiths" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-scroll text-amber-500 text-xs"></i> Sahih Hadisler
                    </button>
                    <button onclick="switchView('greetings')" id="nav-greetings" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-brands fa-whatsapp text-emerald-600 dark:text-emerald-400 text-sm"></i> Cuma & Tebrik
                    </button>
                    <button onclick="switchView('topics')" id="nav-topics" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-tags text-xs text-teal-500"></i> Konu Dizini
                    </button>
                    <button onclick="switchView('sajdah')" id="nav-sajdah" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-hands-praying text-xs text-purple-500"></i> Secde Ayetleri
                    </button>
                    <button onclick="switchView('favorites')" id="nav-favorites" class="nav-btn px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-white transition-all flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-star text-amber-500 text-xs"></i> Favorilerim <span id="favorites-count-badge" class="text-[10px] px-1.5 py-0.2 bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 rounded-full font-bold">0</span>
                    </button>
                </nav>
            <!-- Telefon için sıradaki vakit şeridi -->
            <div class="max-w-7xl mx-auto mt-3 px-3 sm:px-0">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-600/40 bg-emerald-50 dark:bg-emerald-950/40 px-3 py-2">
                    <div class="flex items-center gap-2 text-sm">
                        <i class="fa-solid fa-mosque text-emerald-600 dark:text-emerald-400"></i>
                        <span class="font-bold text-gray-800 dark:text-gray-100" id="serit-vakit-ad">Vakitler yükleniyor...</span>
                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400" id="serit-vakit-sayac">--:--:--</span>
                    </div>
                    <button id="ezan-bildirim-btn-2" data-acik="0" onclick="ezanBildirimToggle()" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white"><i class="fa-regular fa-bell"></i> Ezan bildirimi aç</button>
                </div>
                <div id="uygulama-yukleme-ipucu" class="hidden mt-2 rounded-2xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-xs text-gray-700 dark:text-gray-300">
                    <b>Telefona uygulama olarak yüklemek için:</b>
                    iPhone'da Safari'de <b>Paylaş</b> → <b>Ana Ekrana Ekle</b>; Android'de tarayıcı menüsünden <b>Uygulamayı yükle</b> seçin.
                    <button onclick="ipucuKapat()" class="ml-2 underline text-emerald-600 dark:text-emerald-400">Kapat</button>
                </div>
            </div>
            </div>
        </div>
    </header>

    <!-- Son Kaldığım Yer Bildirim Çubuğu (Varsa) -->
    <div id="last-read-banner" class="hidden bg-emerald-950/80 border-b border-emerald-800/80 px-4 py-2.5 text-xs text-emerald-200">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-bookmark text-emerald-400"></i>
                <span>En son kaldığınız yer: <b id="last-read-text" class="text-white"></b></span>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="goToLastRead()" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded font-medium transition">Kaldığım Yere Git</button>
                <button onclick="dismissLastRead()" class="text-gray-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>
    </div>

    <!-- Ana İçerik Alanı -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

        <!-- 1. GÖRÜNÜM: ARAMA MOTORU (SEARCH VIEW) -->
        <section id="view-search" class="space-y-6">
            <!-- Arama Kutusu ve Filtreler Kartı -->
            <div class="bg-gray-900/90 border border-gray-800 rounded-2xl p-4 sm:p-7 shadow-2xl relative overflow-hidden">
                <div class="absolute -right-20 -top-20 w-72 h-72 bg-emerald-600/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -left-20 -bottom-20 w-72 h-72 bg-teal-600/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="max-w-3xl mx-auto space-y-4">
                    <div class="text-center space-y-1">
                        <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                            Kur'an-ı Kerim'de Kelime ve Ayet Arayın
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-400">
                            Türkçe meallerde, Arapça orijinal lafızlarda veya sure adı / ayet referanslarında anında arayın
                        </p>
                    </div>

                    <!-- Ana Arama Formu -->
                    <form id="search-form" onsubmit="handleSearch(event)" class="relative">
                        <div class="relative flex items-center">
                            <div class="absolute left-4 text-gray-400">
                                <i class="fa-solid fa-magnifying-glass text-lg"></i>
                            </div>
                            <input 
                                type="text" 
                                id="search-input" 
                                value="<?= htmlspecialchars($initialQuery) ?>"
                                placeholder="Örn: helal, healal, 'helal AND temiz', 'cennet OR cehennem', 2:255, Bakara 168 veya حلال..."
                                class="w-full pl-12 pr-28 sm:pr-32 py-3.5 sm:py-4 bg-gray-950/90 border-2 border-gray-700 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/20 rounded-xl text-white placeholder-gray-500 text-sm sm:text-base outline-none transition-all shadow-inner"
                                autocomplete="off"
                            >
                            <div class="absolute right-2 flex items-center gap-1">
                                <button 
                                    type="button" 
                                    onclick="clearSearch()" 
                                    id="clear-btn" 
                                    class="hidden p-2 text-gray-400 hover:text-white rounded-lg hover:bg-gray-800 transition"
                                    title="Temizle"
                                >
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                                <button 
                                    type="submit" 
                                    class="px-4 sm:px-5 py-2 sm:py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-lg text-sm font-semibold shadow-md shadow-emerald-900/30 transition-all flex items-center gap-1.5"
                                >
                                    <span>Ara</span>
                                    <i class="fa-solid fa-arrow-right text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Filtreler -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-gray-400">
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Sure Filtresi -->
                            <div class="flex items-center gap-1.5 bg-gray-950/80 border border-gray-800 rounded-lg px-2.5 py-1.5">
                                <i class="fa-solid fa-filter text-emerald-400 text-[10px]"></i>
                                <span class="text-gray-400">Sure:</span>
                                <select id="filter-surah" onchange="triggerSearch()" class="bg-transparent text-gray-200 outline-none cursor-pointer">
                                    <option value="" class="bg-gray-900 text-white">Tüm Sureler (114)</option>
                                    <?php foreach ($surahs as $s): ?>
                                        <option value="<?= $s['id'] ?>" class="bg-gray-900 text-white" <?= $initialSurah == $s['id'] ? 'selected' : '' ?>>
                                            <?= $s['id'] ?>. <?= htmlspecialchars($s['name_tr']) ?> (<?= $s['ayahs_count'] ?> Ayet)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- İniş Yeri Filtresi -->
                            <div class="flex items-center gap-1.5 bg-gray-950/80 border border-gray-800 rounded-lg px-2.5 py-1.5">
                                <span class="text-gray-400">Dönem:</span>
                                <select id="filter-revelation" onchange="triggerSearch()" class="bg-transparent text-gray-200 outline-none cursor-pointer">
                                    <option value="all" class="bg-gray-900 text-white">Tümü (Mekke & Medine)</option>
                                    <option value="Mekke" class="bg-gray-900 text-white">Mekke Dönemi (<?= $stats['meccan_surahs'] ?> Sure)</option>
                                    <option value="Medine" class="bg-gray-900 text-white">Medine Dönemi (<?= $stats['medinan_surahs'] ?> Sure)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Hızlı İstatistik -->
                        <div class="hidden sm:flex items-center gap-2 text-gray-500 font-mono text-[11px]">
                            <span>6,236 Ayet</span>
                            <span>&bull;</span>
                            <span>114 Sure</span>
                        </div>
                    </div>

                    <!-- Popüler Hızlı Arama Etiketleri -->
                    <div class="pt-2">
                        <div class="flex items-center gap-1.5 text-xs text-gray-400 mb-2">
                            <i class="fa-solid fa-fire text-amber-500 text-xs"></i>
                            <span class="font-medium text-gray-300">Örnek Aramalar & Mantıksal İpuçları:</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <?php 
                            $sampleTags = ['helal', 'healal (yazım toleransı)', 'helal AND temiz', 'cennet OR cehennem', 'haram', 'adalet', 'akıl', 'namaz', 'infak', 'sabır', 'şükür', '2:255', 'Bakara 168', 'حلال'];
                            foreach ($sampleTags as $tag):
                                $val = explode(' (', $tag)[0];
                            ?>
                                <button 
                                    type="button" 
                                    onclick="setSearchTag('<?= htmlspecialchars($val) ?>')" 
                                    class="text-xs bg-gray-800/70 hover:bg-emerald-900/40 hover:text-emerald-300 hover:border-emerald-700/60 border border-gray-700/60 text-gray-300 px-2.5 py-1 rounded-md transition duration-150"
                                >
                                    <?= htmlspecialchars($tag) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            
            <!-- Kur'an Öğreniyorum, Namaz Vakitleri & İslam Tarihi Hızlı Keşif Kartları -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 pt-1">
                <div onclick="switchView('learn')" class="cursor-pointer bg-gradient-to-r from-emerald-950/80 via-teal-950/80 to-gray-900/90 border border-emerald-700/60 hover:border-emerald-400 p-4 rounded-2xl transition-all shadow-lg hover:scale-[1.01] flex items-center justify-between gap-3 group">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-900/90 border border-emerald-600/60 text-emerald-300 flex items-center justify-center text-lg shrink-0 group-hover:bg-emerald-600 group-hover:text-white transition">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs sm:text-sm font-bold text-white group-hover:text-emerald-300 transition">Kur'an Öğreniyorum</h3>
                                <span class="px-1.5 py-0.2 rounded-full bg-amber-500 text-gray-950 text-[9px] font-extrabold">YENİ</span>
                            </div>
                            <p class="text-[11px] text-gray-300 mt-0.5 line-clamp-1">Elif-Bâ, tecvid ve sesli testler.</p>
                        </div>
                    </div>
                    <div class="w-7 h-7 rounded-full bg-emerald-900/50 flex items-center justify-center text-emerald-400 group-hover:bg-emerald-600 group-hover:text-white transition shrink-0">
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </div>
                </div>

                <div onclick="switchView('prayer')" class="cursor-pointer bg-gradient-to-r from-teal-950/80 via-cyan-950/80 to-gray-900/90 border border-teal-700/60 hover:border-teal-400 p-4 rounded-2xl transition-all shadow-lg hover:scale-[1.01] flex items-center justify-between gap-3 group">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-teal-900/90 border border-teal-600/60 text-teal-300 flex items-center justify-center text-lg shrink-0 group-hover:bg-teal-600 group-hover:text-white transition">
                            <i class="fa-solid fa-mosque"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs sm:text-sm font-bold text-white group-hover:text-teal-300 transition">Namaz Vakitleri (81 İl)</h3>
                                <span class="px-1.5 py-0.2 rounded-full bg-teal-500 text-gray-950 text-[9px] font-extrabold">CANLI</span>
                            </div>
                            <p class="text-[11px] text-gray-300 mt-0.5 line-clamp-1">Diyanet vakitleri ve hadisli bildirim.</p>
                        </div>
                    </div>
                    <div class="w-7 h-7 rounded-full bg-teal-900/50 flex items-center justify-center text-teal-400 group-hover:bg-teal-600 group-hover:text-white transition shrink-0">
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </div>
                </div>

                <div onclick="switchView('history')" class="cursor-pointer bg-gradient-to-r from-amber-950/80 via-yellow-950/80 to-gray-900/90 border border-amber-700/60 hover:border-amber-400 p-4 rounded-2xl transition-all shadow-lg hover:scale-[1.01] flex items-center justify-between gap-3 group">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-900/90 border border-amber-600/60 text-amber-300 flex items-center justify-center text-lg shrink-0 group-hover:bg-amber-600 group-hover:text-white transition">
                            <i class="fa-solid fa-landmark-dome"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs sm:text-sm font-bold text-white group-hover:text-amber-300 transition">İslam Tarihi Fihristi</h3>
                                <span class="px-1.5 py-0.2 rounded-full bg-amber-500 text-gray-950 text-[9px] font-extrabold">34 Hadise</span>
                            </div>
                            <p class="text-[11px] text-gray-300 mt-0.5 line-clamp-1">Kıssalar, gazveler ve ayetler.</p>
                        </div>
                    </div>
                    <div class="w-7 h-7 rounded-full bg-amber-900/50 flex items-center justify-center text-amber-400 group-hover:bg-amber-600 group-hover:text-white transition shrink-0">
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </div>
                </div>
            </div>

            <!-- Arama Sonuçları Başlığı, Sayaç ve Dışa Aktarma Butonları -->
            <div id="search-header" class="hidden flex flex-wrap items-center justify-between gap-3 bg-gray-900/60 border border-gray-800/80 px-5 py-3.5 rounded-xl">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-950 text-emerald-400 border border-emerald-800 flex items-center justify-center">
                        <i class="fa-solid fa-list-check text-sm"></i>
                    </div>
                    <div>
                        <h3 id="search-summary-text" class="text-sm font-semibold text-white"></h3>
                        <p class="text-xs text-gray-400" id="search-sub-summary">Arapça orijinal metin ve Türkçe meal eşleşmeleri</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span id="results-count-badge" class="px-3 py-1 bg-emerald-600/20 text-emerald-400 border border-emerald-500/30 rounded-full text-xs font-semibold"></span>
                    
                    <!-- Dışa Aktarma Butonları -->
                    <button onclick="exportResultsAsText()" title="Metin Dosyası Olarak İndir (.txt)" class="px-3 py-1 bg-gray-800 hover:bg-gray-700 text-gray-300 border border-gray-700 rounded-lg text-xs transition flex items-center gap-1">
                        <i class="fa-solid fa-file-arrow-down text-emerald-400"></i> Metin (.txt)
                    </button>
                    <button onclick="window.print()" title="PDF Olarak Kaydet / Yazdır" class="px-3 py-1 bg-gray-800 hover:bg-gray-700 text-gray-300 border border-gray-700 rounded-lg text-xs transition flex items-center gap-1">
                        <i class="fa-solid fa-print text-amber-400"></i> PDF / Yazdır
                    </button>
                </div>
            </div>

            <!-- Yükleniyor / Spinner -->
            <div id="search-loading" class="hidden py-16 text-center space-y-3">
                <div class="inline-block w-10 h-10 border-4 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin"></div>
                <p class="text-sm text-gray-400">Ayetler taranıyor, lütfen bekleyin...</p>
            </div>

            <!-- Sonuç Yok Kartı -->
            <div id="search-empty" class="hidden py-16 text-center bg-gray-900/40 border border-gray-800 rounded-2xl p-8 space-y-3">
                <div class="w-16 h-16 mx-auto rounded-full bg-gray-800 flex items-center justify-center text-gray-500 text-2xl">
                    <i class="fa-regular fa-folder-open"></i>
                </div>
                <h3 class="text-lg font-semibold text-white">Sonuç Bulunamadı</h3>
                <p class="text-sm text-gray-400 max-w-md mx-auto">
                    Aradığınız kelimeye veya kritere uygun ayet bulunamadı. Lütfen kelimeyi kontrol edip tekrar deneyin.
                </p>
            </div>

            <!-- Arama Sonuçları Listesi -->
            <div id="search-results" class="space-y-4"></div>

            <!-- Sayfalama (Pagination) -->
            <div id="search-pagination" class="hidden flex items-center justify-center gap-2 pt-6"></div>
        </section>

        <!-- 2. GÖRÜNÜM: SURELER LİSTESİ (SURAHS VIEW) -->
        <section id="view-surahs" class="hidden space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 bg-gray-900/80 border border-gray-800 p-5 rounded-2xl">
                <div>
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-list-ol text-emerald-400"></i> Kur'an-ı Kerim Sureleri (1-114)
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400">Okumak veya incelemek istediğiniz sureyi seçin</p>
                </div>
                <div class="relative w-full sm:w-64">
                    <i class="fa-solid fa-filter absolute left-3 top-3 text-gray-400 text-xs"></i>
                    <input 
                        type="text" 
                        id="surah-filter-input" 
                        oninput="filterSurahsList(this.value)" 
                        placeholder="Sure adına göre filtrele..." 
                        class="w-full pl-8 pr-3 py-2 bg-gray-950 border border-gray-700 rounded-lg text-xs text-white placeholder-gray-500 outline-none focus:border-emerald-500"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4" id="surahs-grid">
                <?php foreach ($surahs as $s): ?>
                    <div 
                        onclick="openSurah(<?= $s['id'] ?>)" 
                        class="surah-card bg-gray-900/70 hover:bg-gray-850 hover:border-emerald-600/70 border border-gray-800 p-4 rounded-xl cursor-pointer transition-all duration-200 group relative overflow-hidden shadow-sm hover:shadow-emerald-950/20"
                        data-name="<?= htmlspecialchars(mb_strtolower($s['name_tr'] . ' ' . $s['name_en'] . ' ' . $s['id'])) ?>"
                    >
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-gray-800 group-hover:bg-emerald-600 group-hover:text-white text-emerald-400 font-bold text-xs flex items-center justify-center border border-gray-700 transition">
                                    <?= $s['id'] ?>
                                </div>
                                <div>
                                    <h4 class="font-bold text-white text-sm group-hover:text-emerald-300 transition">
                                        <?= htmlspecialchars($s['name_tr']) ?>
                                    </h4>
                                    <p class="text-[11px] text-gray-400"><?= htmlspecialchars($s['name_en']) ?></p>
                                </div>
                            </div>
                            <span class="text-base font-quran text-gray-400 group-hover:text-emerald-400 transition" dir="rtl">
                                <?= htmlspecialchars($s['name_ar']) ?>
                            </span>
                        </div>
                        <div class="mt-3 pt-3 border-t border-gray-800/80 flex items-center justify-between text-[11px] text-gray-400">
                            <span class="flex items-center gap-1">
                                <i class="fa-regular fa-file-lines text-emerald-500"></i> <?= $s['ayahs_count'] ?> Ayet
                            </span>
                            <span class="px-2 py-0.5 rounded-full <?= $s['revelation_type'] === 'Mekke' ? 'bg-amber-950/60 text-amber-400 border border-amber-800/50' : 'bg-blue-950/60 text-blue-400 border border-blue-800/50' ?>">
                                <?= $s['revelation_type'] ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 3. GÖRÜNÜM: CÜZLER (JUZ VIEW) -->
        <section id="view-juz" class="hidden space-y-6">
            <div class="bg-gray-900/80 border border-gray-800 p-5 rounded-2xl">
                <h2 class="text-xl font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-bookmark text-emerald-400"></i> 30 Cüz Listesi
                </h2>
                <p class="text-xs sm:text-sm text-gray-400">Cüz bazlı okuma ve hatim takibi</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 lg:grid-cols-6 gap-3">
                <?php for ($i = 1; $i <= 30; $i++): ?>
                    <button 
                        onclick="openJuz(<?= $i ?>)" 
                        class="bg-gray-900/70 hover:bg-emerald-950 hover:border-emerald-600 border border-gray-800 p-4 rounded-xl text-center transition group space-y-1"
                    >
                        <div class="w-10 h-10 mx-auto rounded-full bg-gray-800 group-hover:bg-emerald-600 text-emerald-400 group-hover:text-white font-bold text-sm flex items-center justify-center border border-gray-700 transition">
                            <?= $i ?>
                        </div>
                        <h4 class="font-bold text-sm text-white group-hover:text-emerald-300">
                            <?= $i ?>. Cüz
                        </h4>
                        <p class="text-[11px] text-gray-400">Ayetleri Listele</p>
                    </button>
                <?php endfor; ?>
            </div>
        </section>

        <!-- 4. GÖRÜNÜM: MUSHAF SAYFALARI (PAGES VIEW 1-604) -->
        <section id="view-pages" class="hidden space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 bg-gray-900/80 border border-gray-800 p-5 rounded-2xl">
                <div>
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-file-lines text-emerald-400"></i> Standart Mushaf Sayfaları (1 - 604)
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400">Orijinal Mushaf sayfa yapısına göre okuyun</p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="changePageNumber(-1)" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-xs transition">
                        <i class="fa-solid fa-chevron-left"></i> Önceki Sayfa
                    </button>
                    <select id="page-selector" onchange="openPage(parseInt(this.value))" class="bg-gray-950 border border-gray-700 rounded-lg px-3 py-1.5 text-xs text-white outline-none">
                        <?php for ($p = 1; $p <= 604; $p++): ?>
                            <option value="<?= $p ?>">Sayfa <?= $p ?></option>
                        <?php endfor; ?>
                    </select>
                    <button onclick="changePageNumber(1)" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-xs transition">
                        Sonraki Sayfa <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div id="page-ayahs-list" class="space-y-4"></div>
        </section>

        <!-- 5. GÖRÜNÜM: FAVORİLERİM (FAVORITES VIEW) -->
        <section id="view-favorites" class="hidden space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 bg-gray-900/80 border border-gray-800 p-5 rounded-2xl">
                <div>
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-star text-amber-400"></i> Yıldızlı Ayetlerim (Favoriler)
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400">Kaydettiğiniz ve üzerinde çalıştığınız ayetler</p>
                </div>
                <button onclick="clearAllFavorites()" class="px-3 py-1.5 bg-red-950/60 hover:bg-red-900 border border-red-800 text-red-300 rounded-lg text-xs transition">
                    <i class="fa-solid fa-trash-can"></i> Tümünü Temizle
                </button>
            </div>
            <div id="favorites-results" class="space-y-4"></div>
        </section>

        <!-- 6. GÖRÜNÜM: SECDE AYETLERİ (SAJDAH VIEW) -->
        <section id="view-sajdah" class="hidden space-y-6">
            <div class="bg-gray-900/80 border border-gray-800 p-5 rounded-2xl">
                <h2 class="text-xl font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-hands-praying text-emerald-400"></i> Kur'an-ı Kerim'deki Tilavet Secdesi Ayetleri
                </h2>
                <p class="text-xs sm:text-sm text-gray-400">Kur'an-ı Kerim'deki tilavet secdesi ayetleri, orijinal Arapça metinleri ve Türkçe mealleri</p>
            </div>
            <div id="sajdah-results" class="space-y-4"></div>
        </section>

        <!-- 7. GÖRÜNÜM: KONU VE KAVRAM DİZİNİ (TOPICS VIEW) -->
        <section id="view-topics" class="hidden space-y-6">
            <div class="bg-gray-900/80 border border-gray-800 p-5 rounded-2xl">
                <h2 class="text-xl font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-tags text-emerald-400"></i> Kur'an Kavramları ve Konu Dizini
                </h2>
                <p class="text-xs sm:text-sm text-gray-400">Temel İslami ve Kur'ani kavramları tek tıkla arayın</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php 
                $topicCategories = [
                    'Helal & Haram ve Hükümler' => ['helal', 'haram', 'faiz', 'riba', 'miras', 'vasiyet', 'nikah', 'talak', 'yemin', 'kurban'],
                    'İbadetler & Ameller' => ['namaz', 'salat', 'oruç', 'hac', 'zekat', 'infak', 'sadaka', 'dua', 'zikir', 'tesbih'],
                    'Ahlak & Erdemler' => ['adalet', 'akıl', 'ilim', 'sabır', 'şükür', 'af', 'ihsan', 'dürüstlük', 'emanet', 'ahde vefa'],
                    'İman Esasları' => ['allah', 'tevhid', 'peygamber', 'resul', 'ahiret', 'cennet', 'cehennem', 'melek', 'vahiy', 'kıyamet'],
                    'Sosyal Hayat & İnsan' => ['anne baba', 'akraba', 'yetim', 'yoksul', 'komşu', 'barış', 'kardeşlik', 'istişare', 'zulüm', 'haksızlık'],
                    'Tefekkür & Yaratılış' => ['gökler', 'yeryüzü', 'güneş', 'ay', 'yıldızlar', 'yağmur', 'deniz', 'insanın yaratılışı', 'ibret', 'delil']
                ];
                foreach ($topicCategories as $catName => $topics):
                ?>
                    <div class="bg-gray-900/70 border border-gray-800 rounded-xl p-5 space-y-3">
                        <h3 class="font-bold text-emerald-400 text-sm border-b border-gray-800 pb-2 flex items-center gap-2">
                            <i class="fa-solid fa-bookmark text-xs"></i> <?= $catName ?>
                        </h3>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach ($topics as $top): ?>
                                <button 
                                    onclick="setSearchTag('<?= $top ?>')" 
                                    class="px-2.5 py-1.5 rounded-lg bg-gray-800 hover:bg-emerald-600 hover:text-white text-gray-300 text-xs transition flex items-center gap-1"
                                >
                                    <i class="fa-solid fa-search text-[10px] opacity-60"></i> <?= ucfirst($top) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 8. GÖRÜNÜM: ÖZEL GÜNLER, CUMA & KANDİL TEBRİKLERİ (GREETINGS VIEW) -->
        <section id="view-greetings" class="hidden space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 bg-gray-900/80 border border-gray-800 p-5 rounded-2xl">
                <div>
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <i class="fa-brands fa-whatsapp text-emerald-500"></i> Özel Günler, Cuma & Kandil Tebrik Merkezi
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-400">Kur'an-ı Kerim ayetleri ve Türkçe meallerle sevdiklerinize WhatsApp mesajı gönderin veya şık görsel kart oluşturun</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs px-3 py-1 bg-emerald-950 text-emerald-300 border border-emerald-800/80 rounded-full font-semibold flex items-center gap-1">
                        <i class="fa-solid fa-wand-magic-sparkles text-amber-400"></i> 1080x1080 HD Kart & WhatsApp
                    </span>
                </div>
            </div>

            <!-- Kategori Filtre Butonları -->
            <div class="flex flex-wrap items-center gap-2 pb-1">
                <button onclick="filterGreetings('all')" class="greeting-filter-btn active px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white transition whitespace-nowrap" data-cat="all">
                    Tümü
                </button>
                <button onclick="filterGreetings('cuma')" class="greeting-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="cuma">
                    🕌 Hayırlı Cumalar
                </button>
                <button onclick="filterGreetings('ramazan')" class="greeting-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="ramazan">
                    🌙 Ramazan & İftar
                </button>
                <button onclick="filterGreetings('kadir')" class="greeting-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="kadir">
                    🌟 Kadir Gecesi
                </button>
                <button onclick="filterGreetings('bayram')" class="greeting-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="bayram">
                    🕋 Ramazan & Kurban Bayramı
                </button>
                <button onclick="filterGreetings('kandil')" class="greeting-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="kandil">
                    ✨ Kandiller (Regaip, Miraç, Berat, Mevlid)
                </button>
                <button onclick="filterGreetings('dua')" class="greeting-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="dua">
                    🤲 Şifa & Sabır & Şükür
                </button>
                <button onclick="filterGreetings('ozturk')" class="greeting-filter-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="ozturk">
                    📖 Tefekkür & Hikmet
                </button>
            </div>

            <!-- Tebrik Kartları Grid -->
            <div id="greetings-cards-container" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- JavaScript tarafından dinamik oluşturulacak -->
            </div>
        </section>

        <!-- 9. GÖRÜNÜM: SAHİH HADİSLER KÜLLİYATI (KÜTÜB-İ SİTTE & RİYAZÜ'S-SALİHİN) -->
        <section id="view-hadiths" class="hidden space-y-6">
            <!-- Başlık ve Sıhhat Güvencesi Kartı -->
            <div class="bg-gray-900/80 border border-gray-800 p-5 sm:p-6 rounded-2xl space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1">
                        <h2 class="text-xl sm:text-2xl font-bold text-white flex items-center gap-2">
                            <i class="fa-solid fa-scroll text-amber-400"></i> Sahih Hadisler Külliyatı
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-400">
                            Peygamber Efendimiz'in (s.a.v.) muteber hadis-i şerifleri (Sahîh-i Buhârî, Sahîh-i Müslim, Tirmizî, Ebû Dâvûd, Nesâî, İbn Mâce). Tam isnad ve kaynaklıdır.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1.5 rounded-full bg-emerald-950 text-emerald-300 border border-emerald-800/80 text-xs font-bold flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-shield-halved text-emerald-400"></i> %100 Sahih İsnad Güvencesi
                        </span>
                    </div>
                </div>

                <!-- Arama Kutusu -->
                <div class="pt-2">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input 
                            type="text" 
                            id="hadith-search-input" 
                            oninput="onHadithSearchInput()" 
                            placeholder="Hadislerde arayın (Örn: niyet, komşu, ilim, merhamet, işçi, ana-baba, emanet, tevekkül)..." 
                            class="w-full pl-10 pr-10 py-2.5 bg-gray-950/80 border border-gray-700/80 rounded-xl text-xs sm:text-sm text-white placeholder-gray-500 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition"
                        >
                        <button onclick="clearHadithSearch()" id="hadith-clear-btn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white p-1">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kategori Filtre Butonları -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar" id="hadith-category-pills">
                <button onclick="filterHadithsByCategory('all')" class="hadith-cat-btn active px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white transition whitespace-nowrap" data-cat="all">
                    Tüm Sahih Hadisler
                </button>
                <button onclick="filterHadithsByCategory('niyet_ihlas')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="niyet_ihlas">
                    Niyet & İhlâs
                </button>
                <button onclick="filterHadithsByCategory('guzel_ahlak')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="guzel_ahlak">
                    Güzel Ahlâk
                </button>
                <button onclick="filterHadithsByCategory('adalet_merhamet')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="adalet_merhamet">
                    Adalet & Merhamet
                </button>
                <button onclick="filterHadithsByCategory('anne_baba')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="anne_baba">
                    Anne-Baba & Aile
                </button>
                <button onclick="filterHadithsByCategory('ilim_amel')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="ilim_amel">
                    İlim & Hikmet
                </button>
                <button onclick="filterHadithsByCategory('helal_haram')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="helal_haram">
                    Helal Kazanç
                </button>
                <button onclick="filterHadithsByCategory('dua_zikir')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="dua_zikir">
                    Dua & İbadet
                </button>
                <button onclick="filterHadithsByCategory('sabir_sukur')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="sabir_sukur">
                    Sabır & Tevekkül
                </button>
                <button onclick="filterHadithsByCategory('komsu_kardeslik')" class="hadith-cat-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-cat="komsu_kardeslik">
                    Komşuluk & Kardeşlik
                </button>
            </div>

            <!-- Hadis Yükleniyor / Boş Durum -->
            <div id="hadith-loading" class="hidden py-16 text-center">
                <div class="inline-block w-8 h-8 border-4 border-emerald-500/30 border-t-emerald-500 rounded-full animate-spin"></div>
                <p class="text-xs text-gray-400 mt-2">Sahih Hadisler yükleniyor...</p>
            </div>

            <!-- Hadis Kartları Listesi -->
            <div id="hadiths-list-container" class="space-y-4"></div>
        </section>

                        <!-- 12. GÖRÜNÜM: 81 İL NAMAZ VAKİTLERİ VE İBADET REHBERİ -->
        <section id="view-prayer" class="hidden space-y-6">
            <!-- Üst Bilgi ve Şehir Seçim Kartı -->
            <div class="bg-gradient-to-r from-teal-950/90 via-emerald-950/90 to-gray-900/90 border border-teal-800/60 p-5 sm:p-7 rounded-2xl space-y-5 shadow-2xl relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-60 h-60 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
                
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1.5 max-w-xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-900/60 border border-teal-700/60 text-teal-300 text-xs font-bold">
                            <i class="fa-solid fa-kaaba text-amber-400"></i> Diyanet Uyumlu (81 İl Canlı Vakitler)
                        </div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white tracking-tight flex items-center gap-2.5">
                            <i class="fa-solid fa-mosque text-teal-400"></i> Namaz Vakitleri
                        </h2>
                        <p class="text-xs sm:text-sm text-teal-100/80 leading-relaxed">
                            Türkiye'nin 81 ili için anlık ezan ve namaz vakitleri, sonraki vakte kalan geri sayım ve vakit girdiğinde hadis-i şerifli hatırlatma.
                        </p>
                    </div>

                    <!-- Şehir Seçimi Dropdown -->
                    <div class="bg-gray-900/90 border border-teal-700/60 rounded-2xl p-3.5 space-y-2 min-w-[240px] shadow-xl">
                        <label class="block text-xs font-bold text-teal-300 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa-solid fa-location-crosshairs text-amber-400"></i> Şehrinizi Seçin (81 İl)
                        </label>
                        <select id="prayer-city-select" onchange="onCityChange(this.value)" class="w-full bg-gray-950 border border-teal-600/50 rounded-xl px-3 py-2 text-sm font-bold text-white outline-none focus:border-teal-400 transition cursor-pointer">
                            <!-- JS tarafından doldurulacak -->
                        </select>
                        <button id="ezan-bildirim-btn" data-acik="0" onclick="ezanBildirimToggle()" class="w-full mt-2 px-3 py-2 rounded-xl bg-emerald-950/60 hover:bg-emerald-900 text-emerald-300 border border-emerald-800/60 text-sm font-semibold"><i class="fa-regular fa-bell"></i> Ezan bildirimi aç</button>
                        <div class="flex items-center justify-between text-[11px] text-gray-400 pt-0.5">
                            <span id="prayer-hijri-date" class="text-amber-300 font-semibold font-mono">--</span>
                            <span id="prayer-gregorian-date" class="font-mono">--</span>
                        </div>
                    </div>
                </div>

                <!-- Canlı Geri Sayım ve Aktif Vakit Büyük Göstergesi -->
                <div class="bg-gray-900/80 border border-teal-800/40 rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-teal-900/80 border border-teal-700/60 text-teal-300 flex items-center justify-center text-2xl shadow-inner">
                            <i class="fa-solid fa-clock-rotate-left" id="prayer-countdown-icon"></i>
                        </div>
                        <div>
                            <span class="text-xs text-gray-400 font-semibold block uppercase tracking-wider" id="prayer-next-title">Sıradaki Vakit</span>
                            <h3 class="text-base sm:text-xl font-bold text-white" id="prayer-next-name">Hesaplanıyor...</h3>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <span class="text-[11px] text-gray-400 uppercase font-semibold block">Kalan Süre</span>
                            <span class="text-2xl sm:text-3xl font-black text-amber-400 font-mono tracking-wider" id="prayer-countdown-text">--:--:--</span>
                        </div>
                        <button onclick="requestPrayerNotificationPermission()" id="prayer-notif-btn" class="px-3.5 py-2.5 rounded-xl bg-teal-950 border border-teal-700/60 hover:bg-teal-900 text-teal-300 text-xs font-bold transition flex items-center gap-2 shadow-sm" title="Vakit girdiğinde bildirim al">
                            <i class="fa-solid fa-bell text-amber-400"></i> <span>Bildirimleri Aç</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 6 Vakit Kartları Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4" id="prayer-cards-grid">
                <!-- JS Dinamik Basacak: İmsak, Güneş, Öğle, İkindi, Akşam, Yatsı -->
            </div>

            <!-- Vakit Girdiğinde Gösterilen Hadis-i Şerif Vurgu Paneli -->
            <div id="prayer-current-hadith-card" class="bg-gradient-to-r from-emerald-950/60 via-gray-900/90 to-teal-950/60 border border-emerald-800/60 p-5 sm:p-6 rounded-2xl space-y-3 shadow-xl">
                <div class="flex items-center justify-between border-b border-emerald-800/40 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-amber-950 text-amber-400 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-quote-left"></i>
                        </span>
                        <h3 class="font-bold text-white text-sm sm:text-base" id="prayer-hadith-title">Namazın Faziletine Dair Hadis-i Şerif</h3>
                    </div>
                    <span class="text-xs text-amber-400 font-semibold flex items-center gap-1 font-mono" id="prayer-hadith-source">
                        <i class="fa-solid fa-book-bookmark text-[10px]"></i> Sahîh-i Buhârî & Müslim
                    </span>
                </div>

                <div class="arabic-text text-gray-100 font-quran text-lg sm:text-xl py-1 text-right" dir="rtl" id="prayer-hadith-ar">
                    إِنَّ الصَّلَاةَ كَانَتْ عَلَى الْمُؤْمِنِينَ كِتَابًا مَوْقُوتًا
                </div>

                <p class="text-xs sm:text-sm text-emerald-100/90 italic leading-relaxed" id="prayer-hadith-tr">
                    "Şüphesiz namaz, müminler üzerine vakitleri belirlenmiş bir farzdır." (Nisâ Suresi, 103)
                </p>
            </div>

            <!-- Ekstra Bilgiler & Namaz Hadisleri Listesi -->
            <div class="bg-gray-900/80 border border-gray-800 p-5 sm:p-6 rounded-2xl space-y-4">
                <h3 class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-scroll text-amber-400"></i> Beş Vakit Namazın Fazileti ve Hikmetleri
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5" id="prayer-all-hadiths-container">
                    <!-- JS Tarafından doldurulacak -->
                </div>
            </div>
        </section>

        <!-- 10. GÖRÜNÜM: İSLAM TARİHİ FİHRİSTİ & KRONOLOJİSİ -->
        <section id="view-history" class="hidden space-y-6">
            <!-- Başlık ve Filtreleme Kartı -->
            <div class="bg-gray-900/80 border border-gray-800 p-5 sm:p-6 rounded-2xl space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1">
                        <h2 class="text-xl sm:text-2xl font-bold text-white flex items-center gap-2">
                            <i class="fa-solid fa-landmark-dome text-amber-400"></i> İslam Tarihi Fihristi & Kronolojisi
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-400">
                            Peygamberler Tarihi, Kur'an Kıssaları, Nüzul Dönemi Olayları, Gazveler, Dört Halife ve Mushaf Tarihi. İlgili Kur'an ayetleriyle bağlantılıdır.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="history-total-badge" class="px-3 py-1.5 rounded-full bg-amber-950 text-amber-300 border border-amber-800/80 text-xs font-bold flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-clock-rotate-left text-amber-400"></i> <span id="history-count-text">34 Tarihi Hadise</span>
                        </span>
                    </div>
                </div>

                <!-- Arama Kutusu -->
                <div class="pt-1">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input 
                            type="text" 
                            id="history-search-input" 
                            oninput="onHistorySearchInput()" 
                            placeholder="İslam tarihinde arayın (Örn: Bedir, Uhud, Hicret, Miraç, Hz. Yusuf, Hudeybiye, Mushaf, Veda Haccı)..." 
                            class="w-full pl-10 pr-10 py-2.5 bg-gray-950/80 border border-gray-700/80 rounded-xl text-xs sm:text-sm text-white placeholder-gray-500 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition"
                        >
                        <button onclick="clearHistorySearch()" id="history-clear-btn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white p-1">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <!-- Dönem Filtre Butonları -->
                <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar" id="history-period-pills">
                    <button onclick="filterHistoryByPeriod('all')" class="history-period-btn active px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white transition whitespace-nowrap" data-period="all">
                        Tüm Hadiseler
                    </button>
                    <button onclick="filterHistoryByPeriod('peygamberler')" class="history-period-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-period="peygamberler">
                        Peygamberler Tarihi & Kıssalar
                    </button>
                    <button onclick="filterHistoryByPeriod('mekke')" class="history-period-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-period="mekke">
                        Mekke Dönemi (610-622)
                    </button>
                    <button onclick="filterHistoryByPeriod('medine')" class="history-period-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-period="medine">
                        Medine Dönemi & Gazveler (622-632)
                    </button>
                    <button onclick="filterHistoryByPeriod('halifeler')" class="history-period-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-period="halifeler">
                        Dört Halife Dönemi (632-661)
                    </button>
                    <button onclick="filterHistoryByPeriod('mushaf')" class="history-period-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap" data-period="mushaf">
                        Kur'an & Mushaf Tarihi
                    </button>
                </div>
            </div>

            <!-- Tarih Kartları Listesi -->
            <div id="history-list-container" class="space-y-4"></div>
        </section>

                <!-- 11. GÖRÜNÜM: KUR'AN ÖĞRENİYORUM (İNTERAKTİF ELİF-BÂ VE TECVİD AKADEMİSİ) -->
        <section id="view-learn" class="hidden space-y-6">
            <!-- Üst Tanıtım Kartı -->
            <div class="bg-gradient-to-r from-emerald-950/90 via-teal-950/90 to-gray-900/90 border border-emerald-800/60 p-5 sm:p-7 rounded-2xl space-y-4 shadow-2xl relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-60 h-60 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1.5 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-900/60 border border-emerald-700/60 text-emerald-300 text-xs font-bold">
                            <i class="fa-solid fa-sparkles text-amber-400"></i> Sıfırdan A'dan Z'ye İnteraktif Eğitim
                        </div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white tracking-tight flex items-center gap-2.5">
                            <i class="fa-solid fa-book-open-reader text-emerald-400"></i> Kur'an Öğreniyorum
                        </h2>
                        <p class="text-xs sm:text-sm text-emerald-100/80 leading-relaxed">
                            Çocuklardan yetişkinlere herkes için adım adım, sesli telaffuzlu, görsel hafıza teknikli ve uygulamalı Elif-Bâ & Tecvid Rehberi.
                        </p>
                    </div>
                    <!-- Hızlı İstatistik & Puan Rozeti -->
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-gray-900/80 border border-emerald-800/40 rounded-xl text-center min-w-[100px]">
                            <span class="block text-xl font-bold text-amber-400 font-mono" id="learn-score-badge">0 / 10</span>
                            <span class="text-[10px] text-gray-400 uppercase font-semibold">Test Puanı</span>
                        </div>
                    </div>
                </div>

                <!-- 8 Aşamalı Ders Adımları (Stepper Pills - Responsive Wrap) -->
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 pt-2 pb-1 w-full" id="learn-step-pills">
                    <button onclick="setLearnTab('alphabet')" class="learn-tab-btn active px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 text-white transition whitespace-nowrap flex items-center gap-1.5 shadow-sm" data-tab="alphabet">
                        <span class="w-4 h-4 rounded-full bg-white/20 text-white text-[10px] flex items-center justify-center">1</span>
                        <span>Harfler (Elif-Bâ)</span>
                    </button>
                    <button onclick="setLearnTab('positions')" class="learn-tab-btn px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap flex items-center gap-1.5" data-tab="positions">
                        <span class="w-4 h-4 rounded-full bg-white/10 text-gray-400 text-[10px] flex items-center justify-center">2</span>
                        <span>Başta-Ortada-Sonda</span>
                    </button>
                    <button onclick="setLearnTab('vowels')" class="learn-tab-btn px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap flex items-center gap-1.5" data-tab="vowels">
                        <span class="w-4 h-4 rounded-full bg-white/10 text-gray-400 text-[10px] flex items-center justify-center">3</span>
                        <span>Harekeler (E-İ-Ü)</span>
                    </button>
                    <button onclick="setLearnTab('sukun_shaddah')" class="learn-tab-btn px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap flex items-center gap-1.5" data-tab="sukun_shaddah">
                        <span class="w-4 h-4 rounded-full bg-white/10 text-gray-400 text-[10px] flex items-center justify-center">4</span>
                        <span>Cezm & Şedde</span>
                    </button>
                    <button onclick="setLearnTab('tanween')" class="learn-tab-btn px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap flex items-center gap-1.5" data-tab="tanween">
                        <span class="w-4 h-4 rounded-full bg-white/10 text-gray-400 text-[10px] flex items-center justify-center">5</span>
                        <span>Tenvinler (En-İn-Ün)</span>
                    </button>
                    <button onclick="setLearnTab('madd')" class="learn-tab-btn px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap flex items-center gap-1.5" data-tab="madd">
                        <span class="w-4 h-4 rounded-full bg-white/10 text-gray-400 text-[10px] flex items-center justify-center">6</span>
                        <span>Uzatmalar (Med)</span>
                    </button>
                    <button onclick="setLearnTab('tajweed')" class="learn-tab-btn px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap flex items-center gap-1.5" data-tab="tajweed">
                        <span class="w-4 h-4 rounded-full bg-white/10 text-gray-400 text-[10px] flex items-center justify-center">7</span>
                        <span>Kolay Tecvid</span>
                    </button>
                    <button onclick="setLearnTab('quiz')" class="learn-tab-btn px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold bg-gray-800 text-gray-300 hover:text-white hover:bg-gray-700 transition whitespace-nowrap flex items-center gap-1.5" data-tab="quiz">
                        <span class="w-4 h-4 rounded-full bg-amber-400 text-gray-900 text-[10px] font-bold flex items-center justify-center">8</span>
                        <span>Mini Test & İlk Sureler</span>
                    </button>
                </div>
            </div>

            <!-- DERS İÇERİK PANELLERİ -->
            <div id="learn-tab-content" class="space-y-6">
                <!-- JavaScript Tarafından Dinamik Oluşturulacak -->
            </div>
        </section>

        <!-- 10. GÖRÜNÜM: SURE OKUYUCU (FULL SURAH READER) -->
        <section id="view-reader" class="hidden space-y-6">
            <!-- Sure Başlığı ve Kontrolleri -->
            <div id="reader-surah-header" class="bg-gray-900/90 border border-gray-800 p-6 rounded-2xl shadow-xl text-center relative overflow-hidden space-y-4">
                <div class="flex items-center justify-between">
                    <button onclick="switchView('surahs')" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-xs flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-arrow-left"></i> Sure Listesi
                    </button>
                    <div class="flex items-center gap-2">
                        <button id="reader-prev-surah" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-xs transition">
                            <i class="fa-solid fa-chevron-left"></i> Önceki Sure
                        </button>
                        <button id="reader-next-surah" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-xs transition">
                            Sonraki Sure <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <span id="reader-surah-arabic" class="text-3xl sm:text-4xl font-quran text-emerald-400 block" dir="rtl"></span>
                    <h2 id="reader-surah-title" class="text-2xl font-bold text-white"></h2>
                    <div class="flex flex-wrap items-center justify-center gap-3 text-xs text-gray-400">
                        <span id="reader-surah-info"></span>
                        <span>&bull;</span>
                        <span id="reader-surah-revelation" class="px-2 py-0.5 rounded-full"></span>
                    </div>
                </div>

                <!-- Besmele (Tevbe suresi hariç) -->
                <div id="reader-bismillah" class="pt-4 border-t border-gray-800/80">
                    <div class="text-2xl sm:text-3xl font-quran text-emerald-300/90" dir="rtl">
                        بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Rahman ve Rahîm Allah'ın adıyla</p>
                </div>
            </div>

            <!-- Ayetler Listesi -->
            <div id="reader-ayahs-list" class="space-y-4"></div>
        </section>

    </main>

    <!-- Sabit Alt Ses Oynatıcı (Audio Player Bar & Hatim Modu) -->
    <div id="global-audio-player" class="fixed bottom-0 left-0 right-0 z-50 bg-gray-900/95 backdrop-blur-lg border-t border-gray-800 p-3 sm:p-4 shadow-2xl transition-transform duration-300 translate-y-full">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <!-- Sol: Play / Pause ve Başlık -->
            <div class="flex items-center gap-3">
                <button onclick="toggleGlobalAudio()" id="global-play-btn" class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white flex items-center justify-center shadow-lg transition">
                    <i class="fa-solid fa-play text-base sm:text-lg"></i>
                </button>
                <div>
                    <h4 id="audio-title" class="text-xs sm:text-sm font-bold text-white flex items-center gap-2">
                        <span>Ayet Dinleniyor</span>
                        <div class="audio-wave"><span></span><span></span><span></span></div>
                    </h4>
                    <div class="flex items-center gap-2 text-[11px] sm:text-xs text-gray-400">
                        <span id="audio-subtitle">Okuyan: Mishary Rashid Alafasy</span>
                    </div>
                </div>
            </div>

            <!-- Orta / Sağ: Kârî Seçimi, Otomatik Çalma & Hız -->
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Okuyucu (Reciter) Seçici -->
                <div class="flex items-center gap-1 bg-gray-950 border border-gray-800 rounded-lg px-2 py-1 text-xs">
                    <i class="fa-solid fa-microphone text-emerald-400 text-[10px]"></i>
                    <select id="audio-reciter-select" onchange="changeReciter(this.value)" class="bg-transparent text-gray-200 outline-none text-xs cursor-pointer">
                        <option value="ar.alafasy" class="bg-gray-900 text-white">Mishary Rashid Alafasy</option>
                        <option value="ar.abdulbasit" class="bg-gray-900 text-white">Abdulbasit Abdussamed</option>
                        <option value="ar.mahermuaiqly" class="bg-gray-900 text-white">Maher Al-Muaiqly</option>
                        <option value="ar.saadalghamidi" class="bg-gray-900 text-white">Saad Al-Ghamdi</option>
                        <option value="ar.shaatree" class="bg-gray-900 text-white">Abu Bakr Ash-Shatri</option>
                    </select>
                </div>

                <!-- Otomatik Sırayla Çalma (Autoplay Hatim Toggle) -->
                <button onclick="toggleAutoplay()" id="autoplay-toggle-btn" class="flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs border border-gray-700 bg-gray-800 text-gray-300 hover:text-white transition" title="Ayet bitince otomatik bir sonrakine geç">
                    <i class="fa-solid fa-forward-step text-emerald-400"></i>
                    <span>Otomatik Sıradaki: <b id="autoplay-status-label" class="text-emerald-400">Açık</b></span>
                </button>

                <!-- Hız Seçici -->
                <select id="audio-speed-select" onchange="changeAudioSpeed(this.value)" class="bg-gray-950 border border-gray-800 rounded-lg px-2 py-1 text-xs text-gray-300 outline-none cursor-pointer">
                    <option value="0.75">0.75x</option>
                    <option value="1.0" selected>1.0x (Normal)</option>
                    <option value="1.25">1.25x</option>
                    <option value="1.5">1.5x</option>
                </select>

                <audio id="audio-element" onended="onAudioEnded()" ontimeupdate="onAudioTimeUpdate()"></audio>
                <div class="text-xs font-mono text-gray-400" id="audio-timer">00:00</div>
                <button onclick="closeAudioPlayer()" class="p-2 text-gray-400 hover:text-white rounded-lg hover:bg-gray-800 transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Görsel Ayet & Tebrik Kartı Oluşturma Modalı (Social Media Image Modal) -->
    <div id="image-modal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="modal-content-card bg-gray-900 border border-gray-800 rounded-2xl max-w-2xl w-full p-5 sm:p-6 space-y-4 shadow-2xl relative max-h-[95vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-gray-800 pb-3">
                <h3 class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-wand-magic-sparkles text-emerald-400"></i> Görsel Tebrik & Ayet Kartı Oluşturucu
                </h3>
                <button onclick="closeImageModal()" class="text-gray-400 hover:text-white p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Kart Arka Plan Teması Seçici -->
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-gray-400">Arka Plan Stili & Teması:</label>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                    <button type="button" onclick="setCardTheme('cream')" id="theme-btn-cream" class="card-theme-selector px-2 py-1.5 rounded-lg border text-xs font-medium flex items-center justify-center gap-1.5 bg-[#f5efe3] text-[#382b1d] border-amber-600 shadow-sm ring-2 ring-emerald-500">
                        <span class="w-3 h-3 rounded-full bg-[#cca97e]"></span> Sıcak Krem
                    </button>
                    <button type="button" onclick="setCardTheme('emerald')" id="theme-btn-emerald" class="card-theme-selector px-2 py-1.5 rounded-lg border text-xs font-medium flex items-center justify-center gap-1.5 bg-[#064e3b] text-white border-emerald-500">
                        <span class="w-3 h-3 rounded-full bg-emerald-400"></span> Zümrüt & Altın
                    </button>
                    <button type="button" onclick="setCardTheme('night')" id="theme-btn-night" class="card-theme-selector px-2 py-1.5 rounded-lg border text-xs font-medium flex items-center justify-center gap-1.5 bg-[#0f172a] text-white border-gray-700">
                        <span class="w-3 h-3 rounded-full bg-indigo-400"></span> Gece & Hilal
                    </button>
                    <button type="button" onclick="setCardTheme('rose')" id="theme-btn-rose" class="card-theme-selector px-2 py-1.5 rounded-lg border text-xs font-medium flex items-center justify-center gap-1.5 bg-[#4c0519] text-white border-rose-800">
                        <span class="w-3 h-3 rounded-full bg-rose-400"></span> Gül & Bordo
                    </button>
                    <button type="button" onclick="setCardTheme('turquoise')" id="theme-btn-turquoise" class="card-theme-selector px-2 py-1.5 rounded-lg border text-xs font-medium flex items-center justify-center gap-1.5 bg-[#083344] text-white border-cyan-800">
                        <span class="w-3 h-3 rounded-full bg-cyan-400"></span> Turkuaz Hat
                    </button>
                </div>
            </div>

            <!-- Gönderen / İmza Alanı -->
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <input 
                        type="text" 
                        id="card-sender-input" 
                        oninput="onCardCustomizerChange()" 
                        placeholder="İmzanız / Gönderen (Örn: Ahmet Yılmaz & Ailesi)" 
                        class="w-full pl-3 pr-3 py-2 bg-gray-950 border border-gray-700 rounded-lg text-xs text-white placeholder-gray-500 outline-none focus:border-emerald-500"
                    >
                </div>
            </div>

            <!-- Canvas Önizleme -->
            <div class="flex justify-center bg-gray-950 p-2 rounded-xl border border-gray-800 overflow-hidden">
                <canvas id="card-canvas" width="1080" height="1080" class="max-h-[300px] sm:max-h-[360px] w-auto rounded-lg shadow-lg"></canvas>
            </div>

            <!-- Aksiyon Butonları -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <p class="text-[11px] text-gray-400">1080x1080 HD (Instagram, WhatsApp Durum & Mesaj için hazır).</p>
                <div class="flex items-center gap-2">
                    <button onclick="shareCurrentCardOnWhatsApp()" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow">
                        <i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp'ta Gönder
                    </button>
                    <button onclick="downloadGeneratedCard()" class="px-3.5 py-2 bg-gray-800 hover:bg-gray-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow border border-gray-700">
                        <i class="fa-solid fa-download"></i> Resmi İndir (PNG)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bildirim / Toast -->
    <div id="toast" class="fixed bottom-20 right-5 z-50 transform translate-y-10 opacity-0 transition-all duration-300 pointer-events-none bg-emerald-600 text-white px-4 py-2.5 rounded-xl shadow-xl flex items-center gap-2 text-sm font-medium">
        <i class="fa-solid fa-circle-check"></i>
        <span id="toast-message">Kopyalandı!</span>
    </div>

    <!-- JavaScript Uygulama Mantığı -->
    <script>window.KURAN_INIT = <?= json_encode(['q' => $initialQuery, 'surah' => $initialSurah, 'view' => $initialView], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
    <script src="assets/app.js"></script>
    <!-- Uygulama olarak yükle (PWA) -->
    <button id="pwa-yukle-btn" onclick="pwaYukle()" class="hidden fixed bottom-24 right-4 z-40 px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold shadow-lg"><i class="fa-solid fa-download mr-1"></i> Uygulamayı Yükle</button>
    <script src="assets/pwa.js"></script>
</body>
</html>
