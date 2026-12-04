# HERA — راهنمای راه‌اندازی آزمایشی در ویندوز

**توجه:** این نسخه آزمایشی است و برای ثبت معامله واقعی یا ارسال صورتحساب مالیاتی مناسب نیست.

## ابزار لازم

- Laragon Full (PHP 8.2 به بالا و MySQL)
- Composer 2 (اگر نسخه نصب‌شده Laragon آن را نداشته باشد)
- برای اولین اجرا Node.js لازم نیست؛ فایل‌های آماده رابط کاربری داخل بسته هستند

## مراحل

1. ZIP را Extract کن، مسیر ساده‌ای مانند `C:\HERA\hera-gold-gallery` انتخاب کن.
2. Laragon را اجرا کن و `Start All` را بزن (MySQL باید روشن شود).
3. از منوی Laragon بخش Database (در صورت وجود HeidiSQL) را باز کن و در MySQL یک پایگاه داده خالی به نام `hera_test` با UTF8MB4 بساز.
4. داخل پوشه پروژه، ترمینال Laragon را باز کن.
5. فایل `.env.example` را کپی کن و نامش را `.env` بگذار.
6. در `.env`، این تنظیمات را با نام کاربری و رمز MySQL خودت تنظیم کن:

```ini
APP_NAME=HERA
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hera_test
DB_USERNAME=root
DB_PASSWORD=
GOLD_RETAIL_UI=true
```

7. در همان ترمینال دستورها را به ترتیب اجرا کن:

```bat
php -v
composer --version
composer install
php artisan key:generate
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8000
```

8. در مرورگر باز کن: `http://127.0.0.1:8000` و بخش طلا `http://127.0.0.1:8000/gold`

**ورود تست:** پس از اجرای seed، در محیط محلی آزمایشی می‌توان از حساب نمایشی `admin@example.com` با رمز `password` استفاده کرد؛ این رمز برای اینترنت امن نیست.

**اگر خطایی رخ داد:** عکس کامل خطای ترمینال یا مرورگر را بفرست؛ دستورات بعدی به نوع خطا بستگی دارد.

**یادداشت درباره نسخه سبک:** فقط سه فایل تصویری مربوط به یک تصویر پس‌زمینه سنگین با نسخه کم‌حجم‌تر جایگزین شده‌اند؛ کدهای PHP/JS، Migrationها، تست‌ها و تنظیمات اصلی پروژه از بسته اصلی دست‌نخورده منتقل شده‌اند.
