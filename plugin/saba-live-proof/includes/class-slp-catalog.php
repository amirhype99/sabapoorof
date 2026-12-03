<?php
/**
 * صفحه «کاتالوگ پروف»: نمایش تشخیص خودکار همه محصولات + آمار + عملیات گروهی.
 *
 * این صفحه قلب مدیریت افزونه است: مدیر فروشگاه در یک نگاه می‌بیند
 * موتور چه نوع و چه مخاطبی برای هر محصول حدس زده، کدام محصول روکش ندارد،
 * و می‌تواند ده‌ها محصول را یک‌جا فعال یا خاموش کند.
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس کاتالوگ.
 */
class SLP_Catalog {

	/**
	 * تعداد ردیف در هر صفحه.
	 */
	const PER_PAGE = 20;

	/**
	 * اتصال قلاب‌ها.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_slp_bulk', array( __CLASS__, 'handle_bulk' ) );
	}

	/**
	 * اجرای عملیات گروهی و بازگشت به همان صفحه (الگوی POST-Redirect-GET).
	 *
	 * @return void
	 */
	public static function handle_bulk() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}

		check_admin_referer( 'slp_bulk' );

		$action = isset( $_POST['slp_action'] ) ? sanitize_key( wp_unslash( $_POST['slp_action'] ) ) : '';
		$ids    = isset( $_POST['slp_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['slp_ids'] ) ) : array();
		$ids    = array_values( array_filter( $ids ) );
		$done   = 0;

		if ( ! $ids || ! $action ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'slp-catalog', 'slp_msg' => 'none' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		foreach ( $ids as $id ) {
			// فقط محصولات ووکامرس؛ جلوگیری از نوشتن متا روی انواع دیگر محتوا.
			if ( 'product' !== get_post_type( $id ) ) {
				continue;
			}

			switch ( $action ) {
				case 'enable':
					update_post_meta( $id, '_slp_enabled', '1' );
					$done++;
					break;

				case 'disable':
					update_post_meta( $id, '_slp_enabled', '0' );
					$done++;
					break;

				case 'redetect':
					// حذف بازنویسی‌های دستی تا تشخیص خودکار دوباره اعمال شود.
					delete_post_meta( $id, '_slp_type' );
					delete_post_meta( $id, '_slp_audience' );
					delete_post_meta( $id, '_slp_scale' );
					delete_post_meta( $id, '_slp_offset_x' );
					delete_post_meta( $id, '_slp_offset_y' );
					delete_post_meta( $id, '_slp_rotation' );
					delete_post_meta( $id, '_slp_opacity' );
					$done++;
					break;

				case 'inherit':
					delete_post_meta( $id, '_slp_enabled' );
					$done++;
					break;
			}
		}

		// تعیین گروهی مخاطب.
		$audience = isset( $_POST['slp_audience'] ) ? sanitize_key( wp_unslash( $_POST['slp_audience'] ) ) : '';

		if ( 'set_audience' === $action && array_key_exists( $audience, SLP_Detector::audiences() ) ) {
			foreach ( $ids as $id ) {
				update_post_meta( $id, '_slp_audience', $audience );
				$done++;
			}
		}

		SLP_Detector::flush_stats();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'slp-catalog',
					'slp_msg' => 'done',
					'count'   => $done,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * آمار کوتاه برای کارت‌های بالای صفحه.
	 *
	 * @param array $stats آمار کامل.
	 * @return void
	 */
	protected static function render_stats( $stats ) {
		$types     = SLP_Detector::types();
		$audiences = SLP_Detector::audiences();

		$cards = array(
			array(
				'label' => 'کل محصولات',
				'value' => SLP_I18N::num( $stats['total'] ),
				'note'  => 'محصول منتشرشده',
			),
			array(
				'label' => 'پوشش پروف',
				'value' => SLP_I18N::num( $stats['coverage'] ) . '٪',
				'note'  => SLP_I18N::num( $stats['enabled'] ) . ' محصول فعال',
			),
			array(
				'label' => 'اطمینان تشخیص',
				'value' => SLP_I18N::num( $stats['avg_conf'] ) . '٪',
				'note'  => SLP_I18N::num( $stats['low_conf'] ) . ' محصول نیازمند بازبینی',
			),
			array(
				'label' => 'بدون تصویر',
				'value' => SLP_I18N::num( $stats['no_overlay'] ),
				'note'  => 'محصول بدون تصویر شاخص',
			),
		);
		?>
		<div class="slp-stats">
			<?php foreach ( $cards as $card ) : ?>
				<div class="slp-stat">
					<span class="slp-stat__label"><?php echo esc_html( $card['label'] ); ?></span>
					<strong class="slp-stat__value"><?php echo esc_html( $card['value'] ); ?></strong>
					<span class="slp-stat__note"><?php echo esc_html( $card['note'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="slp-split">
			<div class="slp-card slp-card--tight">
				<h2>توزیع نوع پوشاک</h2>
				<?php
				arsort( $stats['by_type'] );
				$max = $stats['by_type'] ? max( $stats['by_type'] ) : 1;
				foreach ( $stats['by_type'] as $key => $count ) :
					$width = $max > 0 ? round( ( $count / $max ) * 100 ) : 0;
					?>
					<div class="slp-bar">
						<span class="slp-bar__label"><?php echo esc_html( $types[ $key ]['fa'] ?? $key ); ?></span>
						<span class="slp-bar__track"><span class="slp-bar__fill" style="width:<?php echo esc_attr( $width ); ?>%"></span></span>
						<span class="slp-bar__value"><?php echo esc_html( SLP_I18N::num( $count ) ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="slp-card slp-card--tight">
				<h2>توزیع مخاطب</h2>
				<?php
				arsort( $stats['by_audience'] );
				$max = $stats['by_audience'] ? max( $stats['by_audience'] ) : 1;
				foreach ( $stats['by_audience'] as $key => $count ) :
					$width = $max > 0 ? round( ( $count / $max ) * 100 ) : 0;
					?>
					<div class="slp-bar">
						<span class="slp-bar__label"><?php echo esc_html( $audiences[ $key ]['fa'] ?? $key ); ?></span>
						<span class="slp-bar__track"><span class="slp-bar__fill slp-bar__fill--alt" style="width:<?php echo esc_attr( $width ); ?>%"></span></span>
						<span class="slp-bar__value"><?php echo esc_html( SLP_I18N::num( $count ) ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * رندر صفحه کاتالوگ.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$stats = SLP_Detector::stats();

		// فیلترها.
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$cat      = isset( $_GET['cat'] ) ? absint( $_GET['cat'] ) : 0;
		$type     = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		$audience = isset( $_GET['audience'] ) ? sanitize_key( wp_unslash( $_GET['audience'] ) ) : '';
		$status   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$message  = isset( $_GET['slp_msg'] ) ? sanitize_key( wp_unslash( $_GET['slp_msg'] ) ) : '';
		$count    = isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 0;

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => 500,
			'no_found_rows'  => true,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		if ( $cat > 0 ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => array( $cat ),
				),
			);
		}

		// فیلترهای نوع/مخاطب/وضعیت محاسباتی‌اند و در پایگاه‌داده قابل فیلتر نیستند.
		// در نمای پیش‌فرض (بدون این فیلترها) صفحه‌بندی مستقیم انجام می‌شود تا
		// فروشگاه‌های بزرگ با هزاران محصول، صفحه کاتالوگ را قفل نکنند.
		$computed_filters = ( '' !== $type || '' !== $audience || '' !== $status );
		$rows             = array();

		if ( ! $computed_filters ) {
			$query = new WP_Query(
				array_merge(
					$args,
					array(
						'posts_per_page' => self::PER_PAGE,
						'paged'          => $paged,
						'no_found_rows'  => false,
					)
				)
			);

			foreach ( $query->posts as $id ) {
				$rows[] = array(
					'id'       => $id,
					'detected' => SLP_Detector::detect( $id ),
					'enabled'  => SLP_Detector::is_enabled_for( $id ),
					'overlay'  => SLP_Detector::overlay_for( $id ),
				);
			}

			$total_rows = (int) $query->found_posts;
			$pages      = max( 1, (int) $query->max_num_pages );
			$slice      = $rows;
		} else {
			$ids = get_posts( $args );

			foreach ( $ids as $id ) {
				$detected = SLP_Detector::detect( $id );
				$enabled  = SLP_Detector::is_enabled_for( $id );

				if ( '' !== $type && $detected['type'] !== $type ) {
					continue;
				}

				if ( '' !== $audience && $detected['audience'] !== $audience ) {
					continue;
				}

				if ( 'on' === $status && ! $enabled ) {
					continue;
				}

				if ( 'off' === $status && $enabled ) {
					continue;
				}

				if ( 'review' === $status && $detected['type_confidence'] >= 0.6 ) {
					continue;
				}

				$rows[] = array(
					'id'       => $id,
					'detected' => $detected,
					'enabled'  => $enabled,
					'overlay'  => SLP_Detector::overlay_for( $id ),
				);
			}

			$total_rows = count( $rows );
			$pages      = max( 1, (int) ceil( $total_rows / self::PER_PAGE ) );
			$slice      = array_slice( $rows, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE );
		}

		$paged = min( $paged, $pages );

		$types     = SLP_Detector::types();
		$audiences = SLP_Detector::audiences();
		$cats      = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 300,
			)
		);

		$base_url = admin_url( 'admin.php?page=slp-catalog' );
		?>
		<div class="wrap slp-wrap">
			<div class="slp-head">
				<div class="slp-head__brand">
					<img src="<?php echo esc_url( SLP_URL . 'assets/img/brand-icon.svg' ); ?>" alt="" width="44" height="44">
					<div>
						<h1>کاتالوگ پروف</h1>
						<p>تشخیص خودکار نوع پوشاک و مخاطب برای همه محصولات — قابل بازبینی و ویرایش</p>
					</div>
				</div>
				<div class="slp-head__actions">
					<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'slp-catalog', 'slp_refresh' => 1 ), admin_url( 'admin.php' ) ) ); ?>">به‌روزرسانی آمار</a>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=saba-live-proof' ) ); ?>">تنظیمات</a>
				</div>
			</div>

			<?php if ( 'done' === $message ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>عملیات روی <?php echo esc_html( SLP_I18N::num( $count ) ); ?> محصول انجام شد.</p>
				</div>
			<?php endif; ?>

			<?php
			if ( isset( $_GET['slp_refresh'] ) ) {
				// بازسازی کش آمار با پارامتر صریح.
				$stats = SLP_Detector::stats( true );
			}
			?>

			<?php self::render_stats( $stats ); ?>

			<form method="get" class="slp-filters">
				<input type="hidden" name="page" value="slp-catalog">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="جست‌وجوی محصول…">
				<select name="cat">
					<option value="0">همه دسته‌ها</option>
					<?php if ( ! is_wp_error( $cats ) ) : ?>
						<?php foreach ( $cats as $term ) : ?>
							<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $cat, (int) $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
				<select name="type">
					<option value="">همه نوع‌ها</option>
					<?php foreach ( $types as $key => $meta ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $meta['fa'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="audience">
					<option value="">همه مخاطب‌ها</option>
					<?php foreach ( $audiences as $key => $meta ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $audience, $key ); ?>><?php echo esc_html( $meta['fa'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="status">
					<option value="">همه وضعیت‌ها</option>
					<option value="on" <?php selected( $status, 'on' ); ?>>پروف فعال</option>
					<option value="off" <?php selected( $status, 'off' ); ?>>پروف خاموش</option>
					<option value="review" <?php selected( $status, 'review' ); ?>>نیازمند بازبینی</option>
				</select>
				<button class="button">اعمال فیلتر</button>
				<a class="button-link" href="<?php echo esc_url( $base_url ); ?>">پاک کردن</a>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="slp-table-form">
				<input type="hidden" name="action" value="slp_bulk">
				<?php wp_nonce_field( 'slp_bulk' ); ?>

				<div class="slp-bulk">
					<select name="slp_action">
						<option value="enable">فعال کردن پروف</option>
						<option value="disable">خاموش کردن پروف</option>
						<option value="inherit">بازگشت به تنظیم فروشگاه</option>
						<option value="redetect">تشخیص مجدد (حذف تنظیم دستی)</option>
						<option value="set_audience">تعیین مخاطب…</option>
					</select>
					<select name="slp_audience">
						<?php foreach ( $audiences as $key => $meta ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $meta['fa'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="button" type="submit">اجرا روی انتخاب‌شده‌ها</button>
					<span class="slp-bulk__count"><?php echo esc_html( SLP_I18N::num( $total_rows ) ); ?> محصول در این فیلتر</span>
				</div>

				<table class="wp-list-table widefat fixed striped slp-table">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column"><input type="checkbox" id="slp-all"></td>
							<th>محصول</th>
							<th>نوع تشخیص‌داده‌شده</th>
							<th>مخاطب</th>
							<th>اطمینان</th>
							<th>منبع تصویر</th>
							<th>وضعیت</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! $slice ) : ?>
							<tr><td colspan="7" class="slp-empty">محصولی با این فیلتر پیدا نشد.</td></tr>
						<?php endif; ?>

						<?php foreach ( $slice as $row ) : ?>
							<?php
							$id       = $row['id'];
							$detected = $row['detected'];
							$thumb    = get_the_post_thumbnail_url( $id, 'thumbnail' );
							$conf     = (int) round( $detected['type_confidence'] * 100 );
							$conf_cls = $conf >= 80 ? 'high' : ( $conf >= 60 ? 'mid' : 'low' );
							?>
							<tr>
								<th scope="row" class="check-column">
									<input type="checkbox" name="slp_ids[]" value="<?php echo esc_attr( $id ); ?>">
								</th>
								<td>
									<div class="slp-product">
										<?php if ( $thumb ) : ?>
											<img src="<?php echo esc_url( $thumb ); ?>" alt="" width="40" height="40">
										<?php else : ?>
											<span class="slp-product__ph"></span>
										<?php endif; ?>
										<div>
											<a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><strong><?php echo esc_html( get_the_title( $id ) ); ?></strong></a>
											<div class="slp-product__meta">#<?php echo esc_html( SLP_I18N::num( $id ) ); ?></div>
										</div>
									</div>
								</td>
								<td>
									<span class="slp-chip slp-chip--type"><?php echo esc_html( $types[ $detected['type'] ]['fa'] ?? $detected['type'] ); ?></span>
									<div class="slp-product__meta">
										<?php echo esc_html( $detected['type_term'] ? 'کلیدواژه: ' . $detected['type_term'] : 'بدون کلیدواژه' ); ?>
									</div>
								</td>
								<td><?php echo esc_html( $audiences[ $detected['audience'] ]['fa'] ?? $detected['audience'] ); ?></td>
								<td>
									<span class="slp-conf slp-conf--<?php echo esc_attr( $conf_cls ); ?>"><?php echo esc_html( SLP_I18N::num( $conf ) ); ?>٪</span>
								</td>
								<td>
									<?php
									if ( 'custom' === $row['overlay']['source'] ) {
										echo '<span class="slp-ok">روکش اختصاصی</span>';
									} elseif ( 'product-image' === $row['overlay']['source'] ) {
										echo '<span class="slp-warn">تصویر محصول</span>';
									} else {
										echo '<span class="slp-off">ندارد</span>';
									}
									?>
								</td>
								<td>
									<?php if ( $row['enabled'] ) : ?>
										<span class="slp-ok">فعال</span>
									<?php else : ?>
										<span class="slp-off">خاموش</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</form>

			<?php if ( $pages > 1 ) : ?>
				<div class="tablenav"><div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%', $base_url ),
								'format'    => '',
								'current'   => $paged,
								'total'     => $pages,
								'prev_text' => '‹',
								'next_text' => '›',
							)
						)
					);
					?>
				</div></div>
			<?php endif; ?>

			<p class="slp-footnote">
				حداکثر ۵۰۰ محصول در هر بار اسکن بررسی می‌شود. برای فروشگاه‌های بزرگ‌تر، از فیلتر دسته‌بندی استفاده کنید.
				تشخیص بر پایه دسته‌بندی، برچسب، ویژگی و عنوان انجام می‌شود و همیشه قابل بازنویسی دستی است.
			</p>
		</div>
		<?php
	}
}