<?php
/**
 * Plugin Name:       صبا لایو پروف — Saba Live Proof
 * Plugin URI:        https://sabaporof.ir
 * Description:       افزونه پروف مجازی با دوربین زنده برای محصولات ووکامرس. نوع محصول و مخاطب (زن، مرد، کودک) به‌صورت خودکار تشخیص داده می‌شود و دکمه «پروف» به‌طور پیش‌فرض روی همه محصولات اضافه می‌شود.
 * Version:           1.0.3
 * Author:            صبا پروف
 * Author URI:        https://sabaporof.ir
 * Text Domain:       saba-live-proof
 * Domain Path:       /languages
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   10.9
 * License:           GPL-2.0-or-later
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

define( 'SLP_VERSION', '1.0.3' );
define( 'SLP_FILE', __FILE__ );
define( 'SLP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SLP_URL', plugin_dir_url( __FILE__ ) );
define( 'SLP_SLUG', 'saba-live-proof' );

require_once SLP_PATH . 'includes/class-slp-i18n.php';
require_once SLP_PATH . 'includes/class-slp-settings.php';
require_once SLP_PATH . 'includes/class-slp-detector.php';
require_once SLP_PATH . 'includes/class-slp-metabox.php';
require_once SLP_PATH . 'includes/class-slp-catalog.php';
require_once SLP_PATH . 'includes/class-slp-rest.php';
require_once SLP_PATH . 'includes/class-slp-frontend.php';
require_once SLP_PATH . 'includes/class-slp-app.php';

/**
 * راه‌اندازی افزونه پس از بارگذاری همه افزونه‌ها.
 *
 * @return void
 */
function slp_boot() {
	SLP_I18N::init();
	SLP_Settings::init();
	SLP_Metabox::init();
	SLP_Catalog::init();
	SLP_Rest::init();
	SLP_App::init();

	// بخش فروشگاه فقط زمانی فعال می‌شود که ووکامرس حاضر باشد.
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'slp_missing_woocommerce_notice' );
		return;
	}

	SLP_Frontend::init();
}
add_action( 'plugins_loaded', 'slp_boot' );

/**
 * هشدار نبودن ووکامرس در پیشخان مدیریت.
 *
 * @return void
 */
function slp_missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'افزونه «صبا لایو پروف» برای کار کردن به ووکامرس نیاز دارد. پس از نصب و فعال‌سازی ووکامرس، دکمه پروف روی صفحات محصول نمایش داده می‌شود.', 'saba-live-proof' );
	echo '</p></div>';
}

/**
 * مقادیر پیش‌فرض هنگام فعال‌سازی.
 *
 * @return void
 */
function slp_activate() {
	if ( false === get_option( SLP_Settings::OPTION ) ) {
		add_option( SLP_Settings::OPTION, SLP_Settings::defaults() );
	}

	// نسخه ذخیره‌شده برای مهاجرت‌های بعدی.
	if ( false === get_option( 'slp_version' ) ) {
		add_option( 'slp_version', SLP_VERSION );
	}
}
register_activation_hook( __FILE__, 'slp_activate' );

/**
 * اعلام سازگاری با جدول‌های سفارشی سفارش ووکامرس (HPOS).
 * افزونه هیچ داده‌ای از سفارش نمی‌خواند، اما این اعلام از هشدار ناسازگاری جلوگیری می‌کند.
 *
 * @return void
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SLP_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SLP_FILE, true );
		}
	}
);