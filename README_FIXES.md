# Pravachibot fixes

## Tuzatilganlar
- `systems/force_sub.php` dagi `getForceSubConfig()` bugi tuzatildi
- `saveForceSubConfig()` endi `LOCK_EX` bilan yozadi
- `systems/users.php` dagi `assignCourseToUser()` endi eski kurslarni o'chirmaydi
- `systems/users.php` dagi `removeCourseFromUser()` endi barcha kurslarni emas, faqat tanlangan kursni o'chiradi
- `.env` arxivdan olib tashlandi, o'rniga `.env.example` qo'shildi
- `logs/bot.log` tozalandi
- `storage/backups/*.sql.gz` arxivdan olib tashlandi
- `.gitignore` qo'shildi

## Muhim
Deploydan oldin `.env.example` faylni `.env` qilib, haqiqiy qiymatlarni kiriting.
Bot token, DB parol va backup secretni yangilang.
