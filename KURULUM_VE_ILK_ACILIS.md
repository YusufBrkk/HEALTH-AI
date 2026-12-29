# HealthAI â€” Ä°lk AÃ§Ä±lÄ±ÅŸ ve Kurulum Rehberi

> Bu dosya, projeyi **ilk defa aÃ§an biri** iÃ§in hazÄ±rlanmÄ±ÅŸtÄ±r. Teknik bilgi gerektirmez.
> AyrÄ±ntÄ±lÄ± teknik Ã¶zet iÃ§in: `README.md`

---

## HÄ±zlÄ± BaÅŸlangÄ±Ã§

`HealthAI-Prototip` klasÃ¶rÃ¼nÃ¼ bilgisayarÄ±nÄ±za kopyalayÄ±n, sonra aÅŸaÄŸÄ±daki iki yoldan size uygun olanÄ± seÃ§in:

### Yol A â€” PHP yoksa (en kolay, Ã¶nerilen)
**PHP bilgisayarÄ±nÄ±zda kurulu deÄŸilse veya hiÃ§ uÄŸraÅŸmak istemiyorsanÄ±z demo sÃ¼rÃ¼mÃ¼nÃ¼ aÃ§Ä±n:**

- **`Tarayici-Demo\Tarayıcı Önizleme.html`** dosyasÄ±na Ã§ift tÄ±klayÄ±n (veya `BASLAT-DEMO.bat`).
- TarayÄ±cÄ±da doÄŸrudan aÃ§Ä±lÄ±r.
- **PHP, kurulum, sunucu, veritabanÄ± gerekmez.**
- Windows / Mac / Linux fark etmez.

Bu demo sÃ¼rÃ¼mÃ¼nde sohbet, bilgi bankasÄ±, istatistik ve deÄŸerlendirme ekranlarÄ±nÄ± inceleyebilirsiniz. YanÄ±tlar yerel Ã¶rnek bilgi tabanÄ±ndan Ã¼retilir; geÃ§miÅŸ/deÄŸerlendirme puanlarÄ± tarayÄ±cÄ±da (localStorage) saklanÄ±r.

### Yol B â€” Tam sÃ¼rÃ¼m (PHP ile)
**PHP kuruluysa** (veya paketin iÃ§indeki `php\php.exe` kullanÄ±lacaksa) tam sÃ¼rÃ¼mÃ¼ Ã§alÄ±ÅŸtÄ±rabilirsiniz:

- **`BASLAT.bat`** dosyasÄ±na Ã§ift tÄ±klayÄ±n.
- TarayÄ±cÄ±da **http://127.0.0.1:8765** aÃ§Ä±lÄ±r.
- Siyah pencere sunucudur: **kapatmayÄ±n**. Ä°ÅŸiniz bitince pencereyi kapatmanÄ±z yeterli.

> Not: Pakette `php\php.exe` varsa `BASLAT.bat` onu otomatik kullanÄ±r. Bilgisayarda ayrÄ±ca PHP kurulu olmasÄ± ÅŸart deÄŸildir (Windows 64-bit iÃ§in). `php.exe` yoksa veya Ã§alÄ±ÅŸmazsa Yol A'daki demo sÃ¼rÃ¼mÃ¼nÃ¼ kullanÄ±n.

---

## Hangi sÃ¼rÃ¼mÃ¼ seÃ§meliyim?

| Ã–zellik | Demo (`Tarayici-Demo\Tarayıcı Önizleme.html`) | Tam sÃ¼rÃ¼m (`BASLAT.bat` + PHP) |
|---|---|---|
| PHP / sunucu | **Gerekmez** | Gerekir (`php\php.exe` pakette olabilir) |
| Kurulum | Yok, Ã§ift tÄ±kla aÃ§ | Yok (paketli PHP ile), Ã§ift tÄ±kla baÅŸlat |
| Ä°ÅŸletim sistemi | Windows, macOS, Linux | Windows (paketli php.exe ile) |
| Sohbet, kaynaklar, 112 uyarÄ±sÄ± | Var | Var |
| Bilgi BankasÄ± / Ä°statistik / DeÄŸerlendirme | Var | Var |
| Veri saklama | TarayÄ±cÄ± localStorage | SQLite / MySQL veritabanÄ± |
| KullanÄ±cÄ± kaydÄ± / giriÅŸ | Yok (demo) | Var |
| CSRF / sunucu hÄ±z sÄ±nÄ±rÄ± | Yok (yerel demo) | Var |
| YZ API (RAG) baÄŸlama | Yok | Var (isteÄŸe baÄŸlÄ±) |

