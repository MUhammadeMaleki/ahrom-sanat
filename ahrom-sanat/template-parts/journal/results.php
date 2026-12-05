<?php
/** Native results; the server decides editorial versus filtered geometry. @package AhromSanat */
defined( 'ABSPATH' ) || exit;
$editorial = is_home() && ! is_search() && ! is_category() && ! is_tag() && ! is_date() && ! is_author();
?>
<div class="journal-results innovative-posts-grid<?php echo $editorial ? ' is-editorial-mode' : ''; ?>">
	<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
		<?php get_template_part( 'template-parts/cards/article-card', null, array( 'post_id' => get_the_ID() ) ); ?>
	<?php endwhile; else : ?>
		<div class="empty-filter-msg"><h2><?php echo esc_html( $editorial ? 'هنوز یادداشتی منتشر نشده است.' : 'یادداشتی با این فیلتر یا عبارت جستجو یافت نشد.' ); ?></h2><p><?php echo esc_html( $editorial ? 'پس از انتشار یادداشت‌های فنی، مطالب در این بخش نمایش داده می‌شوند.' : 'عبارت دیگری را جستجو کنید یا همه یادداشت‌ها را ببینید.' ); ?></p><?php if ( ! $editorial ) : ?><a href="<?php echo esc_url( ahrom_sanat_notes_url() ); ?>">مشاهده همه یادداشت‌ها</a><?php endif; ?></div>
	<?php endif; ?>
</div>
<?php the_posts_pagination( array( 'prev_text' => 'قبلی', 'next_text' => 'بعدی' ) ); ?>
