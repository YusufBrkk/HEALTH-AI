# HealthAI â€“ Yapay ZekÃ¢ Destekli SaÄŸlÄ±k Soruâ€“Cevap AsistanÄ± (GeliÅŸmiÅŸ Prototip)

BM523 Ã¶n raporundaki **"Yapay ZekÃ¢ Destekli SaÄŸlÄ±k Soruâ€“Cevap AsistanÄ±"** projesi iÃ§in Ã§alÄ±ÅŸÄ±r durumda web uygulamasÄ±.
Rapordaki teknoloji yÄ±ÄŸÄ±nÄ±na uygun: **HTML / CSS (+Bootstrap 5 + Bootstrap Icons) Â· JavaScript Â· PHP Â· MySQL Â· YZ API**.

> **TasarÄ±m altyapÄ±sÄ±:** `public/assets/css/style.css` ve `public/assets/css/prusa.css` dosyalarÄ± `Hosting-Satis-Yonetim-Tamamlanmis` projesinden kopyalanmÄ±ÅŸtÄ±r; kurumsal mavi/turkuaz gradyan, dot-grid arka plan, radyal Ä±ÅŸÄ±k/halo dokusu, cam panel, hero-panel, stats-bar, tablo, sidebar ve footer bileÅŸenleri HealthAI'ye uyarlanmÄ±ÅŸtÄ±r (`public/assets/healthai.css`, `public/assets/js/theme.js`).
> CSRF korumasÄ±, toast bildirimleri, duyuru Ã§ubuÄŸu, yukarÄ± Ã§Ä±k, ÅŸifre gÃ¼cÃ¼/gÃ¶sterimi ve flash mesajlarÄ± da aynÄ± projedeki yaklaÅŸÄ±mdan uyarlanmÄ±ÅŸtÄ±r.

> **Ã–nemli:** Bu bir eÄŸitim prototipidir; tÄ±bbi tavsiye, tanÄ± veya tedavi vermez. Her yanÄ±ta saÄŸlÄ±k uyarÄ±sÄ± eklenir; acil durum ifadelerinde 112 yÃ¶nlendirmesi gÃ¶sterilir.

> ğŸ“˜ **Ä°lk defa aÃ§acak kiÅŸi iÃ§in:** [KURULUM_VE_ILK_ACILIS.md](KURULUM_VE_ILK_ACILIS.md) (adÄ±m adÄ±m kurulum, `BASLAT.bat`, sorun giderme ve gÃ¶nderme kontrol listesi).
> ğŸ“Š **Sunum:** [HealthAI_BM523_Sunum.pdf](HealthAI_BM523_Sunum.pdf) (12 slayt); dÃ¼zenlenebilir kaynak: `sunum/slides.html` + `sunum/images/`.

## HÄ±zlÄ± baÅŸlatma (kurulum gerektirmez)