**KÄ±saca:** PHP'niz yoksa veya emin deÄŸilseniz **demo sÃ¼rÃ¼mÃ¼nÃ¼** aÃ§Ä±n. Tam sÃ¼rÃ¼mÃ¼ incelemek istiyorsanÄ±z ve Windows kullanÄ±yorsanÄ±z `BASLAT.bat`'Ä± deneyin.

---

## 1. Bu klasÃ¶rde ne var?

| KlasÃ¶r / Dosya | Ne iÅŸe yarar? |
|---|---|
| `BASLAT.bat` | Tam sÃ¼rÃ¼mÃ¼ baÅŸlatÄ±r (PHP sunucusu). Sunucu penceresi aÃ§Ä±k kalmalÄ±dÄ±r. |
| `BASLAT-DEMO.bat` | PHP gerektirmeyen demo sÃ¼rÃ¼mÃ¼nÃ¼ tarayÄ±cÄ±da aÃ§ar. |
| `Tarayici-Demo/Tarayıcı Önizleme.html` | **PHP gerektirmeyen** tek dosyalÄ±k demo (Ã§ift tÄ±kla aÃ§). |
| `php/php.exe` | Paket iÃ§indeki taÅŸÄ±nabilir PHP (varsa). |
| `public/` | Tam sÃ¼rÃ¼mÃ¼n web sayfalarÄ± (PHP). |
| `public/index.php` | Ana sohbet ekranÄ±. |
| `public/bilgi-bankasi.php` | Bilgi bankasÄ± ve kaynaklar. |
| `public/panel.php` | Ä°statistik paneli. |
| `public/degerlendirme.php` | 1â€“5 puanlÄ±k deÄŸerlendirme ekranÄ±. |
| `public/api/` | Sohbet, geÃ§miÅŸ, giriÅŸ, istatistik ve deÄŸerlendirme servisleri. |
| `src/` | Arka plan sÄ±nÄ±flarÄ± (veritabanÄ±, YZ baÄŸlantÄ±sÄ±, CSRF). |
| `config/config.php` | Ayarlar (veritabanÄ± / YZ API). |
| `database/schema.sql` | MySQL iÃ§in tablo ÅŸemasÄ±. |
| `data/knowledge_base.json` | Ã–rnek TÃ¼rkÃ§e saÄŸlÄ±k bilgi tabanÄ± ve kaynaklar. |
| `data/healthai.sqlite` | Tam sÃ¼rÃ¼mde otomatik oluÅŸur (soru/geÃ§miÅŸ/kayÄ±tlar). |
| `evaluation/` | Ã–rnek test kÃ¼mesi ve deÄŸerlendirme betiÄŸi. |
| `README.md` | KÄ±sa teknik Ã¶zet. |

---

## 2. Gereksinimler

| Gereksinim | Zorunlu mu? | AÃ§Ä±klama |
|---|---|---|
| **TarayÄ±cÄ±** (Chrome/Edge/Firefox) | Evet | Demo iÃ§in tek baÅŸÄ±na yeterlidir. |
| **PHP 8.0+** | HayÄ±r (demo iÃ§in) | Tam sÃ¼rÃ¼m iÃ§in gerekir. Pakette `php\php.exe` varsa ayrÄ±ca kurmanÄ±z gerekmez. |
| **MySQL** | HayÄ±r | Yoksa otomatik SQLite kullanÄ±lÄ±r. |
| **YZ API anahtarÄ±** | HayÄ±r | Yoksa yerel bilgi tabanÄ± ile Ã§alÄ±ÅŸÄ±r. |
| **Ä°nternet** | HayÄ±r | Demo Ã§evrimdÄ±ÅŸÄ± Ã§alÄ±ÅŸÄ±r. |

### PHP yoksa ne yapmalÄ±yÄ±m?
HiÃ§bir ÅŸey kurmanÄ±za gerek yok. **`Tarayici-Demo\Tarayıcı Önizleme.html`** dosyasÄ±na Ã§ift tÄ±klayÄ±n. Bu, projenin arayÃ¼zÃ¼nÃ¼ ve temel iÅŸlevlerini (sohbet, kaynak gÃ¶sterimi, bilgi bankasÄ±, istatistik, deÄŸerlendirme) PHP olmadan gÃ¶sterecek demo sÃ¼rÃ¼mdÃ¼r.

### PHP kurmak istersem (isteÄŸe baÄŸlÄ±)
- Windows: https://www.php.net/downloads.php adresinden indirin; kurulumda "Add PHP to PATH" seÃ§in. Yeni terminalde `php -v` ile kontrol edin.
- Alternatif: XAMPP / WAMP / Laravel Herd Lite.

---

## 3. Tam sÃ¼rÃ¼mÃ¼ Ã§alÄ±ÅŸtÄ±rma (PHP ile)

