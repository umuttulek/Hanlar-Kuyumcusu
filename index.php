<?php
header('Cache-Control: no-store, no-cache, must-revalidate');

$oran = [14 => 0.585, 18 => 0.750, 22 => 0.916];
$fiyatDosyasi = __DIR__ . '/fiyat.txt';
$gonderildi = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$islem = $_POST['islem'] ?? 'hesapla';

function tl($n) { return number_format($n, 2, ',', '.') . ' TL'; }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function sayiNormalle($aday) {
    $temiz = str_replace(["\xC2\xA0", ' ', "\t"], '', (string)$aday);
    if (strpos($temiz, ',') !== false && strpos($temiz, '.') !== false) {
        if (strrpos($temiz, ',') > strrpos($temiz, '.')) {
            $temiz = str_replace('.', '', $temiz);
            $temiz = str_replace(',', '.', $temiz);
        } else {
            $temiz = str_replace(',', '', $temiz);
        }
    } elseif (strpos($temiz, ',') !== false) {
        $temiz = str_replace(',', '.', $temiz);
    }
    if (is_numeric($temiz) && (float)$temiz > 0) {
        return $temiz;
    }
    return null;
}

function fiyatCozumle($metin) {
    $metin = (string)$metin;
    if (strncmp($metin, "\xFF\xFE", 2) === 0) {
        $metin = substr($metin, 2);
        $metin = function_exists('mb_convert_encoding')
            ? mb_convert_encoding($metin, 'UTF-8', 'UTF-16LE')
            : str_replace("\0", '', $metin);
    } elseif (strncmp($metin, "\xFE\xFF", 2) === 0) {
        $metin = substr($metin, 2);
        $metin = function_exists('mb_convert_encoding')
            ? mb_convert_encoding($metin, 'UTF-8', 'UTF-16BE')
            : str_replace("\0", '', $metin);
    } elseif (strncmp($metin, "\xEF\xBB\xBF", 3) === 0) {
        $metin = substr($metin, 3);
    }

    $metin = str_replace("\0", '', $metin);
    $metin = trim($metin);
    if ($metin === '') {
        return null;
    }

    $satirlar = preg_split('/\r\n|\r|\n/', $metin);
    foreach ($satirlar as $satir) {
        $satir = trim($satir);
        if ($satir === '') {
            continue;
        }
        $sade = preg_replace('/\b(?:14|18|22|24)\s*ayar\b/i', '', $satir);
        if ($sade === null) {
            $sade = $satir;
        }

        $aday = $sade;
        if (preg_match('/[:=]\s*([^\r\n]+)$/', $sade, $m)) {
            $aday = trim($m[1]);
        }

        $yalin = preg_replace('/(\xE2\x82\xBA|tl|lira|\/?\s*gr(?:am)?)/i', '', $aday);
        if ($yalin !== null) {
            $sonuc = sayiNormalle($yalin);
            if ($sonuc !== null) {
                return $sonuc;
            }
        }

        if (preg_match_all('/\d+(?:[.,]\d+)*/', $aday, $eslesmeler)) {
            foreach ($eslesmeler[0] as $parca) {
                $sonuc = sayiNormalle($parca);
                if ($sonuc !== null) {
                    return $sonuc;
                }
            }
        }
    }

    return null;
}

function fiyatKaydet($dosya, $deger) {
    setcookie('altinFiyati', $deger, time() + 60 * 60 * 24 * 365);
    $yazildi = @file_put_contents($dosya, $deger . PHP_EOL, LOCK_EX) !== false;
    clearstatcache(true, $dosya);
    return $yazildi;
}

function yonlendir($durum) {
    $hedef = strtok($_SERVER['REQUEST_URI'] ?? 'index.php', '?');
    header('Location: ' . $hedef . '?durum=' . urlencode($durum), true, 303);
    exit;
}

// Güncel fiyat önce yerel fiyat.txt dosyasından, yoksa çerezden okunur
$kayitliFiyat = '';
$dosyaFiyati = null;
$guncelDosyaZamani = '';
if (is_file($fiyatDosyasi)) {
    $guncelDosyaZamani = (string)@filemtime($fiyatDosyasi);
    $icerik = @file_get_contents($fiyatDosyasi);
    if ($icerik !== false) {
        $dosyaFiyati = fiyatCozumle($icerik);
        if ($dosyaFiyati !== null) {
            $kayitliFiyat = $dosyaFiyati;
        }
    }
}
if ($kayitliFiyat === '' && isset($_COOKIE['altinFiyati'])) {
    $cerezden = fiyatCozumle($_COOKIE['altinFiyati']);
    if ($cerezden !== null) {
        $kayitliFiyat = $cerezden;
    }
}

