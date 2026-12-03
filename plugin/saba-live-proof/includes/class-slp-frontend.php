<?php
/**
 * یکپارچه‌سازی با فروشگاه: بارگذاری دارایی‌ها، دکمه پروف و پیکربندی برنامه.
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس فرانت‌اند.
 */
class SLP_Frontend {

	/**
	 * پیکربندی محصول جاری (یک‌بار محاسبه می‌شود).
	 *
	 * @var array|false|null
	 */
	private static $config = null;

	/**
	 * پیکربندی دستی برای شورت‌کد (روی برگه‌های غیرمحصول).
	 *
	 * @var array|null
	 */
	private static $override = null;

	/**
	 * آیا دارایی‌ها قبلاً صف شده‌اند؟ (جلوگیری از صف دوباره در شورت‌کد)
	 *
	 * @var bool
	 */
	private static $assets_done = false;

	/**
	 * ثبت پیکربندی دستی؛ اولین فراخوانی برنده است.
	 *
	 * @param array|false $config پیکربندی محصول.
	 * @return void
	 */
	public static function set_config( $config ) {
		if ( null === self::$override && is_array( $config ) ) {
			self::$override = $config;
		}
	}

	/**
	 * اتصال قلاب‌ها.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'payload' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'render_modal' ), 20 );

		add_shortcode( 'saba_proof', array( __CLASS__, 'shortcode_button' ) );

		$position = SLP_Settings::get( 'position' );

		if ( 'floating' === $position ) {
			add_action( 'wp_footer', array( __CLASS__, 'render_floating' ), 25 );
		} elseif ( 'sticky' === $position ) {
			add_action( 'wp_footer', array( __CLASS__, 'render_sticky' ), 25 );
		} elseif ( 'cart' === $position ) {
			add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'render_button' ) );
		} else {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_button' ), 35 );
		}
	}

	/**
	 * پیکربندی محصول جاری.
	 *
	 * @return array|false
	 */
	public static function config() {
		// شورت‌کد روی برگه‌های غیرمحصول: پیکربندی دستی اولویت دارد.
		if ( is_array( self::$override ) ) {
			return self::$override;
		}

		if ( null !== self::$config ) {
			return self::$config;
		}

		self::$config = false;

		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return self::$config;
		}

		$product_id = get_queried_object_id();

		if ( ! $product_id ) {
			return self::$config;
		}

		// محصول رمزدار: رابط دوربین نمایش داده نمی‌شود.
		if ( post_password_required( $product_id ) ) {
			return self::$config;
		}

		self::$config = SLP_Detector::config_for( $product_id );

