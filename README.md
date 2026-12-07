# Takror — xorijiy til lug‘ati va takrorlash tizimi

Mavzu: **32. Xorijiy til lug‘ati va takrorlash tizimi**.
Bo‘limlar: so‘zlar, to‘plamlar, mashqlar, takrorlash rejasi.
Asosiy jarayon: javob natijasiga ko‘ra so‘zning navbatdagi takrorlash sanasini belgilash (SM-2 algoritmi).

Texnologiyalar: HTML, CSS, JavaScript, sof PHP (MVC, frameworksiz), MySQL (PDO). Tashqi kutubxona ishlatilmagan.

## Muhit talablari

- PHP 8.1 yoki yangi (`pdo_mysql`, `fileinfo`, `mbstring` kengaytmalari yoqilgan)
- MySQL 8 yoki MariaDB 10.4+
- Apache (XAMPP/OpenServer) yoki PHP ichki serveri
- Pochta sinovi uchun: Mailpit yoki MailHog (ixtiyoriy)

## O‘rnatish (XAMPP)

1. `takror` papkasini `C:\xampp\htdocs\` ichiga ko‘chiring.
2. XAMPP’da Apache va MySQL’ni ishga tushiring.
3. Bazani yarating:
   ```
   C:\xampp\mysql\bin\mysql -u root < database\schema.sql
   C:\xampp\mysql\bin\mysql -u root < database\seed.sql
   ```
   yoki phpMyAdmin → Import orqali avval `schema.sql`, keyin `seed.sql` fayllarini yuklang.
4. Sozlamalar: `config\config.local.example.php` faylini `config\config.local.php` nomi bilan nusxalang
   va baza login/parolini yozing. XAMPP’da odatda `root` va bo‘sh parol — o‘zgartirish shart emas.
5. Brauzerda oching: `http://localhost/takror/`

Ildiz papkadagi `.htaccess` barcha so‘rovlarni `public/` ga yo‘naltiradi, shuning uchun `config`, `storage`,
`database` papkalari brauzerdan ochilmaydi. Haqiqiy serverda hujjatlar ildizini (DocumentRoot) to‘g‘ridan-to‘g‘ri
`public/` papkasiga qo‘yish tavsiya etiladi.

### Fayl yuklash limiti

MP4 video 20 MB gacha bo‘lgani uchun `php.ini` da quyidagilar kerak (XAMPP: `C:\xampp\php\php.ini`):

```
upload_max_filesize = 21M
post_max_size = 24M
```

Apache `mod_php` bilan ishlasa, `public/.htaccess` buni o‘zi sozlaydi.

## Lokal tarmoqda ishga tushirish (boshqa qurilmadan ochish)

PHP ichki serveri bilan:

```
cd takror
php -d upload_max_filesize=21M -d post_max_size=24M -S 0.0.0.0:8000 -t public public/index.php
```

So‘ng kompyuterning IP manzilini aniqlang (`ipconfig`) va telefon yoki boshqa kompyuterdan
`http://192.168.x.x:8000` manzilini oching. Windows brandmauerida 8000-portga ruxsat bering.

## Pochta (aloqa shakli)

