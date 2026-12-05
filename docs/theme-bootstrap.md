# هسته قالب و بارگذاری فایل‌ها

`functions.php` فقط bootstrap است؛ `inc/setup.php` تنظیمات قالب را روی `after_setup_theme` و `inc/assets.php` بارگذاری فایل‌ها را روی `wp_enqueue_scripts` انجام می‌دهند.

پشتیبانی‌های ثبت‌شده شامل title-tag، post-thumbnails، responsive-embeds، automatic-feed-links و HTML5 است. جایگاه‌های منو `primary` و `footer` هستند؛ نمایش بصری آن‌ها در تسک‌های ۱۸ و ۱۹ پیاده می‌شود. اندازه‌های تصویر `ahrom-card` با سقف ۸۰۰×۶۰۰، `ahrom-feature` با سقف ۱۶۰۰×۱۲۰۰ و `ahrom-banner` با سقف ۱۹۲۰×۱۰۸۰ تعریف شده‌اند. برش سخت انجام نمی‌شود تا قاب هندسی و تصویر اصلی مستقل بمانند. اندازه‌ها برای آپلودهای جدید اعمال می‌شوند؛ تصاویر قدیمی نیازمند regenerate جداگانه‌اند.

فایل‌های سراسری به ترتیب Tailwind، فونت و base بارگذاری می‌شوند؛ header-footer.css و navigation.js پس از اضافه‌شدن فایل‌ها خودکار بارگذاری خواهند شد. CSS اختصاصی هر صفحه به base وابسته است. تغییر زمان فایل، نسخه URL را عوض می‌کند تا cache قدیمی باقی نماند. JavaScriptها بدون وابستگی اجباری به jQuery در footer قرار می‌گیرند.

نام زمینه‌ها و فایل‌های CSS به‌ترتیب `home`، `archive-blog`، `single-blog`، `single-project`، `single-service` و `contact` است. اسکریپت آرشیو `blog-filter.js`، پروژه `single-project.js` و تماس `contact-page.js` است. فایل‌های ساخته‌نشده enqueue نمی‌شوند و در مراحل صفحات اضافه خواهند شد.

صفحه اصلی نسبت به صفحه نوشته‌ها اولویت دارد؛ آرشیوهای استاندارد یادداشت و جستجوی محدود به post زمینه بلاگ می‌گیرند. آرشیو پست‌تایپ سفارشی و صفحات عمومی زمینه بلاگ نمی‌گیرند. تماس از slug `contact` یا انتخاب تمپلیت `page-contact.php` شناسایی می‌شود. این تنظیمات، پست‌تایپ‌ها یا داده ACF را ایجاد نمی‌کند؛ آن‌ها در تسک‌های بعدی اضافه می‌شوند.

`tests/wp-theme-bootstrap.php` فقط روی وردپرس موقت Actions اجرا می‌شود و قابلیت‌ها، منوها، اندازه تصاویر، ۱۰ حالت بارگذاری شرطی، نسخه cache، footer بودن اسکریپت‌ها و نبود درخواست فایل ناموجود را بررسی می‌کند. فایل‌های fixture در نصب موقت ساخته و در پایان حذف می‌شوند و وارد استقرار نمی‌شوند.

مراجع API: [Theme support](https://developer.wordpress.org/reference/functions/add_theme_support/)، [Styles](https://developer.wordpress.org/reference/functions/wp_enqueue_style/) و [Scripts](https://developer.wordpress.org/reference/functions/wp_enqueue_script/).