$fiyat   = $kayitliFiyat;
$gram    = $_POST['gram'] ?? '';
$iscilik = $_POST['iscilik'] ?? '';
$ayar    = (int)($_POST['ayar'] ?? 22);
if (!isset($oran[$ayar])) {
    $ayar = 22;
}

$hata = '';
$dosyaHata = '';
$dosyaBilgi = '';
$hesaplandi = false;
$altinBedeli = 0;
$iscilikBedeli = 0;

if (!$gonderildi && isset($_GET['durum'])) {
    $durumMesajlari = [
        'dosya'      => 'Fiyat yüklenen dosyadan okundu ve fiyat.txt dosyasına kaydedildi.',
        'yerel'      => 'Fiyat yerel fiyat.txt dosyasından okundu.',
        'kaydedildi' => 'Altın fiyatı güncellendi ve fiyat.txt dosyasına kaydedildi.',
    ];
    $dosyaBilgi = $durumMesajlari[$_GET['durum']] ?? '';
}

if ($gonderildi) {
    $formFiyat = trim((string)($_POST['fiyat'] ?? ''));
    $oncekiFiyat = trim((string)($_POST['oncekiFiyat'] ?? ''));
    $oncekiDosyaZamani = (string)($_POST['dosyaZamani'] ?? '');
    $dosyaSecildi = isset($_FILES['fiyatDosyasi']) && $_FILES['fiyatDosyasi']['error'] !== UPLOAD_ERR_NO_FILE;
    $dosyadanOkundu = false;

    if ($dosyaSecildi) {
        if ($_FILES['fiyatDosyasi']['error'] !== UPLOAD_ERR_OK) {
            $dosyaHata = 'Dosya yüklenirken bir hata oluştu.';
        } elseif ($_FILES['fiyatDosyasi']['size'] > 65536) {
            $dosyaHata = 'Dosya boyutu çok büyük (en fazla 64 KB).';
        } else {
            $hamIcerik = (string)file_get_contents($_FILES['fiyatDosyasi']['tmp_name']);
            if (trim(str_replace(["\xEF\xBB\xBF", "\xFF\xFE", "\xFE\xFF", "\0"], '', $hamIcerik)) === '') {
                $dosyaHata = 'Seçilen dosya boş görünüyor. Dosyaya fiyat yazıp kaydettikten sonra tekrar seçin.';
            } else {
                $okunan = fiyatCozumle($hamIcerik);
                if ($okunan !== null) {
                    $fiyat = $okunan;
                    $dosyadanOkundu = true;
                    if (fiyatKaydet($fiyatDosyasi, $fiyat)) {
                        $guncelDosyaZamani = (string)@filemtime($fiyatDosyasi);
                        if ($islem === 'dosya') {
                            yonlendir('dosya');
                        }
                        $dosyaBilgi = 'Fiyat yüklenen dosyadan okundu ve fiyat.txt dosyasına kaydedildi.';
                    } else {
                        $dosyaHata = 'Fiyat dosyadan okundu ancak fiyat.txt dosyasına yazılamadı.';
                    }
                } else {
                    $dosyaHata = 'Dosyada geçerli bir altın fiyatı bulunamadı (örn. 3250.50).';
                }
            }
        }
    } elseif ($islem === 'dosya') {
        if ($dosyaFiyati !== null) {
            setcookie('altinFiyati', $dosyaFiyati, time() + 60 * 60 * 24 * 365);
            yonlendir('yerel');
        } else {
            $dosyaHata = 'Yerel fiyat.txt içinde geçerli bir fiyat yok; lütfen bir .txt dosyası seçin.';
        }
    }

    if ($islem === 'fiyat_kaydet') {
        if ($dosyadanOkundu) {
            if ($dosyaHata === '') {
                yonlendir('dosya');
            }
        } else {
            $duzgunFiyat = fiyatCozumle($formFiyat);
            if ($duzgunFiyat !== null) {
                $fiyat = $duzgunFiyat;
                if (fiyatKaydet($fiyatDosyasi, $fiyat)) {
                    yonlendir('kaydedildi');
                } else {
                    $dosyaHata = 'Fiyat güncellendi ancak fiyat.txt dosyasına yazılamadı.';
                }
            } else {
                $fiyat = $formFiyat;
                $dosyaHata = 'Lütfen geçerli bir altın fiyatı girin.';
            }
        }
    } elseif ($islem === 'hesapla') {
        if (!$dosyadanOkundu) {
            $formFiyatDegisti = $formFiyat !== $oncekiFiyat;
            $dosyaHaricenDegisti = $guncelDosyaZamani !== '' && $oncekiDosyaZamani !== '' && $guncelDosyaZamani !== $oncekiDosyaZamani;

            if ($dosyaHaricenDegisti && $dosyaFiyati !== null) {
                $fiyat = $dosyaFiyati;
                setcookie('altinFiyati', $fiyat, time() + 60 * 60 * 24 * 365);
            } elseif ($formFiyatDegisti) {
                $duzgunFiyat = fiyatCozumle($formFiyat);
                if ($duzgunFiyat !== null) {
                    $fiyat = $duzgunFiyat;
                    fiyatKaydet($fiyatDosyasi, $fiyat);
                    $guncelDosyaZamani = (string)@filemtime($fiyatDosyasi);
                } else {
                    $fiyat = $formFiyat;
                }
            } elseif ($kayitliFiyat !== '') {
                $fiyat = $kayitliFiyat;
            } else {
                $fiyat = $formFiyat;
            }
        }

        $f = (float)$fiyat;
        $g = (float)$gram;
        $i = (float)$iscilik;

        if ($dosyaHata === '') {
            if ($f > 0 && $g > 0 && $i >= 0) {
                $altinBedeli = $f * $oran[$ayar] * $g;
                $iscilikBedeli = $i * $g;
                $hesaplandi = true;
            } else {
                $hata = 'Lütfen altın fiyatını, gramı ve işçiliği doğru girin.';
            }
        }
    }
}

