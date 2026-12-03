<?php
/**
 * نسخه اپلیکیشن: صفحه تمام‌صفحه پروف + مانیفست نصب (PWA).
 *
 * این بخش همان موتور افزونه را در قالبی مستقل از صفحه محصول اجرا می‌کند تا
 * فروشگاه بتواند «اپلیکیشن صبا لایو پروف» را روی دامنه خودش داشته باشد
 * (قابل نصب روی موبایل و دسکتاپ از طریق مرورگر).
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس اپلیکیشن.
 */
class SLP_App {

	/**
	 * گزینه ذخیره شناسه برگه اپلیکیشن.
	 */
	const PAGE_OPTION = 'slp_app_page_id';

	/**
	 * اتصال قلاب‌ها.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'saba_proof_app', array( __CLASS__, 'render' ) );
		add_action( 'init', array( __CLASS__, 'manifest' ), 5 );
		add_action( 'wp_head', array( __CLASS__, 'head_meta' ) );
		add_action( 'admin_post_slp_create_app_page', array( __CLASS__, 'create_page' ) );
	}

	/**
	 * تزریق تگ‌های نصب اپلیکیشن در head برگه اپلیکیشن.
	 *
	 * بدون لینک manifest، مرورگر هرگز پیشنهاد «افزودن به صفحه اصلی» نمی‌دهد.
	 *
	 * @return void
	 */
	public static function head_meta() {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_post();

		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'saba_proof_app' ) ) {
			return;
		}

		$settings = SLP_Settings::get_all();
		$start    = self::page_url();
		$start    = $start ? $start : home_url( '/' );
		$manifest = add_query_arg( 'slp_manifest', 1, $start );

		echo '<link rel="manifest" href="' . esc_url( $manifest ) . '">' . "\n";
		echo '<meta name="theme-color" content="' . esc_attr( $settings['accent'] ) . '">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( SLP_URL . 'assets/img/apple-touch-icon.png' ) . '">' . "\n";
		echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
		echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">' . "\n";
		echo '<meta name="apple-mobile-web-app-title" content="صبا پروف">' . "\n";
	}

	/**
	 * آدرس برگه اپلیکیشن (اگر ساخته شده باشد).
	 *
	 * @return string
	 */
	public static function page_url() {
		$page_id = (int) get_option( self::PAGE_OPTION, 0 );

		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return (string) get_permalink( $page_id );
		}

		return '';
	}

	/**
	 * ساخت برگه اپلیکیشن با یک کلیک.
	 *
	 * @return void
	 */
	public static function create_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}

		check_admin_referer( 'slp_create_app_page' );

		$existing = (int) get_option( self::PAGE_OPTION, 0 );

		if ( $existing && get_post( $existing ) ) {
			wp_safe_redirect( get_permalink( $existing ) );
			exit;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => 'اپلیکیشن صبا لایو پروف',
				'post_name'    => 'saba-live-proof',
				'post_content' => '[saba_proof_app]',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);

		if ( is_wp_error( $page_id ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=saba-live-proof' ) );
			exit;
		}

		update_option( self::PAGE_OPTION, (int) $page_id );

		wp_safe_redirect( get_permalink( $page_id ) );
		exit;
	}

	/**
	 * خروجی مانیفست نصب.
	 * آدرس: هر برگه‌ای + ?slp_manifest=1
	 *
	 * @return void
	 */
	public static function manifest() {
		if ( ! isset( $_GET['slp_manifest'] ) ) {
			return;
		}

		$settings = SLP_Settings::get_all();
		$start    = self::page_url();
		$start    = $start ? $start : home_url( '/' );

		$manifest = array(
			'name'             => 'صبا لایو پروف',
			'short_name'       => 'صبا پروف',
			'description'      => 'پروف مجازی با دوربین زنده برای همه محصولات فروشگاه',
			'lang'             => 'fa-IR',
			'dir'              => 'rtl',
			'start_url'        => $start,
			'scope'            => home_url( '/' ),
			'display'          => 'standalone',
			'orientation'      => 'portrait',
			'background_color' => '#0d0a14',
			'theme_color'      => $settings['accent'],
			'icons'            => array(
				array(
					'src'     => SLP_URL . 'assets/img/icon-192.png',
					'sizes'   => '192x192',
					'type'    => 'image/png',
					'purpose' => 'any',
				),
				array(
					'src'     => SLP_URL . 'assets/img/icon-512.png',
					'sizes'   => '512x512',
					'type'    => 'image/png',
					'purpose' => 'any',
				),
				array(
					'src'     => SLP_URL . 'assets/img/icon-512.png',
					'sizes'   => '512x512',
					'type'    => 'image/png',
					'purpose' => 'maskable',
				),
			),
		);

		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( $manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * رندر صفحه اپلیکیشن.
	 *
	 * @return string
	 */
	public static function render() {
		if ( ! post_type_exists( 'product' ) ) {
			return '<p>برای استفاده از اپلیکیشن، ووکامرس باید فعال باشد.</p>';
		}

		$settings = SLP_Settings::get_all();

		// بارگذاری همان دارایی‌های مودال.
		wp_enqueue_style( 'slp-tryon', SLP_URL . 'assets/css/tryon.css', array(), SLP_VERSION );
		wp_enqueue_script( 'slp-i18n', SLP_URL . 'assets/js/i18n.js', array(), SLP_VERSION, true );
		wp_enqueue_script( 'slp-garments', SLP_URL . 'assets/js/garments.js', array(), SLP_VERSION, true );
		wp_enqueue_script( 'slp-engine', SLP_URL . 'assets/js/engine.js', array( 'slp-garments' ), SLP_VERSION, true );
		wp_enqueue_script( 'slp-app', SLP_URL . 'assets/js/app.js', array( 'slp-engine', 'slp-i18n' ), SLP_VERSION, true );

		add_filter( 'script_loader_tag', array( 'SLP_Frontend', 'module_tag' ), 10, 3 );

		wp_add_inline_style(
			'slp-tryon',
			sprintf(
				':root{--slp-accent:%1$s;--slp-accent-2:%2$s;--slp-radius:%3$dpx}',
				esc_attr( $settings['accent'] ),
				esc_attr( $settings['accent2'] ),
				(int) $settings['radius']
			)
		);

		$ids      = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => 24,
				'no_found_rows'  => true,
			)
		);
		$products = array();

		foreach ( $ids as $id ) {
			$config = SLP_Detector::config_for( $id );

			if ( $config ) {
				$products[] = $config;
			}
		}

		$payload = array(
			'lang'   => SLP_I18N::lang(),
			'dir'    => 'en' === SLP_I18N::lang() ? 'ltr' : 'rtl',
			'brand'  => array(
				'name' => $settings['brand_text'],
				'icon' => SLP_URL . 'assets/img/brand-icon.svg',
			),
			'ui'     => array(
				'label'           => SLP_I18N::translate_string( 'button_label', $settings['button_label'] ),
				'teaser'          => SLP_I18N::translate_string( 'teaser_text', $settings['teaser_text'] ),
				'privacy'         => SLP_I18N::translate_string( 'privacy_text', $settings['privacy_text'] ),
				'allowUpload'     => (bool) $settings['allow_upload'],
				'allowUserGarment' => (bool) $settings['allow_user_garment'],
				'captureDownload' => (bool) $settings['capture_download'],
				'showAudience'    => true,
				'showType'        => true,
				'mirror'          => (bool) $settings['mirror_default'],
				'watermark'       => $settings['show_brand'] ? $settings['brand_text'] : '',
			),
			'engine' => array(
				'tasksVisionUrl' => $settings['tasks_vision_url'],
				'wasmBase'       => $settings['wasm_base'],
				'modelBase'      => $settings['model_base'],
				'segModel'       => $settings['seg_model'],
				'poseModel'      => $settings['pose_model'],
				'minConfidence'  => (float) $settings['min_confidence'],
				'smoothing'      => (float) $settings['smoothing'],
			),
			'assets' => array(
				'base' => SLP_URL . 'assets/',
			),
			'mode'   => 'app',
		);

		ob_start();
		?>
		<div class="slp-app" data-slp-app>
			<header class="slp-app__head">
				<img src="<?php echo esc_url( SLP_URL . 'assets/img/brand-icon.svg' ); ?>" alt="" width="40" height="40">
				<div>
					<strong>صبا لایو پروف</strong>
					<span>لباس را روی خودت ببین، قبل از خرید</span>
				</div>
			</header>

			<?php if ( $settings['allow_upload'] ) : ?>
				<p class="slp-app__lead">
					بدون انتخاب محصول هم می‌توانی دوربین را روشن کنی یا عکس خودت را بارگذاری کنی.
				</p>
			<?php endif; ?>

			<?php // دکمه پروف آزاد همیشه هست؛ دست‌کم دوربین بدون محصول کار می‌کند. ?>
			<button type="button" class="slp-btn slp-btn--primary slp-app__custom" data-slp-custom>
				پروف با دوربین یا لباس خودم
			</button>

			<?php if ( ! $products ) : ?>
				<p class="slp-app__empty">هنوز محصولی برای پروف آماده نیست. ابتدا از تنظیمات، پروف را فعال کنید.</p>
			<?php else : ?>
				<div class="slp-app__grid">
					<?php foreach ( $products as $item ) : ?>
						<button type="button" class="slp-card" data-slp-card="<?php echo esc_attr( wp_json_encode( $item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?>">
							<span class="slp-card__media">
								<img src="<?php echo esc_url( $item['overlay'] ); ?>" alt="" loading="lazy">
							</span>
							<span class="slp-card__name"><?php echo esc_html( $item['name'] ); ?></span>
							<span class="slp-card__cta">پروف کن</span>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<script id="slp-config" type="application/json"><?php echo wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		<?php

		SLP_Frontend::render_modal( $products ? $products[0] : self::fallback_config() );

		return (string) ob_get_clean();
	}

	/**
	 * پیکربندی پیش‌فرض برای وقتی که هنوز محصولی آماده پروف نیست.
	 *
	 * با این پیکربندی، مودال باز می‌شود و کاربر می‌تواند عکس خودش یا تصویر
	 * لباس خودش را بارگذاری کند (بارگذاری فقط در حافظه مرورگر).
	 *
	 * @return array
	 */
	protected static function fallback_config() {
		return array(
			'id'       => 0,
			'name'     => 'پروف آزاد',
			'type'     => 'upper',
			'zone'     => 'upper',
			'audience' => 'women',
			'overlay'  => '',
			'source'   => 'none',
			'tune'     => array(
				'scale'    => 0,
				'offsetX'  => 0,
				'offsetY'  => 0,
				'rotation' => 0,
				'opacity'  => 0.98,
			),
		);
	}
}