<?php
/**
 * موتور تشخیص محصول: نوع پوشاک + مخاطب (زن، مرد، کودک).
 *
 * اصل طراحی: تشخیص «شفاف و قابل بازبینی» است، نه جعبه سیاه.
 *  - متن‌های محصول به ترتیب اولویت خوانده می‌شوند: دسته، برچسب، ویژگی، عنوان
 *  - کلیدواژه‌های بلندتر اول بررسی می‌شوند تا «شلوار جین» بر «جین» و
 *    «عینک آفتابی» بر «عینک» اولویت داشته باشد
 *  - نتیجه هر حدس در متاباکس محصول و در صفحه «کاتالوگ پروف» نمایش داده می‌شود
 *  - مدیر فروشگاه هر زمان می‌تواند نوع، مخاطب و تصویر روکش را دستی تعیین کند
 *
 * @package Saba_Live_Proof
 */

defined( 'ABSPATH' ) || exit;

/**
 * کلاس تشخیص.
 */
class SLP_Detector {

	/**
	 * کش درون‌درخواستی: هر محصول در یک درخواست فقط یک‌بار تشخیص داده می‌شود.
	 * صفحه کاتالوگ و آمار، تشخیص را چند بار برای یک محصول صدا می‌زنند؛
	 * این کش تعداد کوئری‌های تکراری را به یک‌سوم کاهش می‌دهد.
	 *
	 * @var array<string,mixed>
	 */
	protected static $memo = array();

	/**
	 * نوع‌های پوشاک و برچسب فارسی/انگلیسی آن‌ها.
	 *
	 * @return array<string,array{fa:string,en:string,zone:string}>
	 */
	public static function types() {
		return array(
			'upper'     => array(
				'fa'   => 'بالاتنه (تی‌شرت، شومیز، پیراهن آستین‌دار)',
				'en'   => 'Upper body (tee, shirt, blouse)',
				'zone' => 'upper',
			),
			'outerwear' => array(
				'fa'   => 'بالاپوش (مانتو، کت، کاپشن)',
				'en'   => 'Outerwear (manto, coat, jacket)',
				'zone' => 'outerwear',
			),
			'dress'     => array(
				'fa'   => 'لباس یکسره (پیراهن، سارافون)',
				'en'   => 'Dress / one-piece',
				'zone' => 'full',
			),
			'lower'     => array(
				'fa'   => 'پایین‌تنه (شلوار، دامن)',
				'en'   => 'Lower body (trousers, skirt)',
				'zone' => 'lower',
			),
			'eyewear'   => array(
				'fa'   => 'عینک (طبی و آفتابی)',
				'en'   => 'Glasses / sunglasses',
				'zone' => 'eyewear',
			),
			'headwear'  => array(
				'fa'   => 'کلاه (کپ، بافت، لبه‌دار)',
				'en'   => 'Hat / cap',
				'zone' => 'headwear',
			),
			'shawl'     => array(
				'fa'   => 'شال و روسری',
				'en'   => 'Shawl / headscarf',
				'zone' => 'shawl',
			),
			'neckwear'  => array(
				'fa'   => 'شال گردن و یقه',
				'en'   => 'Neck scarf / collar',
				'zone' => 'neck',
			),
			'necklace'  => array(
				'fa'   => 'گردنبند و آویز',
				'en'   => 'Necklace / pendant',
				'zone' => 'necklace',
			),
			'belt'      => array(
				'fa'   => 'کمربند',
				'en'   => 'Belt',
				'zone' => 'waist',
			),
			'footwear'  => array(
				'fa'   => 'کفش و کتانی',
				'en'   => 'Footwear',
				'zone' => 'footwear',
			),
			'bag'       => array(
				'fa'   => 'کیف و کوله',
				'en'   => 'Bag / backpack',
				'zone' => 'bag',
			),
			'accessory' => array(
				'fa'   => 'اکسسوری (گردنبند، کمربند، ساعت)',
				'en'   => 'Accessory (necklace, belt, watch)',
				'zone' => 'neck',
			),
			'unknown'   => array(
				'fa'   => 'تشخیص داده نشد',
				'en'   => 'Not detected',
				'zone' => 'upper',
			),
		);
	}

