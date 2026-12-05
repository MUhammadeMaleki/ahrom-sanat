# مدل داده پرونده پروژه

گروه `group_ahrom_project` در Local JSON فقط به پست‌تایپ `project` متصل می‌شود. این پست‌تایپ در تسک ۱۰ ثبت شده است؛ جزئیات مسیرها و راه‌اندازی در [مدل محتوا](content-types.md) آمده است. هیچ پروژه نمونه‌ای روی سایت اصلی ایجاد نمی‌شود.

نام ۱۶ فیلد با Tech Design یکسان است:

- مشخصات متنی: `project_code`، `project_category_label`، `project_material`، `project_tolerance`، `project_duration`، `project_quantity`، `project_qc_cert` و `project_status`.
- `project_gallery`: Gallery مرتب، با خروجی آرایه attachment ID و بدون حداقل اجباری؛ به ACF Pro نیاز دارد.
- `project_video_url`: URL مستقیم فایل ویدئوی فرآیند؛ `project_video_poster`: تصویر اختیاری ویدئو با خروجی ID.
- `project_input_narrative` و `project_output_narrative`: ویرایشگر غنی برای روایت ورودی و خروجی.
- `project_before_img` و `project_after_img`: دو تصویر مستقل با خروجی ID.
- `project_outcomes`: Repeater با حداکثر سه ردیف مطابق PRD؛ هر ردیف شامل `value` متنی و `label` متنی است. به ACF Pro نیاز دارد.

مقدارهای عددی مثل تلرانس و دستاورد عمداً text هستند تا واحد، علامت ± و ارقام فارسی حفظ شوند. هیچ ادعای فنی، عدد یا تصویر نمونه به‌عنوان داده واقعی پیش‌فرض نشده است. عنوان اصلی، خلاصه معرفی و تصویر شاخص از قابلیت‌های معمول وردپرس خوانده خواهند شد.

تمام فیلدها اختیاری‌اند و پوستر تنها با وجود URL ویدئو در فرم نمایش داده می‌شود. در تسک‌های ۳۲ تا ۳۴، گالری خالی نباید قاب خالی بسازد، ویدئوی بدون URL نباید player بسازد و مقایسه فقط با وجود هر دو تصویر فعال می‌شود. ردیف دستاورد خالی باید هنگام رندر حذف شود. متن غنی با `wp_kses_post` و متن ساده با `esc_html` نمایش داده می‌شود؛ URLها و attachmentها هنگام مصرف بررسی می‌شوند.

برای ورود اولیه با ACF از field key مثل `field_ahrom_project_code` استفاده کنید تا reference ثبت شود. `get_field('project_gallery', $id)` آرایه ID و `get_field('project_outcomes', $id)` آرایه‌ای از ردیف‌های value/label می‌دهد. گروه `show_in_rest` دارد؛ ورود محتوای واقعی از REST پس از ثبت پست‌تایپ و فعال‌بودن ACF مربوط انجام می‌شود.

ساختار Gallery و Repeater مطابق سند حفظ شده و با شبیه‌سازی محدود جایگزین نشده است. CI رایگان، فیلدهای استاندارد و REST را تست می‌کند؛ اگر Pro در محیط تست حاضر باشد، تست ذخیره و ترتیب گالری و ردیف‌های Repeater نیز اجرا می‌شود. نبود Pro باید به‌عنوان محدودیت تست ثبت شود، نه موفقیت تست این دو نوع فیلد.

در تسک ۲۴ دو فیلد متنی اختیاری `project_card_metric_label` و `project_card_metric_value` به انتهای مدل اضافه شد تا شاخص کارت منتخب برای پروژه‌های متفاوت (مثلاً سختی سطح) قابل تعیین باشد. ۱۶ فیلد قبلی و کلیدهایشان دست‌نخورده‌اند؛ مدل اکنون ۱۸ فیلد دارد. اولویت شاخص و fallbackها در `home-projects.md` مستند است.

در اجرای تسک ۱۵، کاربر نصب و فعال‌سازی ACF Pro روی هاست را تأیید کرد. در راه‌اندازی عملی پس از تسک ۲۲، ذخیره/GET گالری مرتب، دستاوردها، مقدار صفر و کاهش ردیف‌ها روی پیش‌نویس موقت با Pro واقعی تأیید شد؛ جزئیات در `live-setup-through-22.md` است. CI همچنان رایگان است؛ تست رابط مدیریت و رندر نهایی گالری در مراحل مربوط باقی است.

مراجع: [ACF Gallery](https://www.advancedcustomfields.com/resources/gallery/) و [ACF Repeater](https://www.advancedcustomfields.com/resources/repeater/).
