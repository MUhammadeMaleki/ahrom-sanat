<?php
/** Progressive, server-validated inquiry form; no recipient address in public markup. */
defined( 'ABSPATH' ) || exit;
$page_id = get_the_ID();
if ( ! ahrom_sanat_inquiry_page( $page_id ) ) { return; }
$group = function_exists( 'get_field' ) ? get_field( 'contact_form', $page_id ) : array(); $group = is_array( $group ) ? $group : array();
$copy = array(); foreach ( array( 'eyebrow', 'title', 'description', 'panel_eyebrow', 'panel_title', 'panel_description', 'submit_label' ) as $key ) { $copy[$key] = trim( wp_strip_all_tags( ahrom_sanat_component_text( $group[$key] ?? '' ) ) ); }
$copy['title'] = $copy['title'] ?: __( 'فرم ارسال درخواست و پیام', 'ahrom-sanat' ); $copy['description'] = $copy['description'] ?: __( 'مشخصات خود و شرح درخواست را وارد کنید.', 'ahrom-sanat' ); $copy['submit_label'] = $copy['submit_label'] ?: __( 'ارسال درخواست', 'ahrom-sanat' );
$image = ahrom_sanat_contact_image_id( $group['image'] ?? 0 ); $ready = (bool) ahrom_sanat_inquiry_recipient(); $visitor = ahrom_sanat_inquiry_visitor();
$flash = ahrom_sanat_inquiry_flash(); $values = $flash['values'] ?? array(); $result = $flash['result'] ?? array(); $errors = $result['errors'] ?? array();
$fields = array( 'full_name' => array( 'نام و نام خانوادگی', 'text', 100, true, 'name' ), 'company' => array( 'نام شرکت یا مجموعه', 'text', 150, false, 'organization' ), 'phone' => array( 'شماره تماس', 'tel', 40, true, 'tel' ), 'email' => array( 'ایمیل', 'email', 254, false, 'email' ), 'message' => array( 'شرح درخواست یا پیام', 'textarea', 5000, true, '' ) );
$action = add_query_arg( array( 'action' => 'ahrom_inquiry_submit', 'page_id' => $page_id ), admin_url( 'admin-post.php' ) );
?>
<section id="contact-form" class="form-studio-section" aria-labelledby="contact-inquiry-title">
	<div class="contact-container"><div class="studio-split-card<?php echo $image ? '' : ' is-form-only'; ?>">
		<?php if ( $image ) : ?>
			<div class="studio-visual-pane">
				<?php echo wp_get_attachment_image( $image, 'ahrom-feature', false, array( 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) calc(100vw - 40px), (max-width: 1024px) calc(100vw - 64px), 540px' ) ); ?>
				<?php if ( $copy['panel_eyebrow'] || $copy['eyebrow'] ) : ?><span class="studio-top-tag"><?php echo esc_html( $copy['panel_eyebrow'] ?: $copy['eyebrow'] ); ?></span><?php endif; ?>
				<?php if ( $copy['panel_title'] || $copy['panel_description'] ) : ?><div class="studio-bottom-quote"><?php if ( $copy['panel_title'] ) : ?><p class="studio-panel-title"><?php echo esc_html( $copy['panel_title'] ); ?></p><?php endif; ?><?php if ( $copy['panel_description'] ) : ?><p><?php echo esc_html( $copy['panel_description'] ); ?></p><?php endif; ?></div><?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="studio-form-pane">
			<?php if ( $copy['eyebrow'] ) : ?><p class="contact-form-kicker"><?php echo esc_html( $copy['eyebrow'] ); ?></p><?php endif; ?>
			<h2 id="contact-inquiry-title"><?php echo esc_html( $copy['title'] ); ?></h2><p class="form-lead"><?php echo esc_html( $copy['description'] ); ?></p>
			<?php if ( ! $ready ) : ?><p class="inquiry-unavailable" role="status"><?php esc_html_e( 'دریافت درخواست از طریق فرم فعلاً فعال نیست. از شماره‌های تماس بالا استفاده کنید.', 'ahrom-sanat' ); ?></p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( $action ); ?>" enctype="multipart/form-data" data-inquiry-form data-endpoint="<?php echo esc_url( rest_url( 'ahrom-sanat/v1/inquiries' ) ); ?>" data-token-endpoint="<?php echo esc_url( rest_url( 'ahrom-sanat/v1/inquiry-token' ) ); ?>" data-file-limit="<?php echo (int) ahrom_sanat_inquiry_limit(); ?>">
				<input type="hidden" name="action" value="ahrom_inquiry_submit"><input type="hidden" name="page_id" value="<?php echo (int) $page_id; ?>"><input type="hidden" name="inquiry_nonce" value="<?php echo esc_attr( $visitor ? wp_create_nonce( 'ahrom_inquiry_' . $visitor ) : '' ); ?>"><input type="hidden" name="request_key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
				<div class="inquiry-honeypot" aria-hidden="true"><label for="inquiry-website">Website</label><input id="inquiry-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
				<div class="form-grid">
					<?php foreach ( $fields as $key => $field ) : $id = 'inquiry-' . $key; ?>
						<div class="form-group<?php echo 'message' === $key ? ' full-width' : ''; ?>">
							<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field[0] ); ?><?php if ( $field[3] ) : ?> <span aria-hidden="true">*</span><span class="sr-only"> (الزامی)</span><?php else : ?> <span class="field-optional">(اختیاری)</span><?php endif; ?></label>
							<?php if ( 'textarea' === $field[1] ) : ?><textarea<?php else : ?><input type="<?php echo esc_attr( $field[1] ); ?>" value="<?php echo esc_attr( $values[$key] ?? '' ); ?>"<?php endif; ?> id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" class="form-control" maxlength="<?php echo (int) $field[2]; ?>"<?php if ( $field[3] ) : ?> required aria-required="true"<?php endif; ?><?php if ( $field[4] ) : ?> autocomplete="<?php echo esc_attr( $field[4] ); ?>"<?php endif; ?><?php if ( in_array( $key, array( 'phone', 'email' ), true ) ) : ?> dir="ltr"<?php endif; ?> aria-describedby="<?php echo esc_attr( $id . '-error' ); ?>"<?php if ( isset( $errors[$key] ) ) : ?> aria-invalid="true"<?php endif; ?>><?php if ( 'textarea' === $field[1] ) : ?><?php echo esc_textarea( $values[$key] ?? '' ); ?></textarea><?php endif; ?>
							<p id="<?php echo esc_attr( $id . '-error' ); ?>" class="field-error"<?php echo isset( $errors[$key] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors[$key] ?? '' ); ?></p>
						</div>
					<?php endforeach; ?>
					<div class="form-group full-width">
						<label class="file-attach-row" for="inquiry-attachment"><span data-file-label>پیوست نقشه یا مستندات (اختیاری)</span><small><?php echo esc_html( ahrom_sanat_inquiry_extensions() ); ?></small><input type="file" id="inquiry-attachment" class="sr-only" name="attachment" accept=".pdf,.step,.stp,.dxf<?php echo class_exists( 'ZipArchive' ) ? ',.zip' : ''; ?>" aria-describedby="inquiry-file-help inquiry-attachment-error"></label>
						<p id="inquiry-file-help" class="inquiry-help">حداکثر <?php echo esc_html( size_format( ahrom_sanat_inquiry_limit() ) ); ?>؛ در ZIP فقط نقشه، PDF و متن، بدون آرشیو تو‌در‌تو یا فایل اجرایی. پس از خطای ارسال، پیوست را بررسی یا دوباره انتخاب کنید.</p>
						<p id="inquiry-attachment-error" class="field-error"<?php echo isset( $errors['attachment'] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors['attachment'] ?? '' ); ?></p><button type="button" class="inquiry-remove-file" hidden>حذف پیوست</button>
					</div>
				</div>
				<div class="form-submit-row"><?php get_template_part( 'template-parts/global/button', null, array( 'as' => 'button', 'type' => 'submit', 'label' => $copy['submit_label'], 'arrow' => true, 'disabled' => ! $ready ) ); ?><p class="inquiry-help">اطلاعات برای بررسی درخواست در اختیار مسئولان مجموعه قرار می‌گیرد و در مدیریت سایت ذخیره می‌شود.</p></div>
				<div class="form-status-msg" role="status" tabindex="-1"<?php echo $result ? '' : ' hidden'; ?>><?php echo esc_html( $result['message'] ?? '' ); ?><?php if ( ! empty( $result['reference'] ) ) : ?> — <?php echo esc_html( $result['reference'] ); ?><?php if ( empty( $result['email_sent'] ) ) : ?> اطلاع‌رسانی ایمیلی هنوز تأیید نشده است؛ درخواست در مدیریت سایت موجود است.<?php endif; ?><?php endif; ?></div>
			</form>
		</div>
	</div></div>
</section>