Sinov uchun [Mailpit](https://mailpit.axllent.org/) ni ishga tushiring — u `1025` portda SMTP qabul qiladi,
xatlarni `http://localhost:8025` da ko‘rsatadi. Standart sozlamalar shu portga mo‘ljallangan.
Haqiqiy pochta uchun `config.local.php` dagi `mail` bo‘limini to‘ldiring (`encryption` = `tls` yoki `ssl`).
Pochta ishlamasa ham xabar bazada saqlanadi va admin paneldagi “Xabarlar” sahifasida “pochta xatosi” bilan ko‘rinadi.

## Sinov hisoblari

| Rol | Email | Parol |
|---|---|---|
| Administrator | admin@takror.uz | Admin123! |
| Muharrir | editor@takror.uz | Editor123! |
| O‘quvchi | aziz@takror.uz | Talaba123! |
| O‘quvchi | malika@takror.uz | Talaba123! |

`docs/samples/` papkasida namunaviy fayllar bor: rasm (PNG/JPG), PDF, MP4 video,
hamda rad etilishi kerak bo‘lgan `soxta-rasm.jpg` (ichida PHP kod) va 2 MB dan katta `katta-rasm.png`.

## Zaxira nusxa va tiklash

```
mysqldump -u root --routines takror > zaxira.sql
mysql -u root -e "DROP DATABASE takror; CREATE DATABASE takror CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root takror < zaxira.sql
```

Yuklangan fayllar `storage/uploads/` papkasida — zaxirada uni ham nusxalang.

## Papkalar tuzilmasi

```
public/            yagona kirish nuqtasi (index.php), CSS, JS, robots.txt
app/Core/          yo‘naltiruvchi, PDO ulanish, sessiya, CSRF, validatsiya, fayl yuklash, SMTP, CSV
app/Models/        User, Deck, Word, Exercise, Review (SM-2), Media, Message
app/Controllers/   so‘rovlarni boshqarish
app/Views/         HTML ko‘rinishlar
config/            sozlamalar (config.local.php repozitoriyga kiritilmaydi)
storage/           yuklangan fayllar va loglar (tashqaridan ochilmaydi)
database/          schema.sql, seed.sql
docs/samples/      sinov uchun fayllar
```

## Talablar bo‘yicha qisqa xarita

| Talab | Qayerda |
|---|---|
| 4 ta dinamik bo‘lim | `/words`, `/decks`, `/exercises`, `/reviews` |
| JS: forma tekshiruvi | `data-validate` formalari (`app.js` → `setupValidation`) |
| JS: interaktiv qidiruv/filtr | so‘zlar qidiruvida jonli takliflar, to‘plamlarda darhol filtrlash |
| JS: hisoblash/holat | mashqda har bir baho uchun keyingi interval hisoblanadi, kartochka holati |
| MVC + yo‘naltiruvchi | `public/index.php` → `app/routes.php` → `Router` → kontroller → model → view |
| 3+ bog‘langan jadval | `decks`, `words`, `exercises`, `exercise_items`, `reviews` |
| CRUD (2 obyekt) | so‘zlar va to‘plamlar; tarixi bor so‘z o‘chirilganda arxivlanadi |
| Qidiruv, 2+ filtr, saralash, sahifalash | `/words`, `/decks`, `/reviews` |
| 3 rol | admin, editor (muharrir), user (o‘quvchi) |
| Xavfsizlik | `password_hash`, PDO parametrlari, `htmlspecialchars`, CSRF token, HttpOnly/SameSite cookie, kirish urinishlari cheklovi |
| Fayllar | rasm/PDF/MP4: yuklash, almashtirish, olib tashlash, qidirish (`/media`) |
| Aloqa + pochta | `/contact`, o‘z SMTP mijozimiz (`app/Core/Mailer.php`) |
| CSV eksport | `/words/export`, `/reviews/export` — joriy filtrlar bo‘yicha barcha yozuvlar |
| Asosiy jarayon | `Exercise::answer()` — tranzaksiya, `FOR UPDATE`, takroriy javob rad etiladi |

## Asosiy jarayon qoidalari

- Mashq boshlanganda avval takrorlash muddati kelgan so‘zlar, so‘ng yangi so‘zlar olinadi.
- Muddati kelmagan so‘zlar bo‘lsa, mashq ochilmaydi va keyingi takrorlash sanasi ko‘rsatiladi.
- Foydalanuvchida bir vaqtda faqat bitta faol mashq bo‘ladi; ikkinchisini boshlashga urinish faol mashqqa qaytaradi.
- Har bir savolga faqat bir marta javob qabul qilinadi (bir vaqtda kelgan ikki so‘rovdan bittasi o‘tadi).
- Holatlar: `active` → `finished` (barcha savollarga javob) yoki `abandoned` (to‘xtatildi). Yakunlangan mashqqa javob berib bo‘lmaydi.
- SM-2: “Bilmadim” → ertaga, koeffitsiyent kamayadi; to‘g‘ri javoblarda oraliq 1 → 6 → oraliq × koeffitsiyent kun.
