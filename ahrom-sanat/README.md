# قالب اهرم صنعت

این پوشه به‌تنهایی داخل `wp-content/themes/ahrom-sanat/` قرار می‌گیرد. فایل‌های مرجع و مستندات ریشه مخزن جزو قالب قابل استقرار نیستند.

نسخه ۰.۱.۰ اسکلت classic theme است: `style.css` دارای مشخصات قالب و `index.php` نقطه fallback وردپرس است. تمپلیت‌ها فعلاً محتوای معمول وردپرس را با Loop مشترک نمایش می‌دهند. طراحی نهایی در تسک‌های صفحات تکمیل می‌شود.

`header.php` و `footer.php` چرخه استاندارد سند و hookهای وردپرس را نگه می‌دارند؛ اجزای بصری مشترک در `template-parts/global/` قرار می‌گیرند.

پوشه‌های `assets/css/`، `assets/js/`، `assets/tailwind/`، `assets/fonts/`، `acf-json/` و بخش‌های cards/sections برای تسک‌های بعدی آماده‌اند. این نسخه هنوز assets یا ACF را بارگذاری نمی‌کند.

اسکلت در GitHub Actions با PHP lint و نصب، فعال‌سازی و رندر روی وردپرس موقت بررسی شده است. اجرای موفق: https://github.com/MUhammadeMaleki/ahrom-sanat/actions/runs/47535982933

Workflow `theme-validation.yml` پس از تست، فقط فایل‌های قالب را با FTP آپلود می‌کند و قالب فعال سایت اصلی را تغییر نمی‌دهد. اجرای آن دستی است؛ تغییر خود فایل Workflow روی main نیز اجرای تست و آپلود را شروع می‌کند.
