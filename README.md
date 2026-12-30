# Hanlar Kuyumcusu — Satış ve Hesaplama Sistemi

Kuyumculuk satışlarında güncel 24 ayar gram altın fiyatına göre **14, 18 ve 22 ayar** altın bedeli, işçilik tutarı ve toplam satış fiyatını hesaplayan; yazdırılabilir satış hesap dökümü (fiş) sunan tek dosyalık PHP web uygulaması.

## Özellikler

- **Güncel 24 Ayar Altın Fiyatı ve Dosya Desteği:**
  - Fiyat arayüzden elle güncellenebilir veya bir `.txt` dosyası yüklenerek okunabilir (`3250.50`, `3250,50` veya `3.250,50` gibi düz metin sayı formatlarını destekler).
  - Güncellenen ya da dosyadan okunan fiyat otomatik olarak yerel `fiyat.txt` dosyasına ve `altinFiyati` çerezine kaydedilir; sonraki açılışlarda doğrudan `fiyat.txt` dosyasından okunur.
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
├── index.php   # Hesaplama mantığı, arayüz ve stiller
├── fiyat.txt   # Güncel 24 ayar gram altın fiyatı (düz metin)
└── README.md   # Proje dokümantasyonu
```
