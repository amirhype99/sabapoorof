<?php
/**
 * تنظیمات افزونه و صفحه پیشخان.
 *
 * ساختار صفحه: چهار زبانه (عمومی، ظاهر، موتور، زبان و حریم خصوصی)
 * تا مدیر فروشگاه بدون سردرگمی بین ده‌ها فیلد جابه‌جا شود.
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس تنظیمات.
 */
class SLP_Settings {

	const OPTION = 'slp_settings';

	/**
	 * اتصال قلاب‌ها.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SLP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * مقادیر پیش‌فرض.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// عمومی.
			'enabled'             => 1,
			'auto_all'            => 1,
			'button_label'        => 'پروف کن',
			'teaser_text'         => 'با دوربین گوشی خودت ببین چطور بهت می‌آید',
			'position'            => 'summary',
			'disabled_types'      => array(),
			'exclude_cats'        => array(),

			// ظاهر.
			'accent'              => '#8e24aa',
			'accent2'             => '#4fc3f7',
			'radius'              => 18,
			'show_brand'          => 1,
			'brand_text'          => 'صبا پروف',
			'show_audience_switch' => 1,
			'show_type_switch'    => 0,
			'mirror_default'      => 1,

			// موتور.
			'tasks_vision_url'    => 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs',
			'wasm_base'           => 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm',
			'model_base'          => '',
			'seg_model'           => 'https://storage.googleapis.com/mediapipe-models/image_segmenter/selfie_segmenter/float16/latest/selfie_segmenter.tflite',
			'pose_model'          => 'https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/latest/pose_landmarker_lite.task',
			'min_confidence'      => 0.55,
			'smoothing'           => 0.42,

			// زبان و حریم خصوصی.
			'default_lang'        => 'fa',
			'default_audience'    => 'unisex',
			'allow_upload'        => 1,
			// اجازه بارگذاری تصویر لباس توسط کاربر (فقط در حافظه مرورگر).
			'allow_user_garment'  => 1,
			'capture_download'    => 1,
			'privacy_text'        => 'دوربین فقط برای پیش‌نمایش روی گوشی خودت اجرا می‌شود. هیچ عکس یا ویدیویی ارسال یا ذخیره نمی‌شود.',
		);
	}

	/**
	 * خواندن یک تنظیم با مقدار پیش‌فرض.
	 *
	 * @param string $key کلید.
	 * @return mixed
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		$option   = get_option( self::OPTION, array() );
		$option   = is_array( $option ) ? $option : array();

		return array_key_exists( $key, $option ) ? $option[ $key ] : ( $defaults[ $key ] ?? '' );
	}

	/**
	 * همه تنظیمات ادغام‌شده با پیش‌فرض‌ها.
	 *
	 * @return array
	 */
	public static function get_all() {
		$option = get_option( self::OPTION, array() );

		return wp_parse_args( is_array( $option ) ? $option : array(), self::defaults() );
	}

	/**
	 * منوی مدیریت.
	 *
	 * @return void
	 */
	public static function menu() {
		add_menu_page(
			'صبا لایو پروف',
			'صبا لایو پروف',
			'manage_woocommerce',
			'saba-live-proof',
			array( __CLASS__, 'render' ),
			'dashicons-camera-alt',
			56
		);

		add_submenu_page(
			'saba-live-proof',
			'تنظیمات پروف',
			'تنظیمات',
			'manage_woocommerce',
			'saba-live-proof',
			array( __CLASS__, 'render' )
		);

		add_submenu_page(
			'saba-live-proof',
			'کاتالوگ پروف',
			'کاتالوگ پروف',
			'manage_woocommerce',
			'slp-catalog',
			array( 'SLP_Catalog', 'render' )
		);
	}