		return self::$config;
	}

	/**
	 * بارگذاری ماژول‌ها و استایل.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( self::$assets_done ) {
			return;
		}

		$config = self::config();

		if ( ! $config ) {
			return;
		}

		self::$assets_done = true;

		$settings = SLP_Settings::get_all();

		wp_enqueue_style( 'slp-tryon', SLP_URL . 'assets/css/tryon.css', array(), SLP_VERSION );

		// موتور و رابط به‌صورت ماژول ES بارگذاری می‌شوند.
		wp_enqueue_script( 'slp-i18n', SLP_URL . 'assets/js/i18n.js', array(), SLP_VERSION, true );
		wp_enqueue_script( 'slp-garments', SLP_URL . 'assets/js/garments.js', array(), SLP_VERSION, true );
		wp_enqueue_script( 'slp-engine', SLP_URL . 'assets/js/engine.js', array( 'slp-garments' ), SLP_VERSION, true );
		wp_enqueue_script( 'slp-app', SLP_URL . 'assets/js/app.js', array( 'slp-engine', 'slp-i18n' ), SLP_VERSION, true );

		add_filter( 'script_loader_tag', array( __CLASS__, 'module_tag' ), 10, 3 );

		// متغیرهای رنگ برند به‌صورت CSS سفارشی.
		$css = sprintf(
			':root{--slp-accent:%1$s;--slp-accent-2:%2$s;--slp-radius:%3$dpx}',
			esc_attr( $settings['accent'] ),
			esc_attr( $settings['accent2'] ),
			(int) $settings['radius']
		);
		wp_add_inline_style( 'slp-tryon', $css );
	}

	/**
	 * افزودن type="module" به تگ اسکریپت‌های افزونه.
	 *
	 * @param string $tag    تگ اسکریپت.
	 * @param string $handle شناسه اسکریپت.
	 * @param string $src    آدرس.
	 * @return string
	 */
	public static function module_tag( $tag, $handle, $src ) {
		unset( $src );

		if ( ! in_array( $handle, array( 'slp-i18n', 'slp-garments', 'slp-engine', 'slp-app' ), true ) ) {
			return $tag;
		}

		// اگر قبلاً ماژول شده (صف دوباره در شورت‌کد)، دست نزن.
		if ( false !== strpos( $tag, 'type="module"' ) ) {
			return $tag;
		}

		// حذف type قدیمی وردپرس تا صفت تکراری ساخته نشود.
		$tag = preg_replace( '/\s+type=("|\')[^"\']*\1/', '', $tag );

		return str_replace( '<script ', '<script type="module" ', (string) $tag );
	}

	/**
	 * چاپ پیکربندی JSON برای ماژول برنامه.
	 *
	 * @return void
	 */
	public static function payload() {
		$config = self::config();

		if ( ! $config ) {
			return;
		}

		$settings = SLP_Settings::get_all();
		$lang     = SLP_I18N::lang();

		$payload = array(
			'lang'    => $lang,
			'dir'     => 'en' === $lang ? 'ltr' : 'rtl',
			'brand'   => array(
				'name' => $settings['brand_text'],
				'icon' => SLP_URL . 'assets/img/brand-icon.svg',
			),
			'product' => $config,
			'ui'      => array(
				'label'           => SLP_I18N::translate_string( 'button_label', $settings['button_label'] ),
				'teaser'          => SLP_I18N::translate_string( 'teaser_text', $settings['teaser_text'] ),
				'privacy'         => SLP_I18N::translate_string( 'privacy_text', $settings['privacy_text'] ),
				'allowUpload'     => (bool) $settings['allow_upload'],
				'allowUserGarment' => (bool) $settings['allow_user_garment'],
				'captureDownload' => (bool) $settings['capture_download'],
				'showAudience'    => (bool) $settings['show_audience_switch'],
				'showType'        => (bool) $settings['show_type_switch'],
				'mirror'          => (bool) $settings['mirror_default'],
				'watermark'       => $settings['show_brand'] ? $settings['brand_text'] : '',
			),
			'engine'  => array(
				'tasksVisionUrl' => $settings['tasks_vision_url'],
				'wasmBase'       => $settings['wasm_base'],
				'modelBase'      => $settings['model_base'],
				'segModel'       => $settings['seg_model'],
				'poseModel'      => $settings['pose_model'],
				'minConfidence'  => (float) $settings['min_confidence'],
				'smoothing'      => (float) $settings['smoothing'],
			),
			'assets'  => array(
				'base' => SLP_URL . 'assets/',
			),
			'mode'    => 'product',
		);

		printf(
			'<script id="slp-config" type="application/json">%s</script>' . "\n",
			wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);
	}

	/**
	 * دکمه درون‌خطی (زیر خلاصه محصول یا کنار سبد خرید).
	 *
	 * @return void
	 */
	public static function render_button() {
		$config = self::config();

		if ( ! $config ) {
			return;
		}

		$settings = SLP_Settings::get_all();
		$label    = SLP_I18N::translate_string( 'button_label', $settings['button_label'] );
		$teaser   = SLP_I18N::translate_string( 'teaser_text', $settings['teaser_text'] );
		$types    = SLP_Detector::types();
		$type_fa  = $types[ $config['type'] ]['fa'] ?? '';

		?>
		<div class="slp-cta" data-slp-cta style="--slp-accent:<?php echo esc_attr( $settings['accent'] ); ?>;--slp-accent-2:<?php echo esc_attr( $settings['accent2'] ); ?>">
			<button type="button" class="slp-cta__btn" data-slp-open>
				<span class="slp-cta__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
						<path d="M4 8V6a2 2 0 0 1 2-2h2M20 8V6a2 2 0 0 0-2-2h-2M4 16v2a2 2 0 0 0 2 2h2M20 16v2a2 2 0 0 1-2 2h-2"/>
						<circle cx="12" cy="12" r="3.2"/>
					</svg>
				</span>
				<span class="slp-cta__text"><?php echo esc_html( $label ); ?></span>
			</button>
			<?php if ( $teaser ) : ?>
				<span class="slp-cta__teaser"><?php echo esc_html( $teaser ); ?></span>
			<?php endif; ?>
			<?php if ( $type_fa ) : ?>
				<span class="slp-cta__badge"><?php echo esc_html( $type_fa ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * دکمه شناور پایین صفحه.
	 *
	 * @return void
	 */
	public static function render_floating() {
		$config = self::config();

		if ( ! $config ) {
			return;
		}

		$settings = SLP_Settings::get_all();
		$label    = SLP_I18N::translate_string( 'button_label', $settings['button_label'] );

		?>
		<button type="button" class="slp-fab" data-slp-open style="--slp-accent:<?php echo esc_attr( $settings['accent'] ); ?>;--slp-accent-2:<?php echo esc_attr( $settings['accent2'] ); ?>">
			<span class="slp-cta__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
					<path d="M4 8V6a2 2 0 0 1 2-2h2M20 8V6a2 2 0 0 0-2-2h-2M4 16v2a2 2 0 0 0 2 2h2M20 16v2a2 2 0 0 1-2 2h-2"/>
					<circle cx="12" cy="12" r="3.2"/>
				</svg>
			</span>
			<span><?php echo esc_html( $label ); ?></span>
		</button>
		<?php
	}

	/**
	 * نوار چسبیده پایین (فقط موبایل).
	 *
	 * @return void
	 */
	public static function render_sticky() {
		$config = self::config();

		if ( ! $config ) {
			return;
		}

		$settings = SLP_Settings::get_all();
		$label    = SLP_I18N::translate_string( 'button_label', $settings['button_label'] );

		?>
		<div class="slp-sticky" data-slp-sticky>
			<button type="button" class="slp-sticky__btn" data-slp-open>
				<span class="slp-cta__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
						<path d="M4 8V6a2 2 0 0 1 2-2h2M20 8V6a2 2 0 0 0-2-2h-2M4 16v2a2 2 0 0 0 2 2h2M20 16v2a2 2 0 0 1-2 2h-2"/>
						<circle cx="12" cy="12" r="3.2"/>
					</svg>
				</span>
				<span><?php echo esc_html( $label ); ?></span>
			</button>
		</div>
		<?php
	}

	/**
	 * شورت‌کد دکمه: [saba_proof id="123"]
	 *
	 * روی صفحه محصول، شناسه اختیاری است و از محصول جاری خوانده می‌شود.
	 * روی برگه‌های دیگر باید شناسه داده شود.
	 *
	 * @param array $atts مشخصه‌های شورت‌کد.
	 * @return string
	 */
	public static function shortcode_button( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'saba_proof'
		);

		$product_id = absint( $atts['id'] );

		if ( ! $product_id && function_exists( 'is_product' ) && is_product() ) {
			$product_id = (int) get_queried_object_id();
		}

		$config = $product_id ? SLP_Detector::config_for( $product_id ) : false;

		if ( ! $config ) {
			if ( current_user_can( 'manage_woocommerce' ) ) {
				return '<p class="slp-admin-hint">برای نمایش دکمه پروف روی این برگه، شناسه محصول را مشخص کنید: <code>[saba_proof id="123"]</code></p>';
			}

			return '';
		}

		// پیکربندی را برای مودال و payload پایین صفحه ثبت می‌کنیم.
		self::set_config( $config );
		self::assets();

		ob_start();
		self::render_button();

		return (string) ob_get_clean();
	}

	/**
	 * پوسته مودال پروف.
	 * متن‌ها با data-i18n پر می‌شوند تا تغییر زبان فوری باشد.
	 *
	 * @param array|null $config_override پیکربندی دستی (برای صفحه اپلیکیشن).
	 * @return void
	 */
	public static function render_modal( $config_override = null ) {
		$config = is_array( $config_override ) ? $config_override : self::config();

		if ( ! $config ) {
			return;
		}

		$settings = SLP_Settings::get_all();
		$types    = SLP_Detector::types();
		?>
		<div class="slp-modal" id="slp-modal" aria-hidden="true"
			data-type="<?php echo esc_attr( $config['type'] ); ?>"
			data-audience="<?php echo esc_attr( $config['audience'] ); ?>"
			style="--slp-accent:<?php echo esc_attr( $settings['accent'] ); ?>;--slp-accent-2:<?php echo esc_attr( $settings['accent2'] ); ?>;--slp-radius:<?php echo esc_attr( (int) $settings['radius'] ); ?>px">

			<div class="slp-modal__backdrop" data-slp-close></div>

			<div class="slp-panel" role="dialog" aria-modal="true" aria-labelledby="slp-modal-title">

				<header class="slp-panel__bar">
					<div class="slp-panel__brand">
						<img src="<?php echo esc_url( SLP_URL . 'assets/img/brand-icon.svg' ); ?>" alt="" width="28" height="28">
						<div>
							<strong id="slp-modal-title">صبا لایو پروف</strong>
							<span data-i18n="brand_sub">پروف مجازی با دوربین زنده</span>
						</div>
					</div>

					<div class="slp-panel__tools">
						<button type="button" class="slp-lang" data-slp-lang title="تغییر زبان">EN</button>
						<button type="button" class="slp-iconbtn" data-slp-close data-i18n-aria="close" aria-label="بستن">
							<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
						</button>
					</div>
				</header>

				<!-- گام ۱: رضایت و شروع -->
				<section class="slp-step slp-step--consent" data-step="consent">
					<div class="slp-consent" data-slp-drop-photo>
						<div class="slp-consent__art" aria-hidden="true">
							<img src="<?php echo esc_url( SLP_URL . 'assets/img/brand-icon.svg' ); ?>" alt="" width="76" height="76">
						</div>
						<h2 data-i18n="consent_title">با دوربینت پرو کن</h2>
						<p class="slp-consent__product" data-slp-product-name><?php echo esc_html( $config['name'] ); ?></p>
						<p class="slp-consent__privacy" data-slp-privacy><?php echo esc_html( $settings['privacy_text'] ); ?></p>

						<button type="button" class="slp-btn slp-btn--primary" data-slp-start data-i18n="start_camera">روشن کردن دوربین</button>

						<?php if ( $settings['allow_upload'] ) : ?>
							<button type="button" class="slp-btn slp-btn--ghost" data-slp-upload data-i18n="use_photo">استفاده از عکس</button>
							<input type="file" accept="image/*" hidden data-slp-file>
						<?php endif; ?>

						<?php if ( $settings['allow_user_garment'] ) : ?>
							<button type="button" class="slp-btn slp-btn--ghost" data-slp-garment data-i18n="own_garment_open">انتخاب تصویر لباس</button>
							<input type="file" accept="image/*" hidden data-slp-garment-file>
						<?php endif; ?>

						<?php if ( $settings['allow_upload'] ) : ?>
							<p class="slp-consent__drop" data-i18n="drop_photo">عکس را همین‌جا رها کن</p>
						<?php endif; ?>

						<button type="button" class="slp-btn slp-btn--text" data-slp-close data-i18n="later">فعلاً نه</button>

						<p class="slp-consent__badge" data-i18n="onsite">پردازش روی گوشی خودت — هیچ عکسی ارسال نمی‌شود</p>
						<p class="slp-consent__type"><?php echo esc_html( $types[ $config['type'] ]['fa'] ?? '' ); ?></p>
					</div>
				</section>

				<!-- گام ۲: صحنه دوربین -->
				<section class="slp-step slp-step--stage" data-step="stage">
					<div class="slp-stage">
						<canvas class="slp-stage__canvas" data-slp-canvas></canvas>

						<div class="slp-stage__loading" data-slp-loading>
							<div class="slp-spinner" aria-hidden="true"></div>
							<p data-i18n="loading" data-slp-loading-text>موتور پروف آماده می‌شود…</p>
							<div class="slp-progress"><span data-slp-progress></span></div>
						</div>

						<div class="slp-stage__hint" data-slp-hint data-i18n="align">کمی عقب برو تا شانه‌هایت داخل کادر باشد.</div>

						<div class="slp-stage__chips">
							<span class="slp-chip slp-chip--live" data-slp-status>در حال جست‌وجوی بدن…</span>
							<span class="slp-chip" data-slp-audience-chip></span>
						</div>

						<div class="slp-stage__zoom" data-slp-zoom>
							<button type="button" class="slp-zoom__btn" data-slp-zoom-out aria-label="کوچک‌تر">−</button>
							<button type="button" class="slp-zoom__btn" data-slp-zoom-in aria-label="بزرگ‌تر">+</button>
						</div>
					</div>

					<div class="slp-toolbar">
						<button type="button" class="slp-tool" data-slp-flip>
							<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h4l2-3h6l2 3h4v12H3z"/><circle cx="12" cy="13" r="3.2"/></svg>
							<span data-i18n="flip">چرخش دوربین</span>
						</button>

						<button type="button" class="slp-shutter" data-slp-capture aria-label="گرفتن عکس">
							<span></span>
						</button>

						<button type="button" class="slp-tool" data-slp-upload-stage>
							<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="8.5" cy="9.5" r="1.6"/><path d="m21 16-5-5-9 9"/></svg>
							<span data-i18n="photo">عکس</span>
						</button>
					</div>

					<div class="slp-sheet" data-slp-sheet hidden>
						<div class="slp-sheet__head">
							<strong data-i18n="adjust">تنظیم دقیق</strong>
							<button type="button" class="slp-iconbtn" data-slp-sheet-close aria-label="بستن">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
							</button>
						</div>

						<label class="slp-range">
							<span data-i18n="scale">عرض</span>
							<input type="range" min="-40" max="60" step="1" value="0" data-slp-range="scale">
						</label>
						<label class="slp-range">
							<span data-i18n="move_y">بالا/پایین</span>
							<input type="range" min="-40" max="40" step="1" value="0" data-slp-range="offsetY">
						</label>
						<label class="slp-range">
							<span data-i18n="move_x">چپ/راست</span>
							<input type="range" min="-40" max="40" step="1" value="0" data-slp-range="offsetX">
						</label>
						<label class="slp-range">
							<span data-i18n="opacity">شفافیت</span>
							<input type="range" min="50" max="100" step="1" value="98" data-slp-range="opacity">
						</label>

						<div class="slp-sheet__row" data-slp-audience-row>
							<span data-i18n="audience">مخاطب</span>
							<div class="slp-seg" data-slp-audience>
								<button type="button" data-value="women" data-i18n="women">زنانه</button>
								<button type="button" data-value="men" data-i18n="men">مردانه</button>
								<button type="button" data-value="kids" data-i18n="kids">بچگانه</button>
							</div>
						</div>

						<div class="slp-sheet__row" data-slp-colors-row hidden>
							<span data-i18n="color">رنگ</span>
							<div class="slp-colors" data-slp-colors></div>
						</div>

						<div class="slp-sheet__row" data-slp-zone-row hidden>
							<span data-i18n="garment_zone">نوع لباس</span>
							<select class="slp-select" data-slp-zone>
								<?php foreach ( SLP_Detector::zones() as $zone_key => $zone_label ) : ?>
									<option value="<?php echo esc_attr( $zone_key ); ?>" data-i18n="zone_<?php echo esc_attr( $zone_key ); ?>"><?php echo esc_html( $zone_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<?php if ( $settings['allow_user_garment'] ) : ?>
							<div class="slp-garment-drop" data-slp-drop-garment>
								<button type="button" class="slp-btn slp-btn--ghost" data-slp-garment data-i18n="change_garment">تعویض لباس</button>
								<span data-i18n="own_garment_hint">تصویر لباس را از گالری انتخاب کن؛ پس‌زمینه روشن خودکار حذف می‌شود.</span>
							</div>
						<?php endif; ?>

						<button type="button" class="slp-btn slp-btn--text" data-slp-reset data-i18n="reset">بازگشت به تنظیم اولیه</button>
					</div>

					<button type="button" class="slp-adjust-toggle" data-slp-sheet-open>
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="9" cy="7" r="2" fill="currentColor" stroke="none"/><circle cx="15" cy="12" r="2" fill="currentColor" stroke="none"/><circle cx="8" cy="17" r="2" fill="currentColor" stroke="none"/></svg>
						<span data-i18n="adjust_short">تنظیم</span>
					</button>
				</section>

				<!-- گام ۳: نتیجه -->
				<section class="slp-step slp-step--result" data-step="result">
					<div class="slp-result">
						<img class="slp-result__img" data-slp-result alt="نتیجه پروف">
						<div class="slp-result__actions">
							<button type="button" class="slp-btn slp-btn--primary" data-slp-retake data-i18n="retake">عکس دوباره</button>
							<?php if ( $settings['capture_download'] ) : ?>
								<a class="slp-btn slp-btn--ghost" data-slp-download download="saba-proof.jpg" data-i18n="save">ذخیره عکس</a>
								<button type="button" class="slp-btn slp-btn--ghost" data-slp-share data-i18n="share">اشتراک‌گذاری</button>
							<?php endif; ?>
						</div>
						<p class="slp-result__note" data-i18n="result_note">این تصویر فقط روی گوشی تو ساخته شده است.</p>
					</div>
				</section>

				<div class="slp-error" data-slp-error hidden>
					<p data-slp-error-text></p>
					<button type="button" class="slp-btn slp-btn--ghost" data-slp-retry data-i18n="retry">تلاش دوباره</button>
				</div>
			</div>
		</div>
		<?php
	}
}