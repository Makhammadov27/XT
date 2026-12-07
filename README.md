# Takror — xorijiy til lug‘ati va takrorlash tizimi



## Sinov hisoblari

| Rol | Email | Parol |
|---|---|---|
| Administrator | admin@takror.uz | Admin123! |
| Muharrir | editor@takror.uz | Editor123! |
| O‘quvchi | aziz@takror.uz | Talaba123! |
| O‘quvchi | malika@takror.uz | Talaba123! |

`docs/samples/` papkasida namunaviy fayllar bor: rasm (PNG/JPG), PDF, MP4 video,
hamda rad etilishi kerak bo‘lgan `soxta-rasm.jpg` (ichida PHP kod) va 2 MB dan katta `katta-rasm.png`.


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

## Asosiy jarayon qoidalari

- Mashq boshlanganda avval takrorlash muddati kelgan so‘zlar, so‘ng yangi so‘zlar olinadi.
- Muddati kelmagan so‘zlar bo‘lsa, mashq ochilmaydi va keyingi takrorlash sanasi ko‘rsatiladi.
- Foydalanuvchida bir vaqtda faqat bitta faol mashq bo‘ladi; ikkinchisini boshlashga urinish faol mashqqa qaytaradi.
- Har bir savolga faqat bir marta javob qabul qilinadi (bir vaqtda kelgan ikki so‘rovdan bittasi o‘tadi).
- Holatlar: `active` → `finished` (barcha savollarga javob) yoki `abandoned` (to‘xtatildi). Yakunlangan mashqqa javob berib bo‘lmaydi.
- SM-2: “Bilmadim” → ertaga, koeffitsiyent kamayadi; to‘g‘ri javoblarda oraliq 1 → 6 → oraliq × koeffitsiyent kun.
