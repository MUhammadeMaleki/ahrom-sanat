# نقشه تمپلیت‌ها و اجزای قالب

| تجربه | فایل مرجع | تمپلیت وردپرس | CSS/JS صفحه | بخش‌های اصلی |
|---|---|---|---|---|
| صفحه اصلی | `home-day-petrol-preview-v2_4.html` | `front-page.php` | `home.css` | hero، metrics، about، departments، projects، workflow، photo CTA |
| آرشیو یادداشت | `blog-archive-v2 (1).html` | `home.php` و `archive.php` | `archive-blog.css`، `blog-filter.js` | archive header، filters، search، post grid، pagination |
| تک‌یادداشت | `single-blog-post-v6.html` | `single.php` | `single-blog.css` | article header، optional media، content، attachment، CTA، related |
| تک‌پروژه | `single-project-page.html` | `single-project.php` | `single-project.css`، `single-project.js` | intro/video، gallery/specs، narratives، timeline، comparison، outcomes |
| تماس | `contact-page-v4_4.html` | `page-contact.php` | `contact.css`، `contact-page.js` | hero/collage، contact strip، form، partners، map، FAQ |
| تک‌خدمت | `service-laser-day-petrol-preview.html` | `single-service.php` | `single-service.css` | skeleton، conditional sections، incomplete-content state |

## اجزای مشترک

- `template-parts/global/site-header.php`
- `template-parts/global/site-footer.php`
- `template-parts/global/slot-divider.php`
- `template-parts/cards/post-card.php`
- `template-parts/cards/project-card.php`
- `template-parts/cards/partner-logo-tile.php`
- اجزای پایه: geometric button، section heading، inset media frame، technical badge، photo CTA و empty state.

## قواعد بارگذاری

`base.css` و `header-footer.css` سراسری‌اند؛ asset هر صفحه فقط روی همان template enqueue می‌شود. داده‌ها از ACF با fallback و guard دریافت می‌شوند. هدر، فوتر و کارت‌ها نباید میان تمپلیت‌ها کپی شوند.

