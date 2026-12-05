<?php
/** Journal archive shell. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$categories = ahrom_sanat_journal_categories();
$total = ahrom_sanat_journal_count();
$current_category = is_category() ? get_queried_object_id() : absint( get_query_var( 'cat' ) );
$all_categories = ! $current_category && ! is_tag() && ! is_date() && ! is_author();
?>
<main id="main-content" class="journal-archive" tabindex="-1">
	<section class="blueprint-hero" aria-labelledby="journal-title">
		<svg class="journal-watermark" viewBox="0 0 400 400" fill="none" aria-hidden="true" focusable="false"><polygon points="200,20 356,110 356,290 200,380 44,290 44,110" stroke="currentColor" stroke-opacity=".2" stroke-width="1.5"/><circle cx="200" cy="200" r="95" stroke="currentColor" stroke-opacity=".18"/></svg>
		<div class="journal-container">
			<nav class="journal-breadcrumb" aria-label="مسیر صفحه"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">صفحه اصلی</a><span aria-hidden="true">/</span><span>بلاگ و یادداشت‌های فنی</span></nav>
			<div class="hero-split-box">
				<div class="hero-title-pane">
					<div>
					<span class="archive-badge" lang="en" dir="ltr">ENGINEERING JOURNAL // ARCHIVE</span>
					<h1 id="journal-title">بلاگ تخصصی و <span>یادداشت‌های مهندسی</span></h1>
					<p>یادداشت‌ها و مقالات فنی درباره ماشین‌کاری، فرآیندهای ساخت و کنترل کیفیت؛ برای مرور مطالب، دسته‌بندی موردنظر را انتخاب کنید یا در عنوان‌ها جستجو کنید.</p>
					</div>
				</div>
				<aside class="hero-telemetry-pane" aria-label="آمار انتشار">
					<div>
					<p class="tele-kicker" lang="en" dir="ltr">PUBLICATION INDEX</p>
					<dl class="tele-stats">
						<div><dt>مطلب منتشرشده</dt><dd><?php echo esc_html( ahrom_sanat_journal_number( $total, true ) ); ?></dd></div>
						<div><dt>دسته‌بندی قابل مرور</dt><dd><?php echo esc_html( ahrom_sanat_journal_number( count( $categories ), true ) ); ?></dd></div>
					</dl>
					</div>
					<p class="tele-note">آمار این بخش از نوشته‌های عمومی سایت محاسبه می‌شود. با انتشار یادداشت‌های جدید، فهرست مطالب به‌روز خواهد شد.</p>
				</aside>
			</div>
		</div>
	</section>
	<p id="journal-status" class="journal-status sr-only" role="status" aria-live="polite" aria-atomic="true"></p>
	<section id="journal-catalog" class="archive-catalog-section journal-container" aria-label="فهرست یادداشت‌ها" data-index-url="<?php echo esc_url( ahrom_sanat_notes_url() ); ?>" data-search-url="<?php echo esc_url( home_url( '/' ) ); ?>">
		<div class="attached-filter-dock">
			<nav class="cat-pills" aria-label="دسته‌بندی یادداشت‌ها">
				<a class="cat-btn<?php echo $all_categories ? ' is-active' : ''; ?>" data-category-id="0" data-category-url="<?php echo esc_url( ahrom_sanat_notes_url() ); ?>" href="<?php echo esc_url( ahrom_sanat_journal_filter_url() ); ?>"<?php echo $all_categories ? ' aria-current="page"' : ''; ?>>همه مطالب <span class="count"><?php echo esc_html( ahrom_sanat_journal_number( $total ) ); ?></span></a>
				<?php foreach ( $categories as $category ) : $term = $category['term']; ?>
					<a class="cat-btn<?php echo $current_category === $term->term_id ? ' is-active' : ''; ?>" data-category-id="<?php echo (int) $term->term_id; ?>" data-category-url="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>" href="<?php echo esc_url( ahrom_sanat_journal_filter_url( $term->term_id ) ); ?>"<?php echo $current_category === $term->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $term->name ); ?> <span class="count"><?php echo esc_html( ahrom_sanat_journal_number( $category['count'] ) ); ?></span></a>
				<?php endforeach; ?>
			</nav>
			<form class="journal-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="post_type" value="post"><input type="hidden" name="journal_search" value="1">
				<?php if ( $current_category ) : ?><input type="hidden" name="cat" value="<?php echo esc_attr( $current_category ); ?>"><?php endif; ?>
				<label for="journal-search" class="sr-only">جستجو در عنوان یادداشت‌ها</label>
				<input id="journal-search" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="جستجو در عنوان مقالات…" maxlength="200">
				<button type="submit" aria-label="جستجو در عنوان یادداشت‌ها"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg></button>
			</form>
		</div>
		<div class="journal-response" tabindex="-1" data-result-count="<?php echo (int) $GLOBALS['wp_query']->found_posts; ?>" data-result-message="<?php echo esc_attr( sprintf( '%s یادداشت؛ صفحه %s از %s', ahrom_sanat_journal_number( $GLOBALS['wp_query']->found_posts ), ahrom_sanat_journal_number( max( 1, (int) get_query_var( 'paged' ) ) ), ahrom_sanat_journal_number( max( 1, (int) $GLOBALS['wp_query']->max_num_pages ) ) ) ); ?>">
		<?php if ( is_search() || is_category() || is_tag() || is_date() || is_author() ) : ?>
			<p class="journal-query-context"><?php echo esc_html( is_search() ? sprintf( 'نتایج جستجو برای «%s»', get_search_query( false ) ) : wp_strip_all_tags( get_the_archive_title() ) ); ?></p>
		<?php endif; ?>
		<?php get_template_part( 'template-parts/journal/results' ); ?>
		</div>
	</section>
</main>
