# Hanlar Kuyumcusu — Satış ve Hesaplama Sistemi

Kuyumculuk satışlarında güncel 24 ayar gram altın fiyatına göre **14, 18 ve 22 ayar** altın bedeli, işçilik tutarı ve toplam satış fiyatını hesaplayan; yazdırılabilir satış hesap dökümü (fiş) sunan tek dosyalık PHP web uygulaması.

## Sitenin Canlı Adresi
http://umuttulek.com.tr/

## Ekran Görüntüleri

### Ana Panel ve Fiyat Yönetimi
![Ana Panel](docs/ana-panel.png)

### Satış Hesabı ve Satış Hesap Dökümü (Fiş)
![Satış Hesabı ve Hesap Dökümü](docs/hesap-sonucu.png)

### Mobil (Duyarlı) Görünüm
<img src="docs/mobil-gorunum.png" alt="Mobil Görünüm" width="320">

## Özellikler

- **Güncel 24 Ayar Altın Fiyatı ve Dosya Desteği:**
  - Fiyat arayüzden elle güncellenebilir veya bilgisayarınızdan herhangi bir `.txt` dosyası seçilerek anında okunabilir.
  - Düz sayı (`3250.50`, `3250,50`, `3.250,50`), para birimi/etiket içeren satırlar (`24 ayar ₺ 4.650,50`, `Altın Fiyatı 4750 TL / gram`) ve farklı metin kodlamaları (UTF-8, UTF-16, ANSI) desteklenir.
  - Güncellenen ya da dosyadan okunan son geçerli fiyat otomatik olarak yerel `fiyat.txt` dosyasına ve `altinFiyati` çerezine kaydedilir; sonraki açılışlarda doğrudan `fiyat.txt` dosyasından okunur (`fiyat.txt` çalışma zamanı verisi olduğu için `.gitignore` ile Git takibinden hariç tutulmuştur).
- **Ayar Seçimi ve Milyem Oranları:**
  - **14 Ayar:** `0.585`
  - **18 Ayar:** `0.750`
  - **22 Ayar:** `0.916` *(varsayılan)*
- **Anlık Maliyet Hesabı:**
  - `Altın Bedeli = 24 Ayar Gram Fiyatı × Ayar Oranı × Gram`
  - `İşçilik Bedeli = Gram Başına İşçilik × Gram`
  - `Toplam Tutar = Altın Bedeli + İşçilik Bedeli`
- **Satış Hesap Dökümü ve Yazdırma:** Hesaplama sonrası özet fiş oluşturur; özel `@media print` kuralları sayesinde yalnızca hesap dökümü temiz şekilde yazdırılabilir.
- **Duyarlı (Responsive) Tasarım:** Masaüstü ve mobil ekranlara uyumlu, harici CSS/JS kütüphanesi gerektirmeyen arayüz.

## Gereksinimler

- PHP 7.4 veya üzeri (yerleşik geliştirme sunucusu veya XAMPP, Laragon, WAMP vb.)

## Kurulum ve Çalıştırma

Depoyu klonlayın:

```bash
git clone https://github.com/umuttulek/Hanlar-Kuyumcusu.git
cd Hanlar-Kuyumcusu
```

PHP'nin yerleşik sunucusu ile çalıştırın:

```bash
php -S localhost:8000
```

Tarayıcınızda `http://localhost:8000` adresini açarak uygulamayı kullanabilirsiniz.

## Proje Yapısı

```text
Hanlar-Kuyumcusu/
├── docs/
│   ├── ana-panel.png       # Ana panel ekran görüntüsü
│   ├── hesap-sonucu.png    # Hesaplama ve satış fişi ekran görüntüsü
│   └── mobil-gorunum.png   # Mobil uyumlu görünüm ekran görüntüsü
├── .gitignore              # Yerel fiyat.txt dosyasını hariç tutar
├── index.php               # Hesaplama mantığı, arayüz ve stiller
└── README.md               # Proje dokümantasyonu
```

> **Not:** `fiyat.txt` dosyası uygulama içinden ilk kez fiyat kaydedildiğinde veya `.txt` yüklendiğinde proje klasöründe otomatik olarak oluşturulur.
