# HealthAI — İlk Açılış ve Kurulum Rehberi

> Bu dosya, projeyi **ilk defa açan biri** için hazırlanmıştır. Teknik bilgi gerektirmez.
> Ayrıntılı teknik özet için: [README.md](README.md)

---

## Hızlı Başlangıç

`HealthAI-Prototip` klasörünü bilgisayarınıza kopyalayın, sonra size uygun yolu seçin.

### Yol A — PHP yoksa (en kolay, önerilen)

**PHP bilgisayarınızda kurulu değilse veya kurulumla uğraşmak istemiyorsanız demo sürümünü açın:**

- `Tarayici-Demo/Tarayıcı Önizleme.html` dosyasına çift tıklayın  
  (veya `BASLAT-DEMO.bat`)

Bu sürüm:
- Tarayıcıda doğrudan açılır
- **PHP / sunucu / veritabanı / kurulum gerektirmez**
- Windows, macOS ve Linux’ta çalışır

Demo sürümünde sohbet, bilgi bankası, istatistik ve değerlendirme ekranlarını inceleyebilirsiniz. Yanıtlar yerel örnek bilgi tabanından üretilir; geçmiş ve değerlendirme puanları tarayıcıda (`localStorage`) saklanır.

### Yol B — Tam sürüm (PHP ile)

**Tam sürümü çalıştırmak isterseniz:**

- `BASLAT.bat` dosyasına çift tıklayın
- Tarayıcıda `http://127.0.0.1:8765` açılır
- Açılan siyah pencere sunucudur; **kapatmayın**

> Not: Pakette `php/php.exe` varsa `BASLAT.bat` onu otomatik kullanır (Windows). `php.exe` yoksa veya PHP çalışmazsa Yol A’daki demo sürümünü kullanabilirsiniz.

---

## Hangi Sürümü Seçmeliyim?

| Özellik | Demo (`Tarayici-Demo/Tarayıcı Önizleme.html`) | Tam sürüm (`BASLAT.bat` + PHP) |
|---|---|---|
| PHP / sunucu | Gerekmez | Gerekir (`php/php.exe` pakette olabilir) |
| Kurulum | Yok (çift tıkla aç) | Yok (paketli PHP ile) |
| İşletim sistemi | Windows / macOS / Linux | Windows (paketli `php.exe` ile) |
| Sohbet, kaynaklar, 112 uyarısı | Var | Var |
| Bilgi Bankası / İstatistik / Değerlendirme | Var | Var |
| Veri saklama | Tarayıcı `localStorage` | SQLite / MySQL |
| Kullanıcı kaydı / giriş | Yok (demo) | Var |
| CSRF / hız sınırı | Yok (yerel demo) | Var |
| YZ API (RAG) | Yok | Var (isteğe bağlı) |

**Kısaca:** PHP’niz yoksa veya emin değilseniz demo sürümünü açın.

---

## 1. Klasörde Ne Var?

| Klasör / Dosya | Açıklama |
|---|---|
| `BASLAT.bat` | Tam sürümü başlatır (PHP sunucusu) |
| `BASLAT-DEMO.bat` | PHP gerektirmeyen demo sürümünü açar |
| `Tarayici-Demo/Tarayıcı Önizleme.html` | PHP’siz demo (çift tıkla aç) |
| `php/php.exe` | Paket içindeki taşınabilir PHP (varsa) |
| `public/` | Tam sürümün web sayfaları ve API’leri |
| `src/` | PHP sınıfları (DB, CSRF, AI, bilgi tabanı) |
| `config/config.php` | Ayarlar (veritabanı / YZ API) |
| `data/knowledge_base.json` | Örnek Türkçe sağlık bilgi tabanı |
| `data/healthai.sqlite` | Tam sürümde otomatik oluşur |
| `database/schema.sql` | MySQL tablo şeması |
| `evaluation/` | Test soruları ve ön değerlendirme betiği |
| `README.md` | Kısa proje özeti |

---

## 2. Gereksinimler

| Gereksinim | Zorunlu mu? | Açıklama |
|---|---:|---|
| Tarayıcı (Chrome / Edge / Firefox) | Evet | Demo için yeterlidir |
| PHP 8.0+ | Demo için hayır | Tam sürüm için gerekir; pakette `php/php.exe` varsa ayrıca kurulum gerekmez |
| MySQL | Hayır | Yoksa SQLite otomatik kullanılır |
| YZ API anahtarı | Hayır | Yoksa yerel bilgi tabanı ile çalışır |
| İnternet | Hayır | Demo çevrimdışı çalışır |

### PHP yoksa ne yapmalıyım?

Hiçbir şey kurmanıza gerek yok.  
`Tarayici-Demo/Tarayıcı Önizleme.html` dosyasına çift tıklayın. Bu demo sürüm, projenin arayüzünü ve temel işlevlerini (sohbet, kaynak gösterimi, bilgi bankası, istatistik, değerlendirme) PHP olmadan incelemenizi sağlar.

---

## 3. Tam Sürümü Çalıştırma (PHP)