### YÃ¶ntem A â€” Ã‡ift tÄ±k (Windows)
`BASLAT.bat` dosyasÄ±na Ã§ift tÄ±klayÄ±n. AÃ§Ä±lan siyah pencereyi kapatmayÄ±n.

### YÃ¶ntem B â€” Komut satÄ±rÄ±
KlasÃ¶r iÃ§inde terminal aÃ§Ä±n:

```bat
php -S 127.0.0.1:8765 -t public
```

Sonra tarayÄ±cÄ±da: **http://127.0.0.1:8765**

> `php` komutu tanÄ±nmÄ±yorsa paket iÃ§indeki PHP'yi kullanÄ±n:
> ```bat
> php\php.exe -S 127.0.0.1:8765 -t public
> ```

### Ä°lk aÃ§Ä±lÄ±ÅŸta otomatik olanlar
- `data/healthai.sqlite` ve tablolar oluÅŸturulur.
- Demo kullanÄ±cÄ± oluÅŸturulur (giriÅŸ yapmadan da sohbet kullanÄ±labilir).
- CSRF token Ã¼retilir.
- Yerel bilgi tabanÄ± yÃ¼klenir.

---

## 4. ArayÃ¼zÃ¼ kullanma

1. **Sohbet (`index.php`)**: Ã–rnek soruya tÄ±klayÄ±n veya soru yazÄ±p **GÃ¶nder**'e basÄ±n.
   - YanÄ±t altÄ±nda kaynak, mod ve yanÄ±t sÃ¼resi gÃ¶rÃ¼nÃ¼r.
   - Her yanÄ±tta genel bilgilendirme uyarÄ±sÄ± vardÄ±r.
   - Acil ifadelerde (Ã¶rn. "gÃ¶ÄŸÃ¼s aÄŸrÄ±sÄ±", "nefes alamÄ±yorum") **112 uyarÄ±sÄ±** Ã¶ne Ã§Ä±kar.
   - SaÄŸdaki **Soru GeÃ§miÅŸi**'nden eski sorular gÃ¶rÃ¼lebilir.
2. **Bilgi BankasÄ±**: Kategori/arama ile kayÄ±tlarÄ± inceleyin.
3. **Ä°statistik Paneli**: Soru sayÄ±sÄ±, ortalama yanÄ±t sÃ¼resi, mod daÄŸÄ±lÄ±mÄ±.
4. **DeÄŸerlendirme**: YanÄ±tlarÄ± DoÄŸruluk / Ä°lgililik / AnlaÅŸÄ±labilirlik / Kaynak gÃ¼venilirliÄŸi (1â€“5) ile puanlayÄ±n.
5. **GiriÅŸ / KayÄ±t**: Hesap oluÅŸturabilirsiniz (tam sÃ¼rÃ¼m).
6. **SaÄŸ alttaki 112 butonu**: Acil arama yÃ¶nlendirmesi.

---

## 5. Ä°steÄŸe baÄŸlÄ±: Yapay ZekÃ¢ API'si baÄŸlama (tam sÃ¼rÃ¼m)

VarsayÄ±lan mod yerel bilgi tabanÄ±dÄ±r. OpenAI uyumlu bir API anahtarÄ±nÄ±z varsa:

**Windows (PowerShell):**
```powershell
$env:AI_API_KEY = "sk-..."
$env:AI_MODEL = "gpt-4o-mini"
php -S 127.0.0.1:8765 -t public
```

**Yerel model (Ollama) Ã¶rneÄŸi:**
```powershell
$env:AI_API_BASE = "http://localhost:11434/v1"
$env:AI_MODEL = "llama3.1"
php -S 127.0.0.1:8765 -t public
```

API etkinse Ã¼st barda "YZ API BaÄŸlÄ±" gÃ¶rÃ¼nÃ¼r. API'ye ulaÅŸÄ±lamazsa sistem otomatik yerel moda dÃ¶ner.

> API anahtarÄ±nÄ± kimseyle paylaÅŸmayÄ±n; dosyaya gÃ¶mmeyin.

---

## 6. Ä°steÄŸe baÄŸlÄ±: MySQL kullanma (tam sÃ¼rÃ¼m)

`MYSQL_HOST` tanÄ±mlÄ± deÄŸilse SQLite kullanÄ±lÄ±r (ayrÄ±ca bir ÅŸey yapmanÄ±z gerekmez).

MySQL kullanmak iÃ§in:
1. `database/schema.sql` dosyasÄ±nÄ± MySQL'de Ã§alÄ±ÅŸtÄ±rÄ±n.
2. Ortam deÄŸiÅŸkenlerini ayarlayÄ±n:

```powershell
$env:MYSQL_HOST = "127.0.0.1"
$env:MYSQL_DATABASE = "healthai"
$env:MYSQL_USER = "root"
$env:MYSQL_PASSWORD = "sifreniz"
php -S 127.0.0.1:8765 -t public
```

