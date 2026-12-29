# HealthAI — Yapay Zekâ Destekli Sağlık Soru–Cevap Asistanı

Sağlık sorularına genel bilgilendirme amaçlı yanıt veren, web tabanlı bir soru–cevap asistanı prototipidir.

> **Önemli:** Bu proje bir eğitim prototipidir. Tıbbi tanı, tedavi veya ilaç önerisi vermez. Her yanıtta bilgilendirme uyarısı gösterilir; acil belirti içeren mesajlarda 112 yönlendirmesi öne çıkar.

## Özellikler

- Doğal dilde sağlık sorusu sorma (sohbet arayüzü)
- Yerel Türkçe bilgi tabanından yanıt üretme (`data/knowledge_base.json`)
- Yanıtlarda kaynak bağlantısı, mod etiketi ve yanıt süresi gösterimi
- Bilgi bankası (kategori/arama)
- İstatistik paneli (soru sayısı, ortalama süre, mod dağılımı)
- Akademik değerlendirme ekranı (Doğruluk / İlgililik / Anlaşılabilirlik / Kaynak güvenilirliği, 1–5)
- Acil durum ifadesi algılandığında 112 uyarısı
- İsteğe bağlı OpenAI uyumlu API bağlama (RAG bağlamı ile)
- İsteğe bağlı MySQL; varsayılan olarak SQLite

## Hızlı Başlangıç

### 1) PHP gerektirmeyen demo (en kolay)
PHP kurulu değilse veya hızlıca incelemek istiyorsanız:

- `Tarayici-Demo/Tarayıcı Önizleme.html` dosyasına çift tıklayın  
  (veya `BASLAT-DEMO.bat`)

Bu sürüm sunucu/kurulum gerektirmez; tarayıcıda yerel olarak çalışır. Geçmiş ve değerlendirme verileri tarayıcı `localStorage` alanında tutulur.

### 2) Tam sürüm (PHP)
Windows’ta:

- `BASLAT.bat` dosyasına çift tıklayın  
- Tarayıcıda `http://127.0.0.1:8765` açılır
- Siyah pencere sunucudur; kapatmayın.

Paket içinde `php/php.exe` varsa `BASLAT.bat` onu otomatik kullanır. Manuel çalıştırmak için:

```bat
php -S 127.0.0.1:8765 -t public
```

> PHP yoksa demo sürümünü (`Tarayici-Demo/Tarayıcı Önizleme.html`) kullanabilirsiniz.

## Proje Yapısı

```text
.
├─ public/                 # Web arayüzü ve API uç noktaları (PHP)
│  ├─ index.php            # Sohbet ekranı
│  ├─ bilgi-bankasi.php    # Bilgi bankası
│  ├─ panel.php            # İstatistik paneli
│  ├─ degerlendirme.php    # Değerlendirme ekranı
│  └─ api/                 # chat, history, auth, stats, evaluation
├─ src/                    # PHP sınıfları (DB, CSRF, AI, bilgi tabanı)
├─ config/config.php       # Uygulama ayarları
├─ data/knowledge_base.json# Örnek Türkçe bilgi tabanı
├─ database/schema.sql     # MySQL tablo şeması
├─ evaluation/             # Test soruları ve otomatik ön değerlendirme betiği
├─ Tarayici-Demo/          # PHP gerektirmeyen tarayıcı demosu
├─ BASLAT.bat              # Tam sürüm başlatıcı (PHP)
├─ BASLAT-DEMO.bat         # Demo başlatıcı
├─ KURULUM_VE_ILK_ACILIS.md# Ayrıntılı kurulum/açılış rehberi
└─ README.md
```

## Sayfalar (Tam sürüm)

| Sayfa | Açıklama |
|---|---|
| `public/index.php` | Sohbet, örnek sorular, kaynak gösterimi, geçmiş |
| `public/bilgi-bankasi.php` | Bilgi tabanı kayıtları, kategori/arama |
| `public/panel.php` | Kullanım istatistikleri |
| `public/degerlendirme.php` | 1–5 puanlama ile değerlendirme |
| `public/api/chat.php` | Soru–yanıt ve kayıt (CSRF + hız/uzunluk sınırı) |
| `public/api/history.php` | Geçmiş listeleme/temizleme |
| `public/api/auth.php` | Kayıt/giriş/çıkış |
| `public/api/stats.php` | İstatistik özeti |
| `public/api/evaluation.php` | Değerlendirme kayıtları |

## İsteğe Bağlı: YZ API Bağlama

OpenAI uyumlu bir uç nokta kullanılabilir (OpenAI, yerel Ollama vb.). API anahtarı yoksa uygulama yerel bilgi tabanı ile çalışmaya devam eder.

```powershell
$env:AI_API_KEY = "sk-..."
$env:AI_MODEL   = "gpt-4o-mini"
# İsteğe bağlı:
# $env:AI_API_BASE = "http://localhost:11434/v1"
php -S 127.0.0.1:8765 -t public
```

API modunda ilgili bilgi tabanı kayıtları bağlam (RAG) olarak gönderilir. API hatasında sistem yerel moda döner.

## İsteğe Bağlı: MySQL

Varsayılan veritabanı SQLite’tır (`data/healthai.sqlite`, otomatik oluşur). MySQL kullanmak için:

1. `database/schema.sql` dosyasını çalıştırın.
2. Ortam değişkenlerini ayarlayın:

```powershell
$env:MYSQL_HOST = "127.0.0.1"
$env:MYSQL_DATABASE = "healthai"
$env:MYSQL_USER = "root"
$env:MYSQL_PASSWORD = "..."
php -S 127.0.0.1:8765 -t public
```

## Otomatik Ön Değerlendirme

```bat
php evaluation\run_eval.php
```

Bu betik örnek sorular için temel bir ön değerlendirme çıktısı üretir. Akademik değerlendirme için arayüzdeki puanlama ekranı kullanılmalıdır.

## Güvenlik ve Sınırlamalar

- Bu sistem doktor değildir; tanı/tedavi önermez.
- CSRF token kontrolü, hazırlanmış SQL sorguları, `password_hash`/`password_verify` kullanımı ve temel güvenlik başlıkları uygulanmıştır.
- Bilgi tabanı prototip amaçlı örnek içerik içerir. Akademik kullanımda kaynak doğrulaması ve atıf (örn. MedQuAD, CC BY 4.0) yapılmalıdır.

## Dokümantasyon

- Ayrıntılı kurulum ve ilk açılış: [KURULUM_VE_ILK_ACILIS.md](KURULUM_VE_ILK_ACILIS.md)
- Sunum dosyası: `HealthAI Sunum.pdf`

## Lisans / Atıf Notu

Projedeki örnek sağlık içerikleri ve kaynak bağlantıları bilgilendirme amaçlıdır. Kullanılan dış veri setleri/kaynaklar için ilgili lisans ve atıf koşullarına uyulmalıdır.