	/**
	 * لینک سریع در فهرست افزونه‌ها.
	 *
	 * @param array $links لینک‌های فعلی.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=saba-live-proof' );

		array_unshift( $links, '<a href="' . esc_url( $url ) . '">تنظیمات</a>' );

		return $links;
	}

	/**
	 * ثبت گزینه با تابع پاکسازی.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			'slp_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * پاکسازی ورودی فرم.
	 *
	 * @param array $input داده خام.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();

		// تنظیمات فعلی پایه ادغام است تا ذخیره یک زبانه، بقیه زبانه‌ها را صفر نکند.
		$out = self::get_all();

		$tab = isset( $input['slp_tab'] ) ? sanitize_key( $input['slp_tab'] ) : '';

		// هر زبانه فقط کلیدهای خودش را می‌نویسد. چک‌باکس‌های غایب در همان
		// زبانه به‌درستی «خاموش» ثبت می‌شوند، اما زبانه‌های دیگر دست‌نخورده می‌مانند.
		$groups = array(
			'general'  => array( 'enabled', 'auto_all', 'position', 'disabled_types', 'exclude_cats' ),
			'look'     => array( 'button_label', 'teaser_text', 'brand_text', 'show_brand', 'accent', 'accent2', 'radius', 'show_audience_switch', 'show_type_switch', 'mirror_default', 'allow_upload', 'allow_user_garment', 'capture_download' ),
			'engine'   => array( 'tasks_vision_url', 'wasm_base', 'model_base', 'seg_model', 'pose_model', 'min_confidence', 'smoothing' ),
			'language' => array( 'default_lang', 'default_audience', 'privacy_text' ),
			'app'      => array(),
		);

		// اگر زبانه مشخص نبود (ذخیره برنامه‌ای یا نسخه قدیمی فرم)، همه کلیدها بررسی می‌شوند.
		$allowed = $groups[ $tab ] ?? null;

		if ( null === $allowed ) {
			$allowed = array_merge( ...array_values( $groups ) );
		}

		$has = static function ( $key ) use ( $allowed ) {
			return in_array( $key, $allowed, true );
		};

		foreach ( array( 'enabled', 'auto_all', 'show_brand', 'allow_upload', 'allow_user_garment', 'capture_download', 'show_audience_switch', 'show_type_switch', 'mirror_default' ) as $flag ) {
			if ( $has( $flag ) ) {
				$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
			}
		}

		if ( $has( 'button_label' ) ) {
			$out['button_label'] = sanitize_text_field( $input['button_label'] ?? $defaults['button_label'] );
		}

		if ( $has( 'teaser_text' ) ) {
			$out['teaser_text'] = sanitize_text_field( $input['teaser_text'] ?? $defaults['teaser_text'] );
		}

		if ( $has( 'brand_text' ) ) {
			$out['brand_text'] = sanitize_text_field( $input['brand_text'] ?? $defaults['brand_text'] );
		}

		if ( $has( 'position' ) ) {
			$positions       = array( 'summary', 'cart', 'floating', 'sticky' );
			$out['position'] = in_array( $input['position'] ?? '', $positions, true ) ? $input['position'] : 'summary';
		}

		if ( $has( 'accent' ) ) {
			$accent        = sanitize_hex_color( $input['accent'] ?? '' );
			$out['accent'] = $accent ? $accent : $defaults['accent'];
		}

		if ( $has( 'accent2' ) ) {
			$accent2         = sanitize_hex_color( $input['accent2'] ?? '' );
			$out['accent2']  = $accent2 ? $accent2 : $defaults['accent2'];
		}

		if ( $has( 'radius' ) ) {
			$out['radius'] = max( 0, min( 32, (int) ( $input['radius'] ?? $defaults['radius'] ) ) );
		}

		foreach ( array( 'tasks_vision_url', 'wasm_base', 'model_base', 'seg_model', 'pose_model' ) as $url_key ) {
			if ( ! $has( $url_key ) ) {
				continue;
			}

			$out[ $url_key ] = esc_url_raw( trim( (string) ( $input[ $url_key ] ?? '' ) ) );
		}

		if ( $has( 'tasks_vision_url' ) && '' === $out['tasks_vision_url'] ) {
			$out['tasks_vision_url'] = $defaults['tasks_vision_url'];
		}

		if ( $has( 'wasm_base' ) && '' === $out['wasm_base'] ) {
			$out['wasm_base'] = $defaults['wasm_base'];
		}

		if ( $has( 'min_confidence' ) ) {
			$out['min_confidence'] = max( 0.1, min( 0.95, (float) ( $input['min_confidence'] ?? 0.55 ) ) );
		}

		if ( $has( 'smoothing' ) ) {
			$out['smoothing'] = max( 0.15, min( 0.9, (float) ( $input['smoothing'] ?? 0.42 ) ) );
		}

		if ( $has( 'default_lang' ) ) {
			$out['default_lang'] = in_array( $input['default_lang'] ?? 'fa', array( 'fa', 'en' ), true ) ? $input['default_lang'] : 'fa';
		}

		if ( $has( 'default_audience' ) ) {
			$out['default_audience'] = array_key_exists( (string) ( $input['default_audience'] ?? 'unisex' ), SLP_Detector::audiences() )
				? $input['default_audience']
				: 'unisex';
		}

		if ( $has( 'disabled_types' ) ) {
			$types                 = array_keys( SLP_Detector::types() );
			$disabled              = isset( $input['disabled_types'] ) ? (array) $input['disabled_types'] : array();
			$out['disabled_types'] = array_values( array_intersect( array_map( 'sanitize_key', $disabled ), $types ) );
		}

		if ( $has( 'exclude_cats' ) ) {
			$cats                = isset( $input['exclude_cats'] ) ? (array) $input['exclude_cats'] : array();
			$out['exclude_cats'] = array_values( array_filter( array_map( 'absint', $cats ) ) );
		}

		if ( $has( 'privacy_text' ) ) {
			$out['privacy_text'] = sanitize_textarea_field( $input['privacy_text'] ?? $defaults['privacy_text'] );
		}

		// آمار کاتالوگ با تغییر تنظیمات بی‌اعتبار می‌شود.
		SLP_Detector::flush_stats();

		return $out;
	}

	/**
	 * دارایی‌های صفحه تنظیمات.
	 *
	 * @param string $hook صفحه جاری.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_saba-live-proof' !== $hook && 'saba-live-proof_page_slp-catalog' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_style( 'slp-admin', SLP_URL . 'assets/css/admin.css', array(), SLP_VERSION );
		wp_enqueue_script( 'slp-admin', SLP_URL . 'assets/js/admin.js', array( 'jquery' ), SLP_VERSION, true );
		wp_add_inline_script( 'slp-admin', "jQuery(function($){ $('.slp-color').wpColorPicker(); });" );
	}

	/**
	 * رندر صفحه تنظیمات.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$s       = self::get_all();
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$tabs    = array(
			'general'  => 'عمومی',
			'look'     => 'ظاهر و رنگ',
			'engine'   => 'موتور تشخیص حرکت',
			'language' => 'زبان و حریم خصوصی',
			'app'      => 'اپلیکیشن',
		);
		$cats    = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 300,
			)
		);
		$types   = SLP_Detector::types();
		$stats   = SLP_Detector::stats();

		if ( ! array_key_exists( $tab, $tabs ) ) {
			$tab = 'general';
		}
		?>
		<div class="wrap slp-wrap">
			<div class="slp-head">
				<div class="slp-head__brand">
					<img src="<?php echo esc_url( SLP_URL . 'assets/img/brand-icon.svg' ); ?>" alt="" width="44" height="44">
					<div>
						<h1>صبا لایو پروف</h1>
						<p>پروف مجازی با دوربین زنده، روی همه محصولات ووکامرس — پردازش کاملاً روی گوشی مشتری</p>
					</div>
				</div>
				<div class="slp-head__stats">
					<span><strong><?php echo esc_html( SLP_I18N::num( $stats['total'] ) ); ?></strong> محصول</span>
					<span><strong><?php echo esc_html( SLP_I18N::num( $stats['coverage'] ) ); ?>%</strong> پوشش پروف</span>
					<span><strong><?php echo esc_html( SLP_I18N::num( $stats['avg_conf'] ) ); ?>%</strong> میانگین اطمینان تشخیص</span>
				</div>
			</div>

			<nav class="nav-tab-wrapper slp-tabs">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>"
						href="<?php echo esc_url( admin_url( 'admin.php?page=saba-live-proof&tab=' . $key ) ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
				<a class="nav-tab slp-tabs__catalog" href="<?php echo esc_url( admin_url( 'admin.php?page=slp-catalog' ) ); ?>">کاتالوگ پروف ↗</a>
			</nav>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="slp-form">
				<?php settings_fields( 'slp_settings_group' ); ?>

				<?php // زبانه جاری به پاک‌سازی می‌رود تا فقط فیلدهای همین زبانه بازنویسی شوند. ?>
				<input type="hidden" name="slp_settings[slp_tab]" value="<?php echo esc_attr( $tab ); ?>">

				<?php if ( 'general' === $tab ) : ?>
					<div class="slp-card">
						<h2>وضعیت افزونه</h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">فعال بودن پروف</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[enabled]" value="1" <?php checked( $s['enabled'], 1 ); ?>>
										<span>دکمه پروف در فروشگاه نمایش داده شود</span>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">پیش‌فرض برای همه محصولات</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[auto_all]" value="1" <?php checked( $s['auto_all'], 1 ); ?>>
										<span>روی همه محصولات فعال باشد؛ محصولات دلخواه را می‌توان جدا خاموش کرد</span>
									</label>
									<p class="description">اگر محصولی تصویر اختصاصی روکش نداشته باشد، تصویر شاخص محصول استفاده می‌شود و پس‌زمینه سفید آن داخل مرورگر حذف می‌شود.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">محصولات بدون پروف</th>
								<td>
									<select name="slp_settings[disabled_types][]" multiple size="6" class="slp-multi">
										<?php foreach ( $types as $key => $meta ) : ?>
											<?php if ( 'unknown' === $key ) : ?>
												<?php continue; ?>
											<?php endif; ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php echo in_array( $key, (array) $s['disabled_types'], true ) ? 'selected' : ''; ?>>
												<?php echo esc_html( $meta['fa'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description">نوع‌هایی که انتخاب شوند، حتی با فعال بودن پیش‌فرض، دکمه پروف نمی‌گیرند.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">دسته‌بندی‌های مستثنی</th>
								<td>
									<select name="slp_settings[exclude_cats][]" multiple size="6" class="slp-multi">
										<?php if ( ! is_wp_error( $cats ) ) : ?>
											<?php foreach ( $cats as $cat ) : ?>
												<option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php echo in_array( (int) $cat->term_id, (array) $s['exclude_cats'], true ) ? 'selected' : ''; ?>>
													<?php echo esc_html( $cat->name ); ?>
												</option>
											<?php endforeach; ?>
										<?php endif; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">جای دکمه</th>
								<td>
									<select name="slp_settings[position]">
										<option value="summary" <?php selected( $s['position'], 'summary' ); ?>>زیر خلاصه محصول</option>
										<option value="cart" <?php selected( $s['position'], 'cart' ); ?>>کنار دکمه افزودن به سبد</option>
										<option value="floating" <?php selected( $s['position'], 'floating' ); ?>>دکمه شناور پایین صفحه</option>
										<option value="sticky" <?php selected( $s['position'], 'sticky' ); ?>>نوار چسبیده پایین (فقط موبایل)</option>
									</select>
								</td>
							</tr>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( 'look' === $tab ) : ?>
					<div class="slp-card">
						<h2>متن دکمه و پیام</h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="slp-label">متن دکمه</label></th>
								<td>
									<input id="slp-label" class="regular-text" type="text" name="slp_settings[button_label]" value="<?php echo esc_attr( $s['button_label'] ); ?>">
									<p class="description">مثال: «پروف کن» یا «ببین چطور می‌شه».</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-teaser">زیرنویس دکمه</label></th>
								<td><input id="slp-teaser" class="large-text" type="text" name="slp_settings[teaser_text]" value="<?php echo esc_attr( $s['teaser_text'] ); ?>"></td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-brand">نام برند در عکس</label></th>
								<td>
									<input id="slp-brand" class="regular-text" type="text" name="slp_settings[brand_text]" value="<?php echo esc_attr( $s['brand_text'] ); ?>">
									<label class="slp-switch" style="margin-top:8px">
										<input type="checkbox" name="slp_settings[show_brand]" value="1" <?php checked( $s['show_brand'], 1 ); ?>>
										<span>نام برند روی عکس ذخیره‌شده چاپ شود</span>
									</label>
								</td>
							</tr>
						</table>
					</div>

					<div class="slp-card">
						<h2>رنگ و شکل</h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">رنگ اصلی</th>
								<td><input class="slp-color" type="text" name="slp_settings[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>" data-default-color="#8e24aa"></td>
							</tr>
							<tr>
								<th scope="row">رنگ دوم (گرادیان)</th>
								<td><input class="slp-color" type="text" name="slp_settings[accent2]" value="<?php echo esc_attr( $s['accent2'] ); ?>" data-default-color="#4fc3f7"></td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-radius">گردی گوشه‌ها (پیکسل)</label></th>
								<td><input id="slp-radius" type="number" min="0" max="32" step="1" name="slp_settings[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>"></td>
							</tr>
						</table>
					</div>

					<div class="slp-card">
						<h2>گزینه‌های داخل برنامه</h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">کلید مخاطب</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[show_audience_switch]" value="1" <?php checked( $s['show_audience_switch'], 1 ); ?>>
										<span>کاربر بتواند بین زنانه / مردانه / بچگانه جابه‌جا شود</span>
									</label>
									<p class="description">اگر خاموش باشد، برنامه از مخاطب تشخیص‌داده‌شده محصول استفاده می‌کند.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">کلید نوع پوشاک</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[show_type_switch]" value="1" <?php checked( $s['show_type_switch'], 1 ); ?>>
										<span>کاربر بتواند نوع پوشاک را دستی عوض کند (حالت نمایشی)</span>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">آینه پیش‌فرض</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[mirror_default]" value="1" <?php checked( $s['mirror_default'], 1 ); ?>>
										<span>دوربین سلفی به‌صورت آینه‌ای نمایش داده شود</span>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">اجازه بارگذاری عکس</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[allow_upload]" value="1" <?php checked( $s['allow_upload'], 1 ); ?>>
										<span>کاربر بتواند از عکس ذخیره‌شده هم استفاده کند (مفید برای دسکتاپ)</span>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">بارگذاری تصویر لباس</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[allow_user_garment]" value="1" <?php checked( $s['allow_user_garment'], 1 ); ?>>
										<span>کاربر بتواند تصویر لباس خودش را از گالری انتخاب کند (مثلاً لباس آرشیوی یا سفارشی)</span>
									</label>
									<p class="description">فایل فقط در حافظه مرورگر می‌ماند؛ پس‌زمینه روشن به‌صورت خودکار حذف می‌شود.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">ذخیره نتیجه</th>
								<td>
									<label class="slp-switch">
										<input type="checkbox" name="slp_settings[capture_download]" value="1" <?php checked( $s['capture_download'], 1 ); ?>>
										<span>کاربر بتواند عکس پروف را ذخیره یا به اشتراک بگذارد</span>
									</label>
								</td>
							</tr>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( 'engine' === $tab ) : ?>
					<div class="slp-card">
						<h2>موتور تشخیص حرکت</h2>
						<p class="description" style="max-width:760px">
							تشخیص اندام و جداسازی بدن با مدل‌های MediaPipe داخل مرورگر اجرا می‌شود؛ هیچ تصویری به سرور ارسال نمی‌شود.
							اگر بازدیدکنندگان شما به CDN دسترسی ندارند، فایل‌ها را روی هاست خود قرار دهید و آدرس‌ها را اینجا تغییر دهید.
						</p>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="slp-model-base">پوشه مدل روی هاست خودتان</label></th>
								<td>
									<input id="slp-model-base" class="large-text code" type="text" name="slp_settings[model_base]" value="<?php echo esc_attr( $s['model_base'] ); ?>" placeholder="https://example.com/wp-content/uploads/slp-models">
									<p class="description">اختیاری. اگر پر شود، فایل‌های <code>selfie_segmenter.tflite</code> و <code>pose_landmarker_lite.task</code> اول از این پوشه خوانده می‌شوند.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-tv">آدرس بسته tasks-vision</label></th>
								<td><input id="slp-tv" class="large-text code" type="text" name="slp_settings[tasks_vision_url]" value="<?php echo esc_attr( $s['tasks_vision_url'] ); ?>"></td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-wasm">پوشه wasm</label></th>
								<td><input id="slp-wasm" class="large-text code" type="text" name="slp_settings[wasm_base]" value="<?php echo esc_attr( $s['wasm_base'] ); ?>"></td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-seg">مدل جداسازی بدن</label></th>
								<td><input id="slp-seg" class="large-text code" type="text" name="slp_settings[seg_model]" value="<?php echo esc_attr( $s['seg_model'] ); ?>"></td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-pose">مدل تشخیص مفاصل</label></th>
								<td><input id="slp-pose" class="large-text code" type="text" name="slp_settings[pose_model]" value="<?php echo esc_attr( $s['pose_model'] ); ?>"></td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-conf">آستانه اطمینان پیکسل‌ها</label></th>
								<td>
									<input id="slp-conf" type="number" step="0.05" min="0.1" max="0.95" name="slp_settings[min_confidence]" value="<?php echo esc_attr( $s['min_confidence'] ); ?>">
									<p class="description">بالاتر = لبه‌های سخت‌گیرانه‌تر، پایین‌تر = حفظ بیشتر دور بدن.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="slp-smooth">نرمی حرکت</label></th>
								<td>
									<input id="slp-smooth" type="number" step="0.02" min="0.15" max="0.9" name="slp_settings[smoothing]" value="<?php echo esc_attr( $s['smoothing'] ); ?>">
									<p class="description">عدد بزرگ‌تر = چسبیدن سریع‌تر لباس به بدن، عدد کوچک‌تر = حرکت نرم‌تر.</p>
								</td>
							</tr>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( 'language' === $tab ) : ?>
					<div class="slp-card">
						<h2>زبان</h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">زبان پیش‌فرض برنامه</th>
								<td>
									<select name="slp_settings[default_lang]">
										<option value="fa" <?php selected( $s['default_lang'], 'fa' ); ?>>فارسی (پیشنهادی)</option>
										<option value="en" <?php selected( $s['default_lang'], 'en' ); ?>>English</option>
									</select>
									<p class="description">فارسی زبان پایه است. انگلیسی به‌عنوان زبان دوم داخل برنامه با یک کلیک در دسترس است. اگر Polylang یا WPML نصب باشد، زبان صفحه محصول اولویت دارد.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">مخاطب پیش‌فرض</th>
								<td>
									<select name="slp_settings[default_audience]">
										<?php foreach ( SLP_Detector::audiences() as $key => $meta ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['default_audience'], $key ); ?>><?php echo esc_html( $meta['fa'] ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="description">برای محصولاتی که هیچ نشانه‌ای از مخاطب ندارند.</p>
								</td>
							</tr>
						</table>
					</div>

					<div class="slp-card">
						<h2>حریم خصوصی</h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="slp-privacy">متن رضایت</label></th>
								<td>
									<textarea id="slp-privacy" class="large-text" rows="4" name="slp_settings[privacy_text]"><?php echo esc_textarea( $s['privacy_text'] ); ?></textarea>
									<p class="description">قبل از روشن شدن دوربین نمایش داده می‌شود. هیچ فریمی از دوربین آپلود نمی‌شود.</p>
								</td>
							</tr>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( 'app' === $tab ) : ?>
					<?php $app_url = SLP_App::page_url(); ?>
					<div class="slp-card">
						<h2>اپلیکیشن روی همین سایت</h2>
						<p class="description" style="max-width:760px">
							با یک کلیک یک برگه با شورت‌کد <code>[saba_proof_app]</code> ساخته می‌شود که همان موتور پروف را
							در قالبی مستقل از صفحه محصول اجرا می‌کند. این برگه روی موبایل قابل «افزودن به صفحه اصلی» است
							و مانیفست نصب خودش را دارد.
						</p>
						<p>
							<?php if ( $app_url ) : ?>
								<a class="button button-primary" href="<?php echo esc_url( $app_url ); ?>" target="_blank" rel="noopener">باز کردن اپلیکیشن</a>
								<a class="button" href="<?php echo esc_url( add_query_arg( 'slp_manifest', 1, $app_url ) ); ?>" target="_blank" rel="noopener">مشاهده مانیفست</a>
								<span class="description" style="margin-inline-start:8px">آدرس: <code><?php echo esc_html( $app_url ); ?></code></span>
							<?php else : ?>
								<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=slp_create_app_page' ), 'slp_create_app_page' ) ); ?>">ساخت برگه اپلیکیشن</a>
							<?php endif; ?>
						</p>
						<p class="description">
							اگر برگه را دستی ساخته‌اید، فقط شورت‌کد <code>[saba_proof_app]</code> را داخل آن قرار دهید.
						</p>
					</div>

					<div class="slp-card">
						<h2>نسخه مستقل (PWA)</h2>
						<p class="description" style="max-width:760px">
							فایل <code>saba-live-proof-app.zip</code> را در یک زیردامنه یا پوشه روی هاست باز کنید. برای
							دسترسی دوربین، دامنه باید HTTPS داشته باشد. این نسخه به وردپرس نیاز ندارد و کتابخانه لباس
							برداری داخلی را نشان می‌دهد.
						</p>
						<p class="description">
							نکته: اگر می‌خواهید اپ مستقل به محصولات فروشگاه وصل شود، از همان صفحه اپلیکیشن روی سایت
							استفاده کنید؛ نسخه مستقل به REST فروشگاه دسترسی ندارد.
						</p>
					</div>
				<?php endif; ?>

				<?php submit_button( 'ذخیره تنظیمات' ); ?>
			</form>
		</div>
		<?php
	}
}