---

## 7. Sorun giderme

| Belirti | Ã‡Ã¶zÃ¼m |
|---|---|
| `php` komutu bulunamadÄ± | `BASLAT.bat`'Ä± deneyin (paket iÃ§i `php\php.exe` kullanÄ±r). Yine olmazsa **PHP'siz demo** iÃ§in `Tarayici-Demo\Tarayıcı Önizleme.html` aÃ§Ä±n. |
| `BASLAT.bat` penceresi hemen kapandÄ± | PHP Ã§alÄ±ÅŸtÄ±rÄ±lamamÄ±ÅŸ olabilir. `Tarayici-Demo\Tarayıcı Önizleme.html` (demo sÃ¼rÃ¼mÃ¼) ile sayfayÄ± inceleyebilirsiniz. |
| TarayÄ±cÄ±da "Bu siteye ulaÅŸÄ±lamÄ±yor / baÄŸlantÄ± reddedildi" | Sunucu henÃ¼z baÅŸlamamÄ±ÅŸ olabilir: siyah `BASLAT.bat` penceresinin aÃ§Ä±k olduÄŸundan emin olun ve sayfayÄ± yenileyin (F5). Sorun sÃ¼rerse demo sÃ¼rÃ¼mÃ¼nÃ¼ aÃ§Ä±n: `Tarayici-Demo\Tarayıcı Önizleme.html`. |
| 8765 portu dolu | `BASLAT.bat` otomatik baÅŸka port dener (8766 vb.). Manuel Ã§alÄ±ÅŸtÄ±rÄ±yorsanÄ±z: `php -S 127.0.0.1:8766 -t public`. |
| `419 - Oturum doÄŸrulamasÄ± baÅŸarÄ±sÄ±z` | SayfayÄ± yenileyin (F5). |
| TasarÄ±m bozuk gÃ¶rÃ¼nÃ¼yor | FarklÄ± tarayÄ±cÄ± deneyin; dosyalarÄ±n UTF-8 korunduÄŸundan emin olun. |
| "Bilgi tabanÄ±nda kaynak bulamadÄ±m" | Soru Ã¶rnek taban dÄ±ÅŸÄ±nda olabilir. Ã–rnek sorularÄ± deneyin veya YZ API baÄŸlayÄ±n. |
| Veriler nerede? | Tam sÃ¼rÃ¼mde `data/healthai.sqlite` dosyasÄ±nda. Demo sÃ¼rÃ¼mde tarayÄ±cÄ± localStorage'Ä±ndadÄ±r. |

---

## 8. BaÅŸka birine gÃ¶ndermeden Ã¶nce

- [ ] TÃ¼m `HealthAI-Prototip` klasÃ¶rÃ¼nÃ¼ zip olarak gÃ¶nderin.
- [ ] Temiz baÅŸlangÄ±Ã§ isterseniz `data/healthai.sqlite` dosyasÄ±nÄ± silin (ilk aÃ§Ä±lÄ±ÅŸta yeniden oluÅŸur).
- [ ] `AI_API_KEY` gibi anahtarlarÄ± dosyaya yazmadÄ±ÄŸÄ±nÄ±zdan emin olun.
- [ ] AlÄ±cÄ±ya ÅŸunu sÃ¶yleyin:
  - **PHP yoksa / kurulum istemiyorsa:** `Tarayici-Demo\Tarayıcı Önizleme.html` dosyasÄ±na Ã§ift tÄ±klasÄ±n (demo sÃ¼rÃ¼mÃ¼).
  - **Windows'ta tam sÃ¼rÃ¼mÃ¼ denemek istiyorsa:** `BASLAT.bat` dosyasÄ±na Ã§ift tÄ±klasÄ±n (siyah pencere aÃ§Ä±k kalmalÄ±).

---

## 9. Akademik kullanÄ±m notu

- Bu uygulama bir **eÄŸitim prototipidir**; doktor deÄŸildir, tanÄ± ve tedavi Ã¶nermez.
- Kaynaklar Ã¶rnek NIH/MedlinePlus baÄŸlantÄ±larÄ±dÄ±r. Akademik teslimde MedQuAD (`abachaa/MedQuAD`, CC BY 4.0) ile doÄŸrulama/atÄ±f yapÄ±lmalÄ±dÄ±r.
- Otomatik Ã¶n deÄŸerlendirme: `php evaluation/run_eval.php` (gerÃ§ek deÄŸerlendirme iÃ§in arayÃ¼zden uzman puanlamasÄ± Ã¶nerilir).

---

*HealthAI â€” BM523 Ã–n Rapor Prototipi*
