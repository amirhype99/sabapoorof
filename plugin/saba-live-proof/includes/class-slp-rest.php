<?php
/**
 * نقاط اتصال REST برای اپلیکیشن مستقل و ابزارهای تشخیص.
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس REST.
 */
class SLP_Rest {

	/**
	 * فضای نام مسیرها.
	 */
	const NS = 'slp/v1';

	/**
	 * اتصال قلاب‌ها.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * ثبت مسیرها.
	 *
	 * @return void
	 */
	public static function routes() {
		register_rest_route(
			self::NS,
			'/products',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'products' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'search' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'page'   => array(
						'type'              => 'integer',
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'type'              => 'integer',
						'default'           => 24,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/product/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'product' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/detect/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'detect' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * دسترسی مدیریت فروشگاه.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * فهرست محصولات فعال برای اپلیکیشن.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response
	 */
	public static function products( $request ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => min( 60, (int) $request['per_page'] ),
			'paged'          => max( 1, (int) $request['page'] ),
			'no_found_rows'  => false,
		);

		if ( '' !== $request['search'] ) {
			$args['s'] = $request['search'];
		}

		$query = new WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $id ) {
			$config = SLP_Detector::config_for( $id );

			if ( $config ) {
				$items[] = $config;
			}
		}

		return new WP_REST_Response(
			array(
				'items' => $items,
				'total' => (int) $query->found_posts,
				'pages' => (int) $query->max_num_pages,
			),
			200
		);
	}

	/**
	 * پیکربندی یک محصول.
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function product( $request ) {
		$id     = (int) $request['id'];
		$config = SLP_Detector::config_for( $id );

		if ( ! $config ) {
			return new WP_Error( 'slp_not_found', 'پروف برای این محصول فعال نیست.', array( 'status' => 404 ) );
		}

		return new WP_REST_Response( $config, 200 );
	}

	/**
	 * اجرای مجدد تشخیص برای یک محصول (ابزار مدیریتی).
	 *
	 * @param WP_REST_Request $request درخواست.
	 * @return WP_REST_Response
	 */
	public static function detect( $request ) {
		$id = (int) $request['id'];

		SLP_Detector::flush_stats();

		return new WP_REST_Response(
			array(
				'detection' => SLP_Detector::detect( $id ),
				'overlay'   => SLP_Detector::overlay_for( $id ),
				'enabled'   => SLP_Detector::is_enabled_for( $id ),
			),
			200
		);
	}
}