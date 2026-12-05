# قالب اهرم صنعت

این پوشه به‌تنهایی داخل `wp-content/themes/ahrom-sanat/` قرار می‌گیرد. فایل‌های مرجع و مستندات ریشه مخزن جزو قالب قابل استقرار نیستند.

نسخه ۰.۱.۰ اسکلت classic theme است: `style.css` دارای مشخصات قالب و `index.php` نقطه fallback وردپرس است. تمپلیت‌ها فعلاً محتوای معمول وردپرس را با Loop مشترک نمایش می‌دهند. طراحی نهایی در تسک‌های صفحات تکمیل می‌شود.

`header.php` و `footer.php` چرخه استاندارد سند و hookهای وردپرس را نگه می‌دارند؛ اجزای بصری مشترک در `template-parts/global/` قرار می‌گیرند.

پوشه‌های `assets/css/`، `assets/js/`، `assets/tailwind/`، `assets/fonts/`، `acf-json/` و بخش‌های cards/sections برای تسک‌های بعدی آماده‌اند. بارگذاری assets در وردپرس در تسک ۰۹ و اتصال ACF در تسک مربوط انجام می‌شود.

## ساخت CSS

دستورها را از ریشه مخزن با Node.js 24 اجرا کنید:

```sh
npm ci
npm run build
```

برای بازسازی خودکار هنگام تغییر PHP یا JavaScript، `npm run dev` را اجرا کنید. ورودی `assets/tailwind/input.css` و خروجی فشرده `assets/css/tailwind.css` است. Tailwind 4 با تنظیم CSS-first استفاده می‌شود؛ توکن‌ها در `assets/tailwind/tokens.css` تعریف شده‌اند و فایل config جاوااسکریپتی جدا لازم نیست. راهنمای نام‌ها و استفاده در `docs/design-tokens.md` ریشه مخزن قرار دارد.

اسکن فقط فایل‌های PHP قالب و JavaScript داخل `assets/js` را پوشش می‌دهد؛ HTMLهای مرجع ریشه وارد خروجی نمی‌شوند. نام کلاس‌ها را کامل بنویسید (مثلاً `grid-cols-3`) و در PHP با الحاق رشته نسازید، تا Tailwind بتواند آن‌ها را تشخیص دهد.

خروجی CSS در Git ثبت می‌شود و Actions نیز آن را با `npm ci` و `npm run build` بازسازی می‌کند. هاست فقط فایل CSS نهایی را لازم دارد؛ Node، node_modules و سورس ورودی Tailwind به هاست فرستاده نمی‌شوند. CSS اختصاصی هر بخش در فایل مجزای خودش باقی می‌ماند.

اسکلت در GitHub Actions با PHP lint و نصب، فعال‌سازی و رندر روی وردپرس موقت بررسی شده است. اجرای موفق: https://github.com/MUhammadeMaleki/ahrom-sanat/actions/runs/47535982933

Workflow `theme-validation.yml` پس از تست، فقط فایل‌های قالب را با FTP آپلود می‌کند و قالب فعال سایت اصلی را تغییر نمی‌دهد. اجرای آن دستی است؛ تغییر خود فایل Workflow روی main نیز اجرای تست و آپلود را شروع می‌کند.
