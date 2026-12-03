<?php
/**
 * لایه چندزبانه: فارسی به‌عنوان زبان پایه و انگلیسی به‌عنوان زبان دوم.
 *
 * منطق انتخاب زبان (به ترتیب اولویت):
 *   1) کوکی slp_lang که با کلید زبان داخل برنامه ست می‌شود
 *   2) زبان جاری وردپرس/ووکامرس از طریق Polylang یا WPML
 *   3) تنظیم «زبان پیش‌فرض» در پیشخان (پیش‌فرض: فارسی)
 *
 * رشته‌های ثابت رابط کاربری برنامه داخل assets/js/i18n.js نگهداری می‌شوند
 * تا تغییر زبان بدون بارگذاری مجدد صفحه انجام شود. این کلاس فقط رشته‌های
 * سمت سرور (پیشخان، دکمه فروشگاه، پیام‌های خطا) و ثبت رشته‌ها برای مترجمان
 * را مدیریت می‌کند.
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * مدیریت زبان و رشته‌های متنی.
 */
class SLP_I18N {

	/**
	 * زبان‌های پشتیبانی‌شده.
	 *
	 * @return array<string,string>
	 */
	public static function languages() {
		return array(
			'fa' => 'فارسی',
			'en' => 'English',
		);
	}

	/**
	 * اتصال قلاب‌ها.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'init', array( __CLASS__, 'register_translatable_strings' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * بارگذاری فایل ترجمه استاندارد وردپرس (اختیاری، برای مترجمان).
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'saba-live-proof', false, dirname( plugin_basename( SLP_FILE ) ) . '/languages' );
	}

	/**
	 * ثبت رشته‌های قابل ترجمه برای Polylang و WPML.
	 * با این کار صاحب فروشگاه می‌تواند متن دکمه و پیام حریم خصوصی را
	 * برای هر زبان به‌صورت جداگانه ترجمه کند.
	 *
	 * @return void
	 */
	public static function register_translatable_strings() {
		$settings = SLP_Settings::get_all();
		$strings  = array(
			'button_label' => $settings['button_label'],
			'privacy_text' => $settings['privacy_text'],
			'teaser_text'  => $settings['teaser_text'],
		);

		if ( function_exists( 'pll_register_string' ) ) {
			foreach ( $strings as $name => $value ) {
				pll_register_string( 'slp_' . $name, $value, 'صبا لایو پروف' );
			}
		}

		if ( function_exists( 'icl_register_string' ) ) {
			foreach ( $strings as $name => $value ) {
				icl_register_string( 'saba-live-proof', 'slp_' . $name, $value );
			}
		}
	}

	/**
	 * خواندن رشته ثبت‌شده از Polylang/WPML در صورت وجود.
	 *
	 * @param string $name  نام رشته.
	 * @param string $value مقدار پیش‌فرض.
	 * @return string
	 */
	public static function translate_string( $name, $value ) {
		if ( function_exists( 'pll__' ) ) {
			return (string) pll__( $value );
		}

		if ( function_exists( 'icl_t' ) ) {
			return (string) icl_t( 'saba-live-proof', 'slp_' . $name, $value );
		}

		return $value;
	}

	/**
	 * تشخیص زبان جاری برنامه.
	 *
	 * @return string 'fa' یا 'en'
	 */
	public static function lang() {
		$allowed = array_keys( self::languages() );

		// ۱) انتخاب صریح کاربر داخل برنامه.
		if ( isset( $_COOKIE['slp_lang'] ) ) {
			$cookie = sanitize_key( wp_unslash( $_COOKIE['slp_lang'] ) );
			if ( in_array( $cookie, $allowed, true ) ) {
				return $cookie;
			}
		}

		// ۲) زبان جاری چندزبانه‌سازها.
		$locale = '';

		if ( function_exists( 'pll_current_language' ) ) {
			$locale = (string) pll_current_language( 'slug' );
		}

		if ( '' === $locale && has_filter( 'wpml_current_language' ) ) {
			$locale = (string) apply_filters( 'wpml_current_language', null );
		}

		if ( '' !== $locale ) {
			return ( 0 === strpos( strtolower( $locale ), 'en' ) ) ? 'en' : 'fa';
		}

		// ۳) تنظیم پیش‌فرض فروشگاه.
		$settings = SLP_Settings::get_all();
		$default  = $settings['default_lang'] ?? 'fa';

		return in_array( $default, $allowed, true ) ? $default : 'fa';
	}

	/**
	 * جهت نوشتار برای زبان جاری.
	 *
	 * @return string
	 */
	public static function direction() {
		return 'en' === self::lang() ? 'ltr' : 'rtl';
	}

	/**
	 * تبدیل ارقام لاتین به فارسی (برای نمایش زیباتر در رابط فارسی).
	 *
	 * @param string|int $value مقدار ورودی.
	 * @return string
	 */
	public static function num( $value ) {
		$value = (string) $value;

		if ( 'fa' !== self::lang() ) {
			return $value;
		}

		return str_replace(
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
			array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ),
			$value
		);
	}

	/**
	 * افزودن کلاس جهت نوشتار به تگ body.
	 *
	 * @param array $classes کلاس‌های فعلی.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$classes[] = 'slp-dir-' . self::direction();
		return $classes;
	}
}