### Yöntem A — Çift tık (Windows)
`BASLAT.bat` dosyasına çift tıklayın. Açılan siyah pencereyi kapatmayın.

### Yöntem B — Komut satırı

Klasör içinde terminal açıp:

```bat
php -S 127.0.0.1:8765 -t public
```

Tarayıcıda açın: `http://127.0.0.1:8765`

`php` komutu bulunamazsa (paketli PHP ile):

```bat
php\php.exe -S 127.0.0.1:8765 -t public
```

### İlk açılışta otomatik olanlar
- `data/healthai.sqlite` ve tablolar oluşturulur
- Demo kullanıcı oluşturulur
- CSRF token üretilir
- Yerel bilgi tabanı yüklenir

---

## 4. Arayüzü Kullanma

1. **Sohbet**: Örnek soruya tıklayın veya sorunuzu yazıp **Gönder**’e basın.
   - Yanıt altında kaynak, mod ve yanıt süresi görünür.
   - Her yanıtta genel bilgilendirme uyarısı yer alır.
   - Acil belirti ifadelerinde (örn. “göğüs ağrısı”, “nefes alamıyorum”) 112 uyarısı gösterilir.
2. **Bilgi Bankası**: Kayıtları kategoriye göre inceleyin veya arama yapın.
3. **İstatistik Paneli**: Soru sayısı, ortalama yanıt süresi, mod dağılımı.
4. **Değerlendirme**: Yanıtları 1–5 puanla değerlendirin.
5. **Giriş / Kayıt** (tam sürüm): Hesap oluşturup geçmişi kullanıcıya bağlı tutabilirsiniz.
6. **112 butonu**: Acil arama yönlendirmesi.

---

## 5. İsteğe Bağlı: YZ API Bağlama (Tam Sürüm)

Varsayılan mod yerel bilgi tabanıdır. OpenAI uyumlu API kullanmak için:

```powershell
$env:AI_API_KEY = "sk-..."
$env:AI_MODEL = "gpt-4o-mini"
php -S 127.0.0.1:8765 -t public
```

Yerel model (Ollama) örneği:

```powershell
$env:AI_API_BASE = "http://localhost:11434/v1"
$env:AI_MODEL = "llama3.1"
php -S 127.0.0.1:8765 -t public
```

> API anahtarını paylaşmayın ve dosyaların içine yazmayın.

---

## 6. İsteğe Bağlı: MySQL (Tam Sürüm)

`MYSQL_HOST` tanımlı değilse SQLite kullanılır.

```powershell
$env:MYSQL_HOST = "127.0.0.1"
$env:MYSQL_DATABASE = "healthai"
$env:MYSQL_USER = "root"
$env:MYSQL_PASSWORD = "sifreniz"
php -S 127.0.0.1:8765 -t public
```

Şema için: `database/schema.sql`

---

## 7. Sorun Giderme

| Belirti | Çözüm |
|---|---|
| `php` komutu bulunamadı | `BASLAT.bat`’ı deneyin. Olmazsa demo sürümü açın: `Tarayici-Demo/Tarayıcı Önizleme.html`. |
| `BASLAT.bat` penceresi hemen kapandı | PHP çalıştırılamadı. Demo sürümünü açın: `Tarayici-Demo/Tarayıcı Önizleme.html`. |
| Tarayıcıda “siteye ulaşılamıyor / bağlantı reddedildi” | Siyah sunucu penceresi açık mı kontrol edin, sayfayı yenileyin (F5). Sorun sürerse demo sürümünü kullanın. |
| 8765 portu dolu | `BASLAT.bat` başka port deneyebilir. Manuel için farklı port kullanın: `php -S 127.0.0.1:8766 -t public` |
| `419 - Oturum doğrulaması başarısız` | Sayfayı yenileyin (F5). |
| “Bilgi tabanında kaynak bulamadım” | Soru örnek bilgi tabanı dışında olabilir; örnek soruları deneyin veya YZ API bağlayın. |
| Veriler nerede? | Tam sürüm: `data/healthai.sqlite`. Demo: tarayıcı `localStorage`. |

---

## 8. Başka Birine Göndermeden Önce

- [ ] `HealthAI-Prototip` klasörünü zip olarak gönderin.
- [ ] Temiz başlangıç için `data/healthai.sqlite` dosyasını silebilirsiniz (yeniden oluşur).
- [ ] API anahtarlarını dosyalara yazmadığınızdan emin olun.
- [ ] Alıcıya şunu söyleyin:
  - **PHP yoksa:** `Tarayici-Demo/Tarayıcı Önizleme.html` dosyasına çift tıklasın.
  - **Tam sürümü denemek istiyorsa (Windows):** `BASLAT.bat` dosyasına çift tıklasın.

---

## 9. Akademik Kullanım Notu

- Bu uygulama bir **eğitim prototipidir**; tıbbi tanı/tedavi sunmaz.
- Bilgi tabanı örnek amaçlıdır. Akademik teslimde kaynak doğrulaması ve atıf (örn. MedQuAD, CC BY 4.0) yapılmalıdır.
- Otomatik ön değerlendirme:

```bat
php evaluation\run_eval.php
```