$f = (float)$fiyat;
$g = (float)$gram;
$i = (float)$iscilik;
$toplam = $altinBedeli + $iscilikBedeli;
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hanlar Kuyumcusu</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
<style>
:root {
  --bg: #0a2b23;
  --koyu: #071f19;
  --kart: #0f2f26;
  --cizgi: #2f4c38;
  --altin: #d9b77e;
  --yazi: #eee6d6;
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family: 'DM Sans', sans-serif;
  background: var(--bg);
  color: var(--yazi);
  display: flex;
  min-height: 100vh;
  font-size: 14px;
}

h1,
h2,
.serif {
  font-family: 'Playfair Display', serif;
}

aside {
  width: 200px;
  background: var(--koyu);
  border-right: 1px solid var(--cizgi);
  padding: 30px 14px;
  flex-shrink: 0;
}

.logo {
  text-align: center;
  color: var(--altin);
  border-bottom: 1px solid var(--cizgi);
  padding-bottom: 22px;
  margin-bottom: 22px;
}

.logo h2 {
  font-size: 20px;
  letter-spacing: 1px;
  margin: 8px 0;
}

.logo small {
  letter-spacing: 3px;
  font-size: 9px;
}

nav a {
  display: block;
  padding: 13px 12px;
  border-radius: 8px;
  color: var(--yazi);
  text-decoration: none;
  margin-bottom: 6px;
}