	/**
	 * نواحی بدن که موتور رندر پشتیبانی می‌کند.
	 *
	 * این فهرست همان کلیدهای PRESETS در engine.js است؛ برای انتخاب دستی نوع پوشاک
	 * (مثلاً وقتی کاربر تصویر لباس خودش را بارگذاری می‌کند) استفاده می‌شود.
	 *
	 * @return array<string,string>
	 */
	public static function zones() {
		return array(
			'upper'     => 'بالاتنه',
			'outerwear' => 'بالاپوش',
			'full'      => 'لباس یکسره',
			'lower'     => 'پایین‌تنه',
			'eyewear'   => 'عینک',
			'headwear'  => 'کلاه',
			'shawl'     => 'شال و روسری',
			'neck'      => 'شال گردن',
			'necklace'  => 'گردنبند',
			'waist'     => 'کمربند',
			'footwear'  => 'کفش',
			'bag'       => 'کیف',
		);
	}

	/**
	 * مخاطب‌های پشتیبانی‌شده.
	 *
	 * @return array<string,array{fa:string,en:string}>
	 */
	public static function audiences() {
		return array(
			'women'  => array(
				'fa' => 'زنانه',
				'en' => 'Women',
			),
			'men'    => array(
				'fa' => 'مردانه',
				'en' => 'Men',
			),
			'kids'   => array(
				'fa' => 'بچگانه',
				'en' => 'Children',
			),
			'unisex' => array(
				'fa' => 'بدون تفکیک',
				'en' => 'Unisex',
			),
		);
	}

	/**
	 * کلیدواژه‌های نوع پوشاک (فارسی و انگلیسی).
	 * ترتیب داخل آرایه مهم نیست؛ موتور خودش بلندترین کلیدواژه را اول می‌آزماید.
	 *
	 * @return array<string,array<int,string>>
	 */
	public static function type_keywords() {
		return array(
			// عینک: «عینک آفتابی» و «عینک طبی» پیش از «عینک» بررسی می‌شوند.
			'eyewear'   => array( 'عینک آفتابی', 'عینک طبی', 'عینک', 'آفتابی', 'sunglasses', 'sunglass', 'eyeglasses', 'eyewear', 'glasses', 'spectacles' ),

			// شال و روسری: «شال گردن» به ناحیه گردن می‌رود، «شال/روسری» روی سر.
			'shawl'     => array( 'روسری', 'مقنعه', 'چادر', 'حجاب', 'شال', 'headscarf', 'hijab', 'dupatta' ),

			// شال گردن جدا از روسری است، چون جای رسم آن‌ها فرق دارد.
			'neckwear'  => array( 'شال گردن', 'یقه شال', 'شال یقه', 'scarf', 'neck scarf', 'neckwarmer' ),

			'necklace'  => array( 'گردنبند', 'آویز', 'مدال', 'پلاک گردن', 'necklace', 'pendant', 'locket' ),

			'belt'      => array( 'کمربند', 'belt', 'waist belt' ),

			'headwear'  => array( 'کلاه کپ', 'کلاه بافت', 'کلاه لبه‌دار', 'کلاه', 'کپ', 'هدگیر', 'هدبند', 'beanie', 'bucket hat', 'baseball cap', 'hat', 'cap', 'headband' ),

			'footwear'  => array( 'کفش ورزشی', 'کفش پیاده‌روی', 'نیم بوت', 'کفش', 'کتانی', 'صندل', 'بوت', 'دمپایی', 'جوراب', 'sneakers', 'sneaker', 'sandals', 'boots', 'boot', 'footwear', 'shoes', 'shoe', 'slippers' ),

			'bag'       => array( 'کیف دوشی', 'کیف دستی', 'کیف پول', 'کوله پشتی', 'کوله', 'بک پک', 'کیف', 'backpack', 'handbag', 'shoulder bag', 'crossbody', 'tote', 'bag' ),

			'accessory' => array( 'دستبند', 'گوشواره', 'انگشتر', 'ساعت مچی', 'جواهر', 'bracelet', 'earrings', 'earring', 'ring', 'wristwatch', 'watch', 'jewelry', 'jewellery', 'accessory' ),

			// پایین‌تنه: «شلوار جین» و «شلوارک» پیش از «شلوار».
			'lower'     => array( 'شلوار جین', 'شلوارک ورزشی', 'شلوارک', 'شلوار', 'دامن', 'لگ', 'ساپورت', 'trousers', 'trouser', 'jeans', 'jean', 'joggers', 'pants', 'pant', 'skirt', 'leggings', 'shorts' ),

			'outerwear' => array( 'کت بلند', 'پالتو', 'مانتو', 'کاپشن', 'بارانی', 'پارکا', 'بلیزر', 'ژاکت', 'سویشرت', 'هودی', 'کت', 'manto', 'mantou', 'overcoat', 'trench', 'parka', 'blazer', 'hoodie', 'sweatshirt', 'coat', 'jacket' ),

			'dress'     => array( 'لباس مجلسی', 'لباس عروس', 'لباس یکسره', 'سارافون', 'لباس', 'پیراهن', 'یکسره', 'dress', 'gown', 'jumpsuit', 'romper', 'abaya' ),

			'upper'     => array( 'تی‌شرت', 'تی شرت', 'تیشرت', 'شومیز', 'بلوز', 'پولوشرت', 'پیراهن مردانه', 'تاپ', 'shirt', 't-shirt', 'tshirt', 'tee', 'blouse', 'polo', 'top', 'tank', 'chemise' ),
		);
	}

