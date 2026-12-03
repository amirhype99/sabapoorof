<?php
/**
 * متاباکس محصول: کنترل کامل پروف برای هر محصول.
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس متاباکس.
 */
class SLP_Metabox {

	/**
	 * اتصال قلاب‌ها.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post_product', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'manage_product_posts_columns', array( __CLASS__, 'column' ) );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * ثبت متاباکس.
	 *
	 * @return void
	 */
	public static function add() {
		add_meta_box(
			'slp-tryon-box',
			'صبا لایو پروف',
			array( __CLASS__, 'render' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * دارایی‌های صفحه ویرایش محصول.
	 *
	 * @param string $hook صفحه جاری.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'slp-admin', SLP_URL . 'assets/css/admin.css', array(), SLP_VERSION );
		wp_enqueue_script( 'slp-admin-box', SLP_URL . 'assets/js/admin.js', array( 'jquery' ), SLP_VERSION, true );
	}

	/**
	 * رندر متاباکس.
	 *
	 * @param WP_Post $post محصول جاری.
	 * @return void
	 */
	public static function render( $post ) {
		wp_nonce_field( 'slp_save', 'slp_nonce' );

		$enabled  = (string) get_post_meta( $post->ID, '_slp_enabled', true );
		$type     = (string) get_post_meta( $post->ID, '_slp_type', true );
		$audience = (string) get_post_meta( $post->ID, '_slp_audience', true );
		$overlay  = (int) get_post_meta( $post->ID, '_slp_overlay_id', true );
		$scale    = get_post_meta( $post->ID, '_slp_scale', true );
		$offset_x = get_post_meta( $post->ID, '_slp_offset_x', true );
		$offset_y = get_post_meta( $post->ID, '_slp_offset_y', true );
		$rotation = get_post_meta( $post->ID, '_slp_rotation', true );
		$opacity  = get_post_meta( $post->ID, '_slp_opacity', true );
		$tint     = (string) get_post_meta( $post->ID, '_slp_tint', true );

		$detected  = SLP_Detector::detect( $post->ID );
		$types     = SLP_Detector::types();
		$audiences = SLP_Detector::audiences();
		$preview   = $overlay ? wp_get_attachment_image_url( $overlay, 'medium' ) : '';
		$type_fa   = $types[ $detected['type'] ]['fa'] ?? '—';
		$aud_fa    = $audiences[ $detected['audience'] ]['fa'] ?? '—';

		$source_labels = array(
			'category'      => 'دسته‌بندی',
			'tag'           => 'برچسب',
			'attribute'     => 'ویژگی',
			'title'         => 'عنوان',
			'manual'        => 'دستی',
			'store-default' => 'پیش‌فرض فروشگاه',
			'size'          => 'سایزها',
			'none'          => 'پیدا نشد',
		);

		$type_source     = $source_labels[ $detected['type_source'] ] ?? $detected['type_source'];
		$audience_source = $source_labels[ $detected['audience_source'] ] ?? $detected['audience_source'];
		?>
		<div class="slp-box">
			<div class="slp-box__detect">
				<div class="slp-box__row">
					<span class="slp-chip slp-chip--type"><?php echo esc_html( $type_fa ); ?></span>
					<span class="slp-chip"><?php echo esc_html( $aud_fa ); ?></span>
				</div>
				<p class="slp-box__meta">
					منبع نوع: <strong><?php echo esc_html( $type_source ); ?></strong>
					<?php if ( $detected['type_term'] ) : ?>
						(کلیدواژه: <code><?php echo esc_html( $detected['type_term'] ); ?></code>)
					<?php endif; ?>
					<br>
					منبع مخاطب: <strong><?php echo esc_html( $audience_source ); ?></strong>
					<?php if ( $detected['audience_term'] ) : ?>
						(کلیدواژه: <code><?php echo esc_html( $detected['audience_term'] ); ?></code>)
					<?php endif; ?>
					<br>
					اطمینان تشخیص: <strong><?php echo esc_html( SLP_I18N::num( round( $detected['type_confidence'] * 100 ) ) ); ?>%</strong>
				</p>
			</div>

			<p class="slp-field">
				<label for="slp-enabled">نمایش روی این محصول</label>
				<select id="slp-enabled" name="slp_enabled" class="widefat">
					<option value="" <?php selected( $enabled, '' ); ?>>طبق تنظیم فروشگاه</option>
					<option value="1" <?php selected( $enabled, '1' ); ?>>همیشه نمایش بده</option>
					<option value="0" <?php selected( $enabled, '0' ); ?>>در این محصول نمایش نده</option>
				</select>
			</p>

			<p class="slp-field">
				<label for="slp-type">نوع پوشاک</label>
				<select id="slp-type" name="slp_type" class="widefat">
					<option value="auto" <?php selected( $type, '' ); ?><?php selected( $type, 'auto' ); ?>>تشخیص خودکار (<?php echo esc_html( $type_fa ); ?>)</option>
					<?php foreach ( $types as $key => $meta ) : ?>
						<?php if ( 'unknown' === $key ) : ?>
							<?php continue; ?>
						<?php endif; ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $meta['fa'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="slp-field">
				<label for="slp-audience">مخاطب</label>
				<select id="slp-audience" name="slp_audience" class="widefat">
					<option value="auto" <?php selected( $audience, '' ); ?><?php selected( $audience, 'auto' ); ?>>تشخیص خودکار (<?php echo esc_html( $aud_fa ); ?>)</option>
					<?php foreach ( $audiences as $key => $meta ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $audience, $key ); ?>><?php echo esc_html( $meta['fa'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="slp-hint">مخاطب، تناسب عرض شانه و قد لباس را تنظیم می‌کند.</span>
			</p>

			<div class="slp-field">
				<label>تصویر روکش (PNG بدون پس‌زمینه)</label>
				<div id="slp-preview-wrap" class="slp-preview" style="<?php echo $preview ? '' : 'display:none'; ?>">
					<img id="slp-preview" src="<?php echo esc_url( $preview ); ?>" alt="">
				</div>
				<input type="hidden" id="slp-overlay" name="slp_overlay_id" value="<?php echo esc_attr( $overlay ? $overlay : '' ); ?>">
				<button type="button" class="button" id="slp-pick">انتخاب تصویر</button>
				<button type="button" class="button-link slp-danger" id="slp-clear">حذف</button>
				<span class="slp-hint">اگر خالی بماند، تصویر شاخص محصول استفاده می‌شود و پس‌زمینه روشن آن در مرورگر حذف می‌شود.</span>
			</div>

			<details class="slp-tuning">
				<summary>تنظیم دقیق قرارگیری</summary>

				<p class="slp-field">
					<label for="slp-scale">عرض لباس (٪)</label>
					<input id="slp-scale" type="number" step="1" min="-40" max="60" name="slp_scale" value="<?php echo esc_attr( '' === $scale ? '0' : $scale ); ?>" class="widefat">
					<span class="slp-hint">صفر = اندازه بر اساس فاصله شانه‌ها. عدد مثبت لباس را پهن‌تر می‌کند.</span>
				</p>

				<div class="slp-grid2">
					<p class="slp-field">
						<label for="slp-ox">جابه‌جایی افقی (٪)</label>
						<input id="slp-ox" type="number" step="1" min="-40" max="40" name="slp_offset_x" value="<?php echo esc_attr( '' === $offset_x ? '0' : $offset_x ); ?>">
					</p>
					<p class="slp-field">
						<label for="slp-oy">جابه‌جایی عمودی (٪)</label>
						<input id="slp-oy" type="number" step="1" min="-40" max="40" name="slp_offset_y" value="<?php echo esc_attr( '' === $offset_y ? '0' : $offset_y ); ?>">
					</p>
				</div>

				<div class="slp-grid2">
					<p class="slp-field">
						<label for="slp-rot">چرخش (درجه)</label>
						<input id="slp-rot" type="number" step="1" min="-25" max="25" name="slp_rotation" value="<?php echo esc_attr( '' === $rotation ? '0' : $rotation ); ?>">
					</p>
					<p class="slp-field">
						<label for="slp-opacity">شفافیت</label>
						<input id="slp-opacity" type="number" step="0.02" min="0.4" max="1" name="slp_opacity" value="<?php echo esc_attr( '' === $opacity ? '0.98' : $opacity ); ?>">
					</p>
				</div>

				<p class="slp-field">
					<label for="slp-tint">رنگ جایگزین (اختیاری)</label>
					<input id="slp-tint" type="text" name="slp_tint" value="<?php echo esc_attr( $tint ); ?>" placeholder="#8e24aa" class="widefat">
					<span class="slp-hint">برای لباس‌های تیره که روی پس‌زمینه تیره دیده نمی‌شوند، یک رنگ روشن بدهید.</span>
				</p>
			</details>

			<?php if ( $post->ID && get_permalink( $post->ID ) ) : ?>
				<p class="slp-box__link">
					<a href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>" target="_blank" rel="noopener">مشاهده صفحه محصول و آزمایش پروف ↗</a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * ذخیره مقادیر متاباکس.
	 *
	 * @param int     $post_id شناسه محصول.
	 * @param WP_Post $post    شیء محصول.
	 * @return void
	 */
	public static function save( $post_id, $post ) {
		unset( $post );

		if ( ! isset( $_POST['slp_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['slp_nonce'] ) ), 'slp_save' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// نمایش / عدم نمایش.
		$enabled = isset( $_POST['slp_enabled'] ) ? sanitize_text_field( wp_unslash( $_POST['slp_enabled'] ) ) : '';

		if ( in_array( $enabled, array( '1', '0' ), true ) ) {
			update_post_meta( $post_id, '_slp_enabled', $enabled );
		} else {
			delete_post_meta( $post_id, '_slp_enabled' );
		}

		// نوع پوشاک.
		$type = isset( $_POST['slp_type'] ) ? sanitize_key( wp_unslash( $_POST['slp_type'] ) ) : 'auto';

		if ( array_key_exists( $type, SLP_Detector::types() ) ) {
			update_post_meta( $post_id, '_slp_type', $type );
		} else {
			delete_post_meta( $post_id, '_slp_type' );
		}

		// مخاطب.
		$audience = isset( $_POST['slp_audience'] ) ? sanitize_key( wp_unslash( $_POST['slp_audience'] ) ) : 'auto';

		if ( array_key_exists( $audience, SLP_Detector::audiences() ) ) {
			update_post_meta( $post_id, '_slp_audience', $audience );
		} else {
			delete_post_meta( $post_id, '_slp_audience' );
		}

		// تصویر روکش.
		$overlay = isset( $_POST['slp_overlay_id'] ) ? absint( $_POST['slp_overlay_id'] ) : 0;

		if ( $overlay ) {
			update_post_meta( $post_id, '_slp_overlay_id', $overlay );
		} else {
			delete_post_meta( $post_id, '_slp_overlay_id' );
		}

		// اعداد تنظیم دقیق با محدوده امن.
		$numbers = array(
			'slp_scale'    => array( '_slp_scale', -40, 60 ),
			'slp_offset_x' => array( '_slp_offset_x', -40, 40 ),
			'slp_offset_y' => array( '_slp_offset_y', -40, 40 ),
			'slp_rotation' => array( '_slp_rotation', -25, 25 ),
		);

		foreach ( $numbers as $field => $spec ) {
			if ( ! isset( $_POST[ $field ] ) ) {
				continue;
			}

			$value = (float) wp_unslash( $_POST[ $field ] );
			$value = max( $spec[1], min( $spec[2], $value ) );

			update_post_meta( $post_id, $spec[0], $value );
		}

		if ( isset( $_POST['slp_opacity'] ) ) {
			$opacity = (float) wp_unslash( $_POST['slp_opacity'] );
			update_post_meta( $post_id, '_slp_opacity', max( 0.4, min( 1, $opacity ) ) );
		}

		// رنگ جایگزین.
		$tint = isset( $_POST['slp_tint'] ) ? sanitize_hex_color( wp_unslash( $_POST['slp_tint'] ) ) : '';

		if ( $tint ) {
			update_post_meta( $post_id, '_slp_tint', $tint );
		} else {
			delete_post_meta( $post_id, '_slp_tint' );
		}

		SLP_Detector::flush_stats();
	}

	/**
	 * ستون تشخیص در فهرست محصولات.
	 *
	 * @param array $columns ستون‌ها.
	 * @return array
	 */
	public static function column( $columns ) {
		$columns['slp_tryon'] = 'پروف';
		return $columns;
	}

	/**
	 * محتوای ستون.
	 *
	 * @param string $column  کلید ستون.
	 * @param int    $post_id شناسه محصول.
	 * @return void
	 */
	public static function column_content( $column, $post_id ) {
		if ( 'slp_tryon' !== $column ) {
			return;
		}

		$types     = SLP_Detector::types();
		$audiences = SLP_Detector::audiences();
		$detected  = SLP_Detector::detect( $post_id );

		if ( ! SLP_Detector::is_enabled_for( $post_id ) ) {
			echo '<span class="slp-off">خاموش</span>';

			return;
		}

		printf(
			'<strong>%1$s</strong><br><small>%2$s</small>',
			esc_html( $types[ $detected['type'] ]['fa'] ?? $detected['type'] ),
			esc_html( $audiences[ $detected['audience'] ]['fa'] ?? $detected['audience'] )
		);
	}
}