- **PHP hiÃ§ olmadan (her iÅŸletim sistemi):** `Tarayici-Demo/Tarayıcı Önizleme.html` dosyasÄ±na Ã§ift tÄ±klayÄ±n. Sunucu, kurulum, veritabanÄ± veya internet gerekmez; sohbet, bilgi bankasÄ±, istatistik ve deÄŸerlendirme tek sayfada Ã§alÄ±ÅŸÄ±r (veriler tarayÄ±cÄ± `localStorage`'Ä±nda tutulur).
- **Tam sÃ¼rÃ¼m (Windows, yine kurulumsuz):** `BASLAT.bat`'a Ã§ift tÄ±klayÄ±n. Paketteki **`php/php.exe`** (taÅŸÄ±nabilir PHP 8.5) otomatik kullanÄ±lÄ±r â†’ **http://127.0.0.1:8765**
- **Kendi PHP'nizle:** `php -S 127.0.0.1:8765 -t public`

Tam sÃ¼rÃ¼mde veritabanÄ± otomatik olarak `data/healthai.sqlite` dosyasÄ±nda oluÅŸturulur; API anahtarÄ± tanÄ±mlÄ± deÄŸilse **yerel TÃ¼rkÃ§e bilgi tabanÄ±** (`data/knowledge_base.json`) ile Ã§alÄ±ÅŸÄ±r. TÃ¼m POST/DELETE istekleri **CSRF token** ile korunur (`meta[name="csrf-token"]` + `X-CSRF-TOKEN`).

## Sayfalar ve Ã¶zellikler

| Sayfa | Ã–zellikler |
|---|---|
| `index.php` | Gradyan/dot-grid arka planlÄ± hero, "GÃ¼venilir Kaynak Paneli", istatistik ÅŸeridi, sohbet, Ã¶rnek sorular, kaynak atÄ±flarÄ±, yanÄ±t sÃ¼resi, yan sidebar (hÄ±zlÄ± eriÅŸim + uyarÄ± + soru geÃ§miÅŸi), toast bildirimleri |
| `bilgi-bankasi.php` | 16 kayÄ±tlÄ±k TÃ¼rkÃ§e bilgi tabanÄ±; kategori sekmeleri ve arama, kaynak baÄŸlantÄ±larÄ± |
| `panel.php` | Ä°statistik paneli: toplam soru, ortalama yanÄ±t sÃ¼resi, mod daÄŸÄ±lÄ±mÄ± (Yerel / YZ API), kategori Ã§ubuklarÄ±, son sorular tablosu |
| `degerlendirme.php` | Raporun 11. bÃ¶lÃ¼mÃ¼ndeki **1â€“5 puanlÄ±k 4 Ã¶lÃ§Ã¼t** iÃ§in 24 soruluk Ã¶rnek test kÃ¼mesi; yanÄ±t Ã¼retimi, puan kaydÄ±, ortalama ve 100'lÃ¼k kalite puanÄ± |
| `api/chat.php` | Soru â†’ yanÄ±t â†’ kayÄ±t; uzunluk + dakikalÄ±k hÄ±z sÄ±nÄ±rÄ± + CSRF |
| `api/history.php` | GeÃ§miÅŸ listeleme / temizleme (CSRF) |
| `api/auth.php` | KayÄ±t, giriÅŸ, Ã§Ä±kÄ±ÅŸ (`password_hash` / `password_verify`, CSRF) |
| `api/stats.php` | Panel ve istatistik ÅŸeridi iÃ§in JSON Ã¶zet |
| `api/evaluation.php` | DeÄŸerlendirme puanlarÄ±nÄ± kaydetme / listeleme (CSRF) |

## Yapay zekÃ¢ API'sini etkinleÅŸtirme

OpenAI uyumlu herhangi bir uÃ§ nokta (OpenAI, yerel Ollama `v1`, vb.):

```powershell
$env:AI_API_KEY = "sk-..."
$env:AI_MODEL   = "gpt-4o-mini"
# Opsiyonel: $env:AI_API_BASE = "http://localhost:11434/v1"
php -S 127.0.0.1:8765 -t "C:\Users\Excaliburr\Desktop\HealthAI-Prototip\public"
```

API modunda yerel bilgi tabanÄ±ndan seÃ§ilen ilgili kayÄ±tlar **RAG baÄŸlamÄ±** olarak gÃ¶nderilir; API eriÅŸilemezse otomatik olarak yerel moda dÃ¼ÅŸÃ¼lÃ¼r.

## MySQL kullanmak isterseniz

1. MySQL sunucusunda `database/schema.sql` dosyasÄ±nÄ± Ã§alÄ±ÅŸtÄ±rÄ±n (`users`, `conversations`, `evaluations`).
2. Ortam deÄŸiÅŸkenlerini tanÄ±mlayÄ±n:

```powershell
$env:MYSQL_HOST = "127.0.0.1"
$env:MYSQL_DATABASE = "healthai"
$env:MYSQL_USER = "root"
$env:MYSQL_PASSWORD = "..."
php -S 127.0.0.1:8765 -t "C:\Users\Excaliburr\Desktop\HealthAI-Prototip\public"
```

`MYSQL_HOST` tanÄ±mlÄ±ysa PDO ile MySQL, aksi hÃ¢lde otomatik SQLite kullanÄ±lÄ±r.

## Otomatik Ã¶n deÄŸerlendirme

```powershell
php "C:\Users\Excaliburr\Desktop\HealthAI-Prototip\evaluation\run_eval.php"
```

DÃ¶rt nitel Ã¶lÃ§Ã¼t iÃ§in sezgisel tahmin ve yanÄ±t sÃ¼resi (ms) Ã¼retir. Son 4 soru **bilgi tabanÄ± dÄ±ÅŸÄ±** olup gÃ¼venli geri Ã§ekilme davranÄ±ÅŸÄ±nÄ± test eder. GerÃ§ek akademik deÄŸerlendirme iÃ§in `degerlendirme.php` Ã¼zerinden uzman puanlamasÄ± yapÄ±lmalÄ±dÄ±r.

## Notlar

- `data/knowledge_base.json` iÃ§indeki kaynaklar prototip amaÃ§lÄ± Ã¶rnek NIH/MedlinePlus ve WHO baÄŸlantÄ±larÄ±dÄ±r; teslim Ã¶ncesinde **abachaa/MedQuAD (CC BY 4.0)** kayÄ±tlarÄ±yla doÄŸrulanÄ±p atÄ±f ekleyin.
- GÃ¼venlik: CSRF token, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, hazÄ±rlanmÄ±ÅŸ SQL, `password_hash`, `textContent` ile XSS gÃ¼venli istemci render.