	/**
	 * کلیدواژه‌های مخاطب.
	 *
	 * @return array<string,array<int,string>>
	 */
	public static function audience_keywords() {
		return array(
			'kids'  => array( 'بچگانه', 'کودکانه', 'دختربچه', 'پسربچه', 'کودکان', 'کودک', 'نوزاد', 'نوجوان', 'سیسمونی', 'children', 'child', 'kids', 'kid', 'toddler', 'baby', 'infant', 'junior', 'boys', 'girls' ),
			'women' => array( 'دخترانه', 'زنانه', 'بانوان', 'بانو', 'مادر', 'دختر', 'زن', 'womens', 'women', 'woman', 'ladies', 'lady', 'female', 'girls', 'girl', 'mother' ),
			'men'   => array( 'مردانه', 'پسرانه', 'آقایان', 'آقا', 'مرد', 'پسر', 'mens', 'men', 'man', 'male', 'boys', 'boy', 'gentlemen', 'father' ),
		);
	}

	/**
	 * یکسان‌سازی حروف فارسی/عربی و علائم برای تطبیق پایدار.
	 *
	 * @param string $text متن خام.
	 * @return string
	 */
	public static function normalise( $text ) {
		$text = (string) $text;

		// یکسان‌سازی ی/ک عربی و همزه‌ها.
		$text = str_replace(
			array( 'ي', 'ك', 'ۀ', 'ة', 'أ', 'إ', 'آ', 'ؤ', 'ى' ),
			array( 'ی', 'ک', 'ه', 'ه', 'ا', 'ا', 'ا', 'و', 'ی' ),
			$text
		);

		// نیم‌فاصله و جداکننده‌ها به فاصله تبدیل می‌شوند.
		$text = str_replace( array( "\u{200C}", "\u{200D}", '-', '_', '/', '(', ')', '،', '.', '|' ), ' ', $text );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$text = preg_replace( '/\s+/u', ' ', $text );

		return trim( (string) $text );
	}

