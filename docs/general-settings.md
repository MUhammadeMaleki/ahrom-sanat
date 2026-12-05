# تنظیمات عمومی مجموعه

گروه `group_ahrom_general_settings` در ACF Local JSON تعریف شده و هشت فیلد دارد: `site_name`، `site_phone`، `site_mobile`، `site_email`، `site_address`، `site_hours`، `site_copyright` و `site_footer_intro` (افزوده‌شده در تسک ۱۹). مقدارهای تماس مطابق PRD است؛ ساعات پاسخگویی تا دریافت مقدار واقعی خالی می‌ماند. متن معرفی فوتر از تنظیمات مشترک قابل ویرایش است و پیش‌فرض آن ادعای فنی یا ظرفیت ساختگی ندارد.

با ACF Pro صفحه «اهرم صنعت — تنظیمات عمومی» با slug برابر `ahrom-sanat-settings` روی `acf/init` ثبت می‌شود. در نبود Pro، فرم استاندارد Settings API وردپرس با همین عنوان و slug ارائه می‌شود. فقط نقش دارای `manage_options` دسترسی دارد؛ ذخیره فرم بومی از `options.php` و nonce استاندارد وردپرس استفاده می‌کند.

هر دو رابط داده را در کلیدهای `options_site_*` در جدول options نگه می‌دارند. از helper زیر برای خواندن داده در اجزای بعدی استفاده کنید:

```php
echo esc_html( ahrom_sanat_get_setting( 'site_name' ) );
```

helper نام فیلد را whitelist می‌کند، مقدار را به متن پاک‌سازی‌شده تبدیل و برای مقدار خالی/نامعتبر از پیش‌فرض استفاده می‌کند. خروجی برای HTML escape نشده تا بتوان آن را در contextهای مختلف استفاده کرد؛ هنگام نمایش از `esc_html`، `esc_attr` یا `esc_url` متناسب با محل استفاده کمک بگیرید. مقدار ساعات خالی را به‌صورت بلوک خالی نمایش ندهید. شماره‌ها به ارقام ASCII تبدیل می‌شوند؛ ایمیل نامعتبر و مقدار آرایه‌ای پذیرفته نمی‌شود.

تغییر از فرم بومی به ACF Pro نیاز به مهاجرت مقادیر ندارد؛ هنگام ذخیره در Pro، ACF referenceهای فیلد خودش را ثبت می‌کند. API عمومی برای نوشتن این تنظیمات در این تسک ایجاد نشده و `show_in_rest` خاموش است. انتشار اطلاعات در هدر، فوتر و صفحه تماس در تسک‌های اجزای مربوط انجام خواهد شد.

این تسک روی هاست داده‌ای را بازنویسی نمی‌کند؛ پیش‌فرض‌ها فقط هنگام خواندن اعمال می‌شوند. تست CI مقدارهای آزمایشی را فقط در وردپرس موقت می‌نویسد و حالت بدون افزونه، ACF رایگان، دسترسی فرم و سازگاری ذخیره را بررسی می‌کند. رابط واقعی ACF Pro به لایسنس و نصب آن وابسته است و در CI نسخه رایگان آزمایش می‌شود.

مرجع‌ها: [ACF Options Page](https://www.advancedcustomfields.com/resources/acf_add_options_page/)، [داده‌های options در ACF](https://www.advancedcustomfields.com/resources/get-values-from-an-options-page/) و [WordPress Settings API](https://developer.wordpress.org/reference/functions/register_setting/).