nav a.aktif {
  background: linear-gradient(100deg, #dfbd84, #b89158);
  color: #14261d;
}

main {
  flex: 1;
  max-width: 1100px;
  margin: auto;
  padding: 26px;
}

header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.durum {
  border: 1px solid var(--cizgi);
  border-radius: 20px;
  padding: 6px 12px;
  color: var(--altin);
  font-size: 12px;
}

.kart {
  background: var(--kart);
  border: 1px solid var(--cizgi);
  border-radius: 12px;
  padding: 20px;
  margin-bottom: 20px;
}

.fiyat .serif {
  font-size: 30px;
  color: var(--altin);
  margin: 6px 0;
}

.fiyat-kontroller {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-top: 12px;
  align-items: end;
}

.satir-giris {
  display: flex;
  gap: 8px;
  align-items: stretch;
  margin-top: 6px;
}

.satir-giris input {
  margin-top: 0;
  flex: 1;
  min-width: 0;
}

.satir-giris button {
  white-space: nowrap;
  padding: 10px 14px;
  color: var(--altin);
}

.satir-giris button:hover {
  background: #ffffff0d;
}

input[type=file] {
  padding: 8px 10px;
}

input[type=file]::file-selector-button {
  background: var(--kart);
  color: var(--altin);
  border: 1px solid var(--cizgi);
  border-radius: 6px;
  padding: 5px 10px;
  margin-right: 10px;
  cursor: pointer;
  font: inherit;
}

.bilgi {
  color: #9fd8b5;
  margin-top: 10px;
  font-size: 13px;
}

.hata-metin {
  color: #f0b4a8;
  margin-top: 10px;
  font-size: 13px;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip-path: inset(50%);
  border: 0;
  padding: 0;
}

.izgara {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 18px;
  align-items: stretch;
}

h3 {
  font-size: 14px;
  margin-bottom: 18px;
}

.ayarlar,
.alanlar {
  display: grid;
  gap: 12px;
  margin-bottom: 14px;
}

.ayarlar {
  grid-template-columns: repeat(3, 1fr);
}

.alanlar {
  grid-template-columns: 1fr 1fr;
}

button {
  font: inherit;
  cursor: pointer;
  border-radius: 8px;
  border: 1px solid var(--cizgi);
  background: transparent;
  color: var(--yazi);
  padding: 12px;
}

.ayarlar label {
  position: relative;
  cursor: pointer;
}

.ayarlar input {
  position: absolute;
  opacity: 0;
  width: 1px;
  margin: 0;
  padding: 0;
}

.ayarlar span {
  display: block;
  text-align: center;
  border: 1px solid var(--cizgi);
  border-radius: 8px;
  padding: 12px;
  color: var(--altin);
}

.ayarlar b {
  display: block;
  font: 600 20px 'Playfair Display', serif;
}

.ayarlar input:checked + span,
.ana {
  background: linear-gradient(100deg, #dfbd84, #b89158);
  color: #14261d;
  font-weight: 600;
}

.ayarlar input:focus-visible + span {
  outline: 2px solid var(--yazi);
}

.ana,
.yazdir {
  width: 100%;
}

input {
  width: 100%;
  margin-top: 6px;
  padding: 11px;
  background: var(--koyu);
  border: 1px solid var(--cizgi);
  border-radius: 8px;
  color: var(--yazi);
  font: inherit;
}

#hata {
  color: #f0b4a8;
  margin-bottom: 10px;
}

.satir {
  display: flex;
  justify-content: space-between;
  padding: 11px 0;
  border-bottom: 1px solid #8884;
}

.toplam {
  font-size: 18px;
  font-weight: 700;
  color: var(--altin);
}

.fis {
  background: #f1e6d2;
  color: #2d3a30;
  border-radius: 12px;
  padding: 18px;
}

.fis h2 {
  font-size: 17px;
  color: #7a6442;
  margin-bottom: 12px;
}

.fis .toplam {
  color: #14261d;
  border: 0;
}

.fis p {
  text-align: center;
  font-size: 11px;
  margin-top: 30px;
}

footer {
  text-align: center;
  font-size: 10px;
  color: #8a9a8c;
}

@media (max-width: 800px) {
  body {
    display: block;
  }

  aside {
    width: auto;
  }

  .izgara,
  .alanlar,
  .fiyat-kontroller {
    grid-template-columns: 1fr;
  }
}

@media print {
  aside,
  header,
  .sol,
  .fiyat,
  footer {
    display: none;
  }

  body,
  .kart {
    background: #fff;
    border: 0;
  }

  .izgara {
    display: block;
  }
}
</style>
</head>
<body>
<aside>
  <div class="logo"><div style="font-size:30px">◇</div><h2>HANLAR<br>KUYUMCUSU</h2><small>GOLD &amp; JEWELRY</small></div>
  <nav>
    <a class="aktif" href="#ust">⌂ Ana Sayfa</a>
    <a href="#hesap">▦ Hesaplama</a>
    <a href="#dokum">▤ Hesap Dökümü</a>
    <a href="#ayar">⚙ Ayarlar</a>
  </nav>
</aside>
<main id="ust">
  <header><div><h1 style="font-size:20px">Satış Yönetimi</h1><small>Hanlar Kuyumcusu / Ana Panel</small></div><span class="durum">● Sistem hazır</span></header>

  <form method="post" enctype="multipart/form-data">
  <button type="submit" name="islem" value="hesapla" class="sr-only" tabindex="-1">Hesapla</button>
  <input type="hidden" name="oncekiFiyat" value="<?= e($fiyat) ?>">
  <input type="hidden" name="dosyaZamani" value="<?= e($guncelDosyaZamani) ?>">
  <section class="kart fiyat" id="ayar">
    <small>Güncel 24 Ayar Gram Altın Fiyatı</small>
    <div class="serif"><?= $f > 0 ? tl($f) : 'Fiyat girilmedi' ?></div>
    <div class="fiyat-kontroller">
      <div>
        <label for="fiyatGiris">Fiyatı buradan güncelleyin (TL / gram)</label>
        <div class="satir-giris">
          <input id="fiyatGiris" type="number" name="fiyat" min="0" step="0.01" value="<?= e($fiyat) ?>">
          <button type="submit" name="islem" value="fiyat_kaydet" formnovalidate>Kaydet</button>
        </div>
      </div>
      <div>
        <label for="fiyatDosyasi">Veya dosyadan okuyun (.txt)</label>
        <div class="satir-giris">
          <input id="fiyatDosyasi" type="file" name="fiyatDosyasi" accept=".txt,text/plain" onchange="if(this.files.length){document.getElementById('dosyaOkuBtn').click();}">
          <button id="dosyaOkuBtn" type="submit" name="islem" value="dosya" formnovalidate>Dosyadan Oku</button>
        </div>
      </div>
    </div>
    <?php if ($dosyaBilgi !== ''): ?><div class="bilgi" role="status"><?= e($dosyaBilgi) ?></div><?php endif; ?>
    <?php if ($dosyaHata !== ''): ?><div class="hata-metin" role="alert"><?= e($dosyaHata) ?></div><?php endif; ?>
  </section>

  <div class="izgara">
    <div class="sol">
      <section class="kart" id="hesap">
        <h3>✦ Yeni Satış Hesabı</h3>
        <div class="ayarlar">
          <?php foreach ($oran as $a => $o): ?>
            <label><input type="radio" name="ayar" value="<?= $a ?>" <?= $a === $ayar ? 'checked' : '' ?>><span><b><?= $a ?></b>Ayar</span></label>
          <?php endforeach; ?>
        </div>
        <div class="alanlar">
          <label>Gram Miktarı (gr)<input type="number" name="gram" min="0" step="0.01" placeholder="Örn: 15" value="<?= e($gram) ?>"></label>
          <label>İşçilik (Gram Başına / TL)<input type="number" name="iscilik" min="0" step="0.01" placeholder="Örn: 150" value="<?= e($iscilik) ?>"></label>
        </div>
        <div id="hata" role="alert"><?= e($hata) ?></div>
        <button type="submit" name="islem" value="hesapla" class="ana">Hesaplamayı Yap</button>
      </section>
      <section class="kart">
        <h3>■ Hesap Sonucu</h3>
        <div class="satir">Altın Bedeli<span><?= tl($altinBedeli) ?></span></div>
        <div class="satir">İşçilik Bedeli<span><?= tl($iscilikBedeli) ?></span></div>
        <div class="satir toplam">Toplam Tutar<span><?= tl($toplam) ?></span></div>
        <button type="button" class="yazdir" onclick="window.print()" style="margin-top:12px">▤ Hesap Dökümünü Yazdır</button>
      </section>
    </div>
    <section class="kart" id="dokum">
      <h3>▤ Satış Özeti</h3>
      <div class="fis">
        <h2>Satış Hesap Dökümü</h2>
        <div class="satir">Ürün / Ayar<b><?= $ayar ?> Ayar</b></div>
        <div class="satir">Gram<span><?= $hesaplandi ? $g . ' gr' : '—' ?></span></div>
        <div class="satir">Altın Fiyatı<span><?= $hesaplandi ? tl($f * $oran[$ayar]) . ' / gr' : '—' ?></span></div>
        <div class="satir">Altın Bedeli<span><?= $hesaplandi ? tl($altinBedeli) : '—' ?></span></div>
        <div class="satir">İşçilik<span><?= $hesaplandi ? tl($iscilikBedeli) : '—' ?></span></div>
        <div class="satir toplam">Toplam Tutar<span><?= $hesaplandi ? tl($toplam) : '—' ?></span></div>
        <p>Değerli alışverişiniz için teşekkür ederiz.</p>
      </div>
    </section>
  </div>
  </form>
  <footer>HANLAR KUYUMCUSU · SATIŞ VE HESAPLAMA SİSTEMİ</footer>
</main>
</body>
</html>
