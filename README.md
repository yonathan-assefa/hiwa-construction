# Hiwa Construction website (cPanel / PHP)

1. cPanel > File Manager: upload everything into `public_html` (turn on "show hidden files"). Choose PHP 8.
2. Edit `setup-key.php` and replace CHANGE-ME with a secret phrase.
3. Turn on SSL, open `https://yourdomain/admin.html`, create the admin account.

No database to create: it is made automatically in `data/`. Back up `data/` and `uploads/`.
Forgot the password: delete the row in the `admin` table, or delete `data/site.sqlite` (this also resets all projects).
Fixed photos: `images/1.jpg` to `6.jpg`. Logo: upload it in the admin page.
Before launch, remove the `noindex` line in `index.html`.

---
# hiwa-construction