	/**
	 * طول رشته با پشتیبانی از فارسی (و جایگزین ساده اگر mbstring نصب نباشد).
	 *
	 * @param string $text متن.
	 * @return int
	 */
	protected static function slen( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $text, 'UTF-8' ) : strlen( (string) $text );
	}

	/**
	 * جست‌وجوی زیررشته با پشتیبانی از فارسی.
	 *
	 * @param string $haystack متن.
	 * @param string $needle   عبارت.
	 * @return bool
	 */
	protected static function contains( $haystack, $needle ) {
		if ( '' === $needle ) {
			return false;
		}

		if ( function_exists( 'mb_strpos' ) ) {
			return false !== mb_strpos( $haystack, $needle, 0, 'UTF-8' );
		}

		return false !== strpos( $haystack, $needle );
	}

	/**
	 * آزمون یک کلیدواژه روی متن.
	 * کلیدواژه‌های لاتین با مرز واژه بررسی می‌شوند تا «top» با «stop» تطبیق پیدا نکند.
	 *
	 * @param string $haystack متن یکسان‌سازی‌شده.
	 * @param string $word     کلیدواژه یکسان‌سازی‌شده.
	 * @return bool
	 */
	protected static function matches( $haystack, $word ) {
		if ( '' === $word || '' === $haystack ) {
			return false;
		}

		if ( preg_match( '/^[a-z0-9 ]+$/', $word ) ) {
			return (bool) preg_match( '/\b' . preg_quote( $word, '/' ) . '\b/u', $haystack );
		}

		return self::contains( $haystack, $word );
	}

	/**
	 * متن‌هایی که باید بازرسی شوند، به ترتیب اعتبار.
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array<int,array{text:string,source:string,weight:float}>
	 */
	protected static function buckets( $product_id ) {
		$buckets = array();

		// ۱) دسته‌بندی‌ها به همراه دسته‌های والد (ساختار درختی فروشگاه‌ها را پوشش می‌دهد).
		$terms = wp_get_post_terms( $product_id, 'product_cat' );
		if ( ! is_wp_error( $terms ) && $terms ) {
			$names = array();
			foreach ( $terms as $term ) {
				$names[] = $term->name;

				$ancestors = get_ancestors( $term->term_id, 'product_cat', 'taxonomy' );
				foreach ( $ancestors as $ancestor_id ) {
					$ancestor = get_term( $ancestor_id, 'product_cat' );
					if ( $ancestor && ! is_wp_error( $ancestor ) ) {
						$names[] = $ancestor->name;
					}
				}
			}

			$buckets[] = array(
				'text'   => implode( ' ', array_unique( $names ) ),
				'source' => 'category',
				'weight' => 0.95,
			);
		}

		// ۲) برچسب‌ها.
		$tags = wp_get_post_terms( $product_id, 'product_tag', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $tags ) && $tags ) {
			$buckets[] = array(
				'text'   => implode( ' ', $tags ),
				'source' => 'tag',
				'weight' => 0.85,
			);
		}

		// ۳) ویژگی‌های محصول (نام و مقدار).
		$attrs = get_post_meta( $product_id, '_product_attributes', true );
		if ( is_array( $attrs ) ) {
			$values = wp_list_pluck( $attrs, 'value' );
			$names  = wp_list_pluck( $attrs, 'name' );

			$buckets[] = array(
				'text'   => implode( ' ', array_merge( $values, $names ) ),
				'source' => 'attribute',
				'weight' => 0.75,
			);
		}

		// ۴) عنوان محصول (کم‌اعتبارترین منبع، چون تبلیغاتی است).
		$buckets[] = array(
			'text'   => get_the_title( $product_id ),
			'source' => 'title',
			'weight' => 0.60,
		);

		return $buckets;
	}

	/**
	 * ساخت جفت‌های «کلید ← کلیدواژه» و مرتب‌سازی بر اساس طول نزولی.
	 *
	 * @param array<string,array<int,string>> $map نقشه کلیدواژه‌ها.
	 * @return array<int,array{key:string,word:string}>
	 */
	protected static function sorted_pairs( $map ) {
		$pairs = array();

		foreach ( $map as $key => $words ) {
			foreach ( $words as $word ) {
				$word = self::normalise( $word );

				if ( '' !== $word ) {
					$pairs[] = array(
						'key'  => $key,
						'word' => $word,
					);
				}
			}
		}

		// کلیدواژه بلندتر = دقیق‌تر، پس امتیاز بالاتر می‌گیرد.
		usort(
			$pairs,
			static function ( $a, $b ) {
				return self::slen( $b['word'] ) <=> self::slen( $a['word'] );
			}
		);

		return $pairs;
	}

	/**
	 * اجرای یک نقشه کلیدواژه روی همه سبدها و انتخاب بهترین امتیاز.
	 *
	 * امتیاز = وزن منبع × ۱۰۰ + طول کلیدواژه؛ بنابراین یک تطبیق دقیق در
	 * عنوان محصول می‌تواند بر تطبیق کوتاه در دسته‌بندی پیروز شود.
	 *
	 * @param int                             $product_id شناسه محصول.
	 * @param array<string,array<int,string>> $map        نقشه کلیدواژه.
	 * @return array{key:string,score:float,source:string,term:string,confidence:float}
	 */
	protected static function scan( $product_id, $map ) {
		$pairs  = self::sorted_pairs( $map );
		$best   = array(
			'key'        => 'unknown',
			'score'      => 0.0,
			'source'     => 'none',
			'term'       => '',
			'confidence' => 0.0,
		);

		foreach ( self::buckets( $product_id ) as $bucket ) {
			$haystack = self::normalise( $bucket['text'] );

			if ( '' === $haystack ) {
				continue;
			}

			foreach ( $pairs as $pair ) {
				if ( ! self::matches( $haystack, $pair['word'] ) ) {
					continue;
				}

				$length = self::slen( $pair['word'] );
				$score  = ( $bucket['weight'] * 100 ) + $length;

				if ( $score > $best['score'] ) {
					$best = array(
						'key'        => $pair['key'],
						'score'      => $score,
						'source'     => $bucket['source'],
						'term'       => $pair['word'],
						'confidence' => $bucket['weight'],
					);
				}
			}
		}

		return $best;
	}

	/**
	 * تشخیص نوع پوشاک.
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array{type:string,source:string,term:string,confidence:float}
	 */
	public static function detect_type( $product_id ) {
		$result = self::scan( $product_id, self::type_keywords() );

		return array(
			'type'       => $result['key'],
			'source'     => $result['source'],
			'term'       => $result['term'],
			'confidence' => $result['confidence'],
		);
	}

	/**
	 * تشخیص مخاطب. اگر هیچ نشانه‌ای نبود، «بدون تفکیک» برمی‌گردد.
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array{audience:string,source:string,term:string,confidence:float}
	 */
	public static function detect_audience( $product_id ) {
		$result = self::scan( $product_id, self::audience_keywords() );

		if ( 'unknown' === $result['key'] ) {
			$guess = self::audience_from_sizes( $product_id );

			if ( $guess ) {
				return array(
					'audience'   => 'kids',
					'source'     => 'size',
					'term'       => $guess,
					'confidence' => 0.65,
				);
			}

			return array(
				'audience'   => 'unisex',
				'source'     => 'none',
				'term'       => '',
				'confidence' => 0.0,
			);
		}

		return array(
			'audience'   => $result['key'],
			'source'     => $result['source'],
			'term'       => $result['term'],
			'confidence' => $result['confidence'],
		);
	}

	/**
	 * حدس بچگانه بودن از روی سایزها (مثلاً «۲-۳ سال» یا «4T»).
	 *
	 * @param int $product_id شناسه محصول.
	 * @return string عبارت پیدا‌شده یا رشته خالی.
	 */
	protected static function audience_from_sizes( $product_id ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			return '';
		}

		$haystack = '';

		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );

				if ( $child ) {
					$haystack .= ' ' . implode( ' ', $child->get_variation_attributes() );
				}
			}
		}

		$haystack .= ' ' . implode( ' ', $product->get_attributes() ? array_keys( $product->get_attributes() ) : array() );
		$haystack  = self::normalise( $haystack );

		// الگوی «۲-۳ سال» یا «2-3Y» یا سایزهای کودکانه.
		if ( preg_match( '/\b\d{1,2}\s*(?:-|تا)\s*\d{1,2}\s*(?:سال|ماه|y|m)\b/u', $haystack, $m ) ) {
			return $m[0];
		}

		if ( preg_match( '/\b(?:\d{1,2}\s*(?:t|y))\b/u', $haystack, $m ) ) {
			return $m[0];
		}

		if ( preg_match( '/\b(?:کودک|بچگانه|baby|kids)\b/u', $haystack, $m ) ) {
			return $m[0];
		}

		return '';
	}

	/**
	 * رفع ابهام بین نوع و مخاطب.
	 *
	 * نمونه: «پیراهن» در دسته مردانه یعنی بالاتنه، در دسته زنانه یعنی لباس یکسره.
	 * «مانتو» همیشه بالاپوش است. «لباس» برای مردان معمولاً لباس کامل نیست.
	 *
	 * @param string $type     نوع تشخیص‌داده‌شده.
	 * @param string $audience مخاطب تشخیص‌داده‌شده.
	 * @return string نوع نهایی.
	 */
	protected static function disambiguate( $type, $audience ) {
		// «پیراهن» در دسته مردانه یعنی بالاتنه، نه لباس یکسره.
		if ( 'dress' === $type && 'men' === $audience ) {
			return 'upper';
		}

		return $type;
	}

	/**
	 * تشخیص کامل با اعمال بازنویسی‌های دستی و پیش‌فرض فروشگاه.
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array
	 */
	public static function detect( $product_id ) {
		$product_id = (int) $product_id;
		$memo_key   = 'detect_' . $product_id;

		if ( isset( self::$memo[ $memo_key ] ) ) {
			return self::$memo[ $memo_key ];
		}

		$type     = self::detect_type( $product_id );
		$audience = self::detect_audience( $product_id );

		// بازنویسی دستی نوع.
		$manual_type = (string) get_post_meta( $product_id, '_slp_type', true );
		if ( '' !== $manual_type && 'auto' !== $manual_type && array_key_exists( $manual_type, self::types() ) ) {
			$type = array(
				'type'       => $manual_type,
				'source'     => 'manual',
				'term'       => '',
				'confidence' => 1.0,
			);
		}

		// بازنویسی دستی مخاطب.
		$manual_audience = (string) get_post_meta( $product_id, '_slp_audience', true );
		if ( '' !== $manual_audience && 'auto' !== $manual_audience && array_key_exists( $manual_audience, self::audiences() ) ) {
			$audience = array(
				'audience'   => $manual_audience,
				'source'     => 'manual',
				'term'       => '',
				'confidence' => 1.0,
			);
		}

		// اگر مخاطب مشخص نشد، پیش‌فرض فروشگاه اعمال می‌شود.
		$settings = SLP_Settings::get_all();
		if ( 'unisex' === $audience['audience'] && ! empty( $settings['default_audience'] ) && 'unisex' !== $settings['default_audience'] ) {
			$audience['audience'] = $settings['default_audience'];
			$audience['source']   = 'store-default';
		}

		$type_name = self::disambiguate( $type['type'], $audience['audience'] );

		if ( 'unknown' === $type_name ) {
			$type_name = 'upper';
		}

		$types = self::types();

		$result = array(
			'type'              => $type_name,
			'zone'              => $types[ $type_name ]['zone'],
			'type_source'       => $type['source'],
			'type_term'         => $type['term'],
			'type_confidence'   => (float) $type['confidence'],
			'audience'          => $audience['audience'],
			'audience_source'   => $audience['source'],
			'audience_term'     => $audience['term'],
			'audience_confidence' => (float) $audience['confidence'],
		);

		self::$memo[ $memo_key ] = $result;

		return $result;
	}

	/**
	 * تصویر روکش محصول: اول تصویر اختصاصی، بعد تصویر شاخص محصول.
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array{url:string,source:string,id:int}
	 */
	public static function overlay_for( $product_id ) {
		$product_id = (int) $product_id;
		$memo_key   = 'overlay_' . $product_id;

		if ( isset( self::$memo[ $memo_key ] ) ) {
			return self::$memo[ $memo_key ];
		}

		$result = array(
			'url'    => '',
			'source' => 'none',
			'id'     => 0,
		);

		$overlay_id = (int) get_post_meta( $product_id, '_slp_overlay_id', true );

		if ( $overlay_id > 0 ) {
			$url = wp_get_attachment_image_url( $overlay_id, 'large' );

			if ( $url ) {
				$result = array(
					'url'    => $url,
					'source' => 'custom',
					'id'     => $overlay_id,
				);
			}
		}

		if ( '' === $result['url'] ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

			if ( $product ) {
				$image_id = (int) $product->get_image_id();

				if ( $image_id ) {
					$url = wp_get_attachment_image_url( $image_id, 'large' );

					if ( $url ) {
						$result = array(
							'url'    => $url,
							'source' => 'product-image',
							'id'     => $image_id,
						);
					}
				}
			}
		}

		self::$memo[ $memo_key ] = $result;

		return $result;
	}

	/**
	 * آیا این محصول باید دکمه پروف داشته باشد؟ (قواعد سراسری + تنظیم محصول)
	 *
	 * @param int $product_id شناسه محصول.
	 * @return bool
	 */
	public static function is_enabled_for( $product_id ) {
		$product_id = (int) $product_id;
		$memo_key   = 'enabled_' . $product_id;

		if ( isset( self::$memo[ $memo_key ] ) ) {
			return (bool) self::$memo[ $memo_key ];
		}

		$settings = SLP_Settings::get_all();

		if ( empty( $settings['enabled'] ) ) {
			return false;
		}

		$flag = (string) get_post_meta( $product_id, '_slp_enabled', true );

		if ( '0' === $flag ) {
			return false;
		}

		if ( '' === $flag && empty( $settings['auto_all'] ) ) {
			return false;
		}

		$excluded = array_map( 'intval', (array) $settings['exclude_cats'] );

		if ( $excluded ) {
			$cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );

			if ( ! is_wp_error( $cats ) && array_intersect( $excluded, array_map( 'intval', $cats ) ) ) {
				return false;
			}
		}

		// نوع‌هایی که مدیر فروشگاه غیرفعال کرده است (مثلاً کیف).
		$disabled_types = (array) $settings['disabled_types'];
		$detected       = self::detect( $product_id );

		if ( in_array( $detected['type'], $disabled_types, true ) ) {
			self::$memo[ $memo_key ] = false;
			return false;
		}

		$result                  = (bool) self::overlay_for( $product_id )['url'];
		self::$memo[ $memo_key ] = $result;

		return $result;
	}

	/**
	 * پیکربندی کامل یک محصول برای فرانت‌اند.
	 *
	 * @param int $product_id شناسه محصول.
	 * @return array|false
	 */
	public static function config_for( $product_id ) {
		if ( ! self::is_enabled_for( $product_id ) ) {
			return false;
		}

		$settings = SLP_Settings::get_all();
		$detected = self::detect( $product_id );
		$overlay  = self::overlay_for( $product_id );

		$tune_map = array(
			'scale'    => array( '_slp_scale', 0.0 ),
			'offsetX'  => array( '_slp_offset_x', 0.0 ),
			'offsetY'  => array( '_slp_offset_y', 0.0 ),
			'rotation' => array( '_slp_rotation', 0.0 ),
			'opacity'  => array( '_slp_opacity', 0.98 ),
		);

		$tune = array();

		foreach ( $tune_map as $key => $pair ) {
			$value        = get_post_meta( $product_id, $pair[0], true );
			$tune[ $key ] = ( '' === $value ) ? $pair[1] : (float) $value;
		}

		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

		return array(
			'id'         => (int) $product_id,
			'name'       => html_entity_decode( wp_strip_all_tags( get_the_title( $product_id ) ), ENT_QUOTES, 'UTF-8' ),
			'type'       => $detected['type'],
			'zone'       => $detected['zone'],
			'audience'   => $detected['audience'],
			'detection'  => $detected,
			'overlay'    => $overlay['url'],
			'source'     => $overlay['source'],
			'tune'       => $tune,
			// رنگ اختیاری لباس (فقط برای روکش‌های تک‌رنگ). اگر خالی باشد اعمال نمی‌شود.
			'tint'       => (string) sanitize_hex_color( (string) get_post_meta( $product_id, '_slp_tint', true ) ),
			'price'      => $product ? wp_strip_all_tags( $product->get_price_html() ) : '',
			'permalink'  => get_permalink( $product_id ),
			'sku'        => $product ? $product->get_sku() : '',
		);
	}

	/**
	 * آمار کاتالوگ برای داشبورد تحلیلی.
	 * نتیجه برای ۱۰ دقیقه کش می‌شود تا هر بار بارگذاری صفحه، فروشگاه را اسکن نکند.
	 *
	 * @param bool $force بازسازی کش.
	 * @return array
	 */
	public static function stats( $force = false ) {
		$cache_key = 'slp_catalog_stats';
		$cached    = get_transient( $cache_key );

		if ( ! $force && is_array( $cached ) ) {
			return $cached;
		}

		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => 600,
				'no_found_rows'  => true,
			)
		);

		$total      = count( $ids );
		$by_type    = array();
		$by_audience = array();
		$enabled    = 0;
		$no_overlay = 0;
		$confidence = 0.0;
		$low_conf   = 0;

		foreach ( $ids as $id ) {
			$detected = self::detect( $id );

			$by_type[ $detected['type'] ]             = ( $by_type[ $detected['type'] ] ?? 0 ) + 1;
			$by_audience[ $detected['audience'] ]     = ( $by_audience[ $detected['audience'] ] ?? 0 ) + 1;

			$confidence += $detected['type_confidence'];

			if ( $detected['type_confidence'] < 0.6 ) {
				$low_conf++;
			}

			if ( self::is_enabled_for( $id ) ) {
				$enabled++;
			}

			if ( '' === self::overlay_for( $id )['url'] ) {
				$no_overlay++;
			}
		}

		$stats = array(
			'total'      => $total,
			'enabled'    => $enabled,
			'coverage'   => $total > 0 ? round( ( $enabled / $total ) * 100, 1 ) : 0.0,
			'by_type'    => $by_type,
			'by_audience' => $by_audience,
			'no_overlay' => $no_overlay,
			'avg_conf'   => $total > 0 ? round( ( $confidence / $total ) * 100, 1 ) : 0.0,
			'low_conf'   => $low_conf,
			'generated'  => time(),
		);

		set_transient( $cache_key, $stats, 10 * MINUTE_IN_SECONDS );

		return $stats;
	}

	/**
	 * پاک کردن کش آمار (پس از تغییر تنظیمات یا بازنویسی دستی).
	 *
	 * @return void
	 */
	public static function flush_stats() {
		delete_transient( 'slp_catalog_stats' );

		// کش درون‌درخواستی هم باید پاک شود، وگرنه بعد از ویرایش دستی،
		// همان درخواست مقدار قدیمی را برمی‌گرداند.
		self::$memo = array();
	}
}