# توکن‌های طراحی اهرم صنعت

مرجع اصلی مقادیر `ahrom-sanat/assets/tailwind/tokens.css` است که از ورودی Tailwind وارد و در `assets/css/tailwind.css` کامپایل می‌شود. بخش `@theme static` متغیرها را حتی پیش از استفاده در تمپلیت‌ها در خروجی حفظ می‌کند. فایل سورس Tailwind مستقیماً enqueue نمی‌شود.

رنگ‌های نمونه‌ها بدون تغییر منتقل شده‌اند: `petrol`، `petrol-dark`، `bg`، `bg-alt`، `surface`، `ink`، `ink-soft`، `muted`، `line`، `line-strong` و پس‌زمینه نیمه‌شفاف هدر. کلاس‌های متناظر مانند `bg-petrol`، `text-ink` و `border-line-strong` در دسترس‌اند. aliasهایی مانند `--accent` و `--bg` به همان متغیرهای اصلی ارجاع می‌دهند تا CSS تخصصی بخش‌ها رنگ تکراری تعریف نکند.

فونت پیش‌فرض انجمن و فونت کدها monospace است. اندازه‌های fluid هیرو و تیتر سکشن عین مقادیر مرجع به rem تبدیل شده‌اند. بدنه به ۱۶px و label معمول به ۱۴px تنظیم شده تا خوانایی حفظ شود؛ `text-meta` با ۱۲px فقط برای اطلاعات فرعی است. نسخه Variable انجمن مکس در تسک ۰۸ اضافه شده و با خانواده `Anjoman` بارگذاری می‌شود؛ جزئیات در `docs/fonts.md` است.

واحد فاصله‌گذاری ۴px است؛ فاصله‌های ۸، ۱۲، ۱۶، ۲۰، ۲۴، ۲۸، ۳۲، ۴۰، ۶۰ و ۸۰px با utilityهای Tailwind قابل بیان‌اند. عرض `max-w-site` برابر ۱۲۸۰px و gutter دسکتاپ ۳۲px مطابق نمونه است؛ gutter موبایل ۲۰px برای عرض‌های کوچک در نظر گرفته شده است. این متغیرها فقط مقدار را تعریف می‌کنند و استایل خودکار container نمی‌سازند.

breakpointهای پیش‌فرض Tailwind حذف شده‌اند. از `tablet:` برای ۷۰۰px و بیشتر و `desktop:` برای ۱۰۲۴px و بیشتر استفاده کنید؛ برای بازسازی شرط‌های max-width نمونه‌ها `max-tablet:` و `max-desktop:` وجود دارد. نام‌های `sm:` و `md:` و `lg:` در این پروژه تعریف نشده‌اند. همه breakpointها برای ترتیب درست variantها از واحد rem استفاده می‌کنند.

سایه‌های `shadow-menu`، `shadow-media`، `shadow-plaque` و `shadow-department` از نمونه صفحه اصلی استخراج شده‌اند. ارتفاع هدر، z-index و زمان حرکت UI نیز متغیر مشترک دارند.

برش‌ها به‌صورت متغیرهای `--clip-*` تعریف شده‌اند. به‌عنوان نمونه در CSS بخش بنویسید:

```css
.hero-media { clip-path: var(--clip-cnmg); }
.department { clip-path: var(--clip-department); }
.department.is-reversed { clip-path: var(--clip-department-reverse); }
```

برای utility معادل می‌توان از `[clip-path:var(--clip-cnmg)]` استفاده کرد. جهت گوشه‌ها فیزیکی و مطابق طرح مرجع است و با RTL خودکار معکوس نمی‌شود. قاب مقاله، پروژه، CTA، کارت پروژه و دکمه‌ها هرکدام توکن مستقل دارند؛ یک polygon عمومی جایگزین همه طرح‌ها نشده است. طراحی و رفتار دکمه‌ها و سکشن‌ها در تسک‌های مربوط تکمیل می‌شود.

مبنای اتصال توکن‌ها به Tailwind: [مستندات رسمی Theme variables](https://tailwindcss.com/docs/theme).
