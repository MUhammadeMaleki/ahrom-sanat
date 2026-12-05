# اجزای بصری مشترک

تسک ۲۰، primitiveهای قابل استفاده مجدد را فراهم می‌کند، نه صفحه یا محتوای تازه. CSS مشترک `assets/css/components.css` بعد از base و قبل از CSS هدر/صفحات بارگذاری می‌شود. رنگ‌ها، فونت و برش‌ها از توکن‌های مرجع می‌آیند؛ کلاس‌ها پیشوند `as-` دارند و با utilityهای Tailwind قابل ترکیب‌اند. CTA هدر نیز از دکمه مشترک استفاده می‌کند.

## قرارداد استفاده

هر جزء با `get_template_part( $path, null, $args )` فراخوانی می‌شود. مسیرهای زیر نسبت به ریشه قالب‌اند:

- `template-parts/global/button`: متن الزامی `label` و مقصد `url`؛ برای دکمه بومی `as => button` با `type` محدود به button/submit/reset. `variant` یکی از primary (پیش‌فرض)، outline یا wire؛ `size => compact` برای هدر. `arrow` تزئینی است. `disabled` لینک را بدون href و خارج از ترتیب Tab، و دکمه را با disabled بومی می‌سازد. `target => _blank` همراه noopener/noreferrer است. `class` پاک‌سازی می‌شود؛ `aria_label` اختیاری باید متن قابل مشاهده را نیز شامل شود.
- `template-parts/global/section-heading`: `title` الزامی، `level` یکی از h2/h3/h4 (پیش‌فرض h2)، `kicker`، `highlight` انتهای عنوان، `description` و `id` اختیاری. ترتیب صحیح سطح تیتر در صفحه مسئولیت مصرف‌کننده است.
- `template-parts/global/slot-divider`: جداکننده CAD کاملاً تزئینی با سه شیار، خط و `code` اختیاری LTR؛ کل آن aria-hidden است. اطلاعات ضروری را فقط در این جزء قرار ندهید.
- `template-parts/global/media-frame`: `image_id` باید پیوست تصویری واقعی وردپرس باشد. `shape` یکی از about، cnmg، department، department-reverse، project-card، article، project یا cta است؛ پیش‌فرض about. `ratio` یکی از landscape (16/10)، square، portrait یا wide است. `size` پیش‌فرض ahrom-feature، `loading` پیش‌فرض lazy (یا eager برای تصویر ضروری بالای صفحه)، `alt` اختیاری جایگزین alt کتابخانه و `caption` متن ساده است. تصویر از API بومی وردپرس با srcset/sizes ساخته می‌شود؛ کپشن بیرون قاب برش‌خورده قرار دارد.
- `template-parts/cards/base-card`: `title` الزامی، `level` پیش‌فرض h3 و محدود به h2/h3/h4؛ `eyebrow`، `excerpt`، `image_id`، `url` و `action_label` اختیاری. `meta` آرایه‌ای از جفت‌های label/value است؛ ردیف ناقص حذف می‌شود و صفر معتبر می‌ماند. برچسب پیش‌فرض اقدام «مشاهده جزئیات» است. قالب تخصصی کارت یادداشت/پروژه در تسک‌های مربوط ساخته می‌شود.

تمام متن‌ها plain text و escape‌شده‌اند؛ HTML ورودی تفسیر نمی‌شود. تنها HTML تصویر، خروجی امن API وردپرس است. ورودی نامعتبر به مقدار مجاز پیش‌فرض برمی‌گردد؛ عنوان/مقصد ضروری خالی، URL ناامن یا پیوست حذف‌شده خروجی خالی می‌دهد. نبود تصویر، metadata یا لینک نباید ظرف خالی بسازد. این اجزا کوئری محتوا یا وابستگی به ACF ندارند.

## رفتار و کنترل کیفیت

برای تصویر مهم بالای صفحه، media-frame علاوه بر `loading => eager`، آرگومان `fetchpriority` (high/low/auto) و `sizes` متنی اختیاری می‌پذیرد. مقدارهای دیگر و استفاده‌های موجود تغییری نمی‌کنند.

حالت hover/focus، حلقه فوکوس داخل دکمه برش‌خورده، عملکرد بومی کیبورد، حداقل ارتفاع ۴۴ پیکسل کنترل‌ها، RTL، متن طولانی و کاهش حرکت در CSS پوشش داده می‌شوند. صفحه آزمایش فقط در وردپرس موقت CI ساخته می‌شود؛ نه صفحه‌ای در سایت اصلی ایجاد می‌کند، نه داده یا تصویر نمایشی به هاست می‌فرستد.

`tests/wp-components.php` قرارداد PHP، escaping، حالت خالی و تصویر بومی را بدون ACF بررسی می‌کند. `tests/components-browser.cjs` رنگ/برش‌ها، کیبورد، hover/focus، هشت قاب متفاوت، کارت ناقص، عرض‌های ۳۲۰ تا ۱۴۴۰، reduced-motion و حالت بدون JavaScript را بررسی و اسکرین‌شات تولید می‌کند. تصویر راه‌راه صرفاً fixture مصنوعی CI است، نه تصویر نهایی کارفرما.

تست‌های PHP/وردپرس و مرورگر در [اجرای 47554589782](https://github.com/MUhammadeMaleki/ahrom-sanat/actions/runs/47554589782) موفق شدند. اسکرین‌شات‌های دسکتاپ و موبایل بازبینی شدند؛ ثبت تصویر پس از decode منبع responsive و نمایش قاب‌های برش‌خورده انجام می‌شود تا لایه‌های خارج از دید Chromium از تصویر تمام‌صفحه حذف نشوند. تست‌های رگرسیون هدر و فوتر نیز موفق‌اند.
