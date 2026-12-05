# گردش کار Git

- مخزن اصلی: `https://github.com/MUhammadeMaleki/ahrom-sanat.git`
- `main`: نسخه پایدار و قابل استقرار.
- `feat/<name>`: توسعه قابلیت‌های جدید؛ پس از بررسی به `main` ادغام می‌شود.
- `fix/<name>`: اصلاح خطاهای محدود.
- فایل‌های PRD، Tech Design، Sprint و HTMLهای نمونه به‌عنوان منابع پروژه در Git نگهداری می‌شوند و حذف یا Deploy نمی‌شوند.
- Secretهای FTP فقط در GitHub Actions Repository Secrets قرار می‌گیرند و هرگز commit نمی‌شوند.
- Workflow آزمایشی FTP تا زمان جایگزینی با Deployment نهایی دستی باقی می‌ماند.

