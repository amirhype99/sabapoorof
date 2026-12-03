/**
 * دیکشنری رشته‌های رابط کاربری — فارسی پایه، انگلیسی زبان دوم.
 *
 * همه متن‌های داخل برنامه از این فایل خوانده می‌شوند تا تغییر زبان
 * بدون بارگذاری مجدد صفحه انجام شود. برای افزودن زبان سوم کافی است
 * یک کلید جدید (مثلاً 'ar') به شیء STRINGS اضافه شود.
 */

export const STRINGS = {
  fa: {
    brand_sub: 'پروف مجازی با دوربین زنده',
    close: 'بستن',
    consent_title: 'با دوربینت پرو کن',
    privacy:
      'دوربین فقط برای پیش‌نمایش روی گوشی خودت اجرا می‌شود. هیچ عکس یا ویدیویی ارسال یا ذخیره نمی‌شود.',
    start_camera: 'روشن کردن دوربین',
    use_photo: 'استفاده از عکس',
    later: 'فعلاً نه',
    onsite: 'پردازش روی گوشی خودت — هیچ عکسی ارسال نمی‌شود',
    loading: 'موتور پروف آماده می‌شود…',
    align: 'کمی عقب برو تا شانه‌هایت داخل کادر باشد.',
    flip: 'چرخش دوربین',
    photo: 'عکس',
    adjust: 'تنظیم دقیق',
    adjust_short: 'تنظیم',
    scale: 'عرض',
    move_x: 'چپ/راست',
    move_y: 'بالا/پایین',
    opacity: 'شفافیت',
    audience: 'مخاطب',
    color: 'رنگ',
    reset: 'بازگشت به تنظیم اولیه',
    retake: 'عکس دوباره',
    save: 'ذخیره عکس',
    share: 'اشتراک‌گذاری',
    result_note: 'این تصویر فقط روی گوشی تو ساخته شده است.',
    retry: 'تلاش دوباره',
    women: 'زنانه',
    men: 'مردانه',
    kids: 'بچگانه',
    unisex: 'بدون تفکیک',

    status_searching: 'در حال جست‌وجوی بدن…',
    status_tracking: 'بدن پیدا شد — لباس روی تو',
    status_manual: 'حالت دستی — لباس را با انگشت جابه‌جا کن',
    status_still: 'عکس بارگذاری شد',

    err_engine: 'موتور پروف بارگذاری نشد. اتصال اینترنت را بررسی کن و دوباره تلاش کن.',
    err_camera_denied: 'اجازه دسترسی به دوربین داده نشد. از تنظیمات مرورگر دوربین را مجاز کن یا از عکس استفاده کن.',
    err_no_camera: 'دوربینی روی این دستگاه پیدا نشد. می‌توانی از عکس استفاده کنی.',
    err_upload: 'این فایل به‌عنوان عکس خوانده نشد. فایل دیگری انتخاب کن.',
    err_garment: 'تصویر لباس خوانده نشد. یک فایل PNG یا JPG انتخاب کن.',
    err_generic: 'مشکلی پیش آمد. دوباره تلاش کن.',
    saved: 'عکس ذخیره شد',
    share_fail: 'اشتراک‌گذاری در این مرورگر پشتیبانی نمی‌شود؛ عکس را ذخیره کن.',
    loading_wasm: 'آماده‌سازی محاسبات…',
    loading_seg: 'آماده‌سازی جداسازی بدن…',
    loading_pose: 'آماده‌سازی تشخیص مفاصل…',
    loading_ready: 'آماده!',
    tap_hint: 'برای جابه‌جایی لباس، روی تصویر بکش',

    // بارگذاری تصویر توسط کاربر.
    own_garment: 'عکس لباس خودم',
    own_garment_title: 'عکس لباس خودت را بارگذاری کن',
    own_garment_hint: 'تصویر لباس را از گالری انتخاب کن؛ پس‌زمینه روشن خودکار حذف می‌شود.',
    own_garment_open: 'انتخاب تصویر لباس',
    garment_zone: 'نوع لباس',
    change_garment: 'تعویض لباس',
    custom_badge: 'لباس شما',
    drop_photo: 'عکس را همین‌جا رها کن',
    drop_active: 'رها کن تا بارگذاری شود',
    photo_source: 'عکسی که استفاده می‌شود',

    // نام نواحی بدن.
    zone_upper: 'بالاتنه',
    zone_outerwear: 'بالاپوش',
    zone_full: 'یکسره',
    zone_lower: 'پایین‌تنه',
    zone_eyewear: 'عینک',
    zone_headwear: 'کلاه',
    zone_shawl: 'شال و روسری',
    zone_neck: 'شال گردن',
    zone_necklace: 'گردنبند',
    zone_waist: 'کمربند',
    zone_footwear: 'کفش',
    zone_bag: 'کیف',
  },

  en: {
    brand_sub: 'Live camera virtual try-on',
    close: 'Close',
    consent_title: 'Try it on live',
    privacy:
      'The camera runs only on your device for preview. No photo or video is uploaded or stored.',
    start_camera: 'Turn on camera',
    use_photo: 'Use a photo',
    later: 'Not now',
    onsite: 'Processed on your device — nothing is uploaded',
    loading: 'Preparing the try-on engine…',
    align: 'Step back so your shoulders fit inside the frame.',
    flip: 'Flip camera',
    photo: 'Photo',
    adjust: 'Fine tune',
    adjust_short: 'Tune',
    scale: 'Width',
    move_x: 'Left / right',
    move_y: 'Up / down',
    opacity: 'Opacity',
    audience: 'Audience',
    color: 'Colour',
    reset: 'Reset to default',
    retake: 'Retake',
    save: 'Save photo',
    share: 'Share',
    result_note: 'This image was created only on your device.',
    retry: 'Try again',
    women: 'Women',
    men: 'Men',
    kids: 'Kids',
    unisex: 'Unisex',

    status_searching: 'Looking for your body…',
    status_tracking: 'Body found — garment fitted',
    status_manual: 'Manual mode — drag to position',
    status_still: 'Photo loaded',

    err_engine: 'The try-on engine could not load. Check your connection and retry.',
    err_camera_denied: 'Camera access was blocked. Allow it in your browser settings or use a photo.',
    err_no_camera: 'No camera found on this device. You can use a photo instead.',
    err_upload: 'That file could not be read as an image. Try another one.',
    err_garment: 'That garment image could not be read. Pick a PNG or JPG file.',
    err_generic: 'Something went wrong. Please try again.',
    saved: 'Photo saved',
    share_fail: 'Sharing is not supported in this browser — save the photo instead.',
    loading_wasm: 'Preparing compute…',
    loading_seg: 'Preparing body segmentation…',
    loading_pose: 'Preparing pose detection…',
    loading_ready: 'Ready!',
    tap_hint: 'Drag on the preview to move the garment',

    // User-supplied images.
    own_garment: 'My own garment',
    own_garment_title: 'Upload a photo of your garment',
    own_garment_hint: 'Pick the garment image from your gallery; a light background is removed automatically.',
    own_garment_open: 'Choose garment image',
    garment_zone: 'Garment type',
    change_garment: 'Change garment',
    custom_badge: 'Your garment',
    drop_photo: 'Drop a photo here',
    drop_active: 'Drop to load',
    photo_source: 'Photo in use',

    // Body zones.
    zone_upper: 'Top',
    zone_outerwear: 'Outerwear',
    zone_full: 'One-piece',
    zone_lower: 'Bottoms',
    zone_eyewear: 'Glasses',
    zone_headwear: 'Hat',
    zone_shawl: 'Shawl / scarf',
    zone_neck: 'Neck scarf',
    zone_necklace: 'Necklace',
    zone_waist: 'Belt',
    zone_footwear: 'Footwear',
    zone_bag: 'Bag',
  },
};

export const LANGS = [
  { code: 'fa', label: 'فارسی', short: 'فا', dir: 'rtl' },
  { code: 'en', label: 'English', short: 'EN', dir: 'ltr' },
];

let current = 'fa';

/**
 * تعیین زبان جاری.
 * @param {string} code کد زبان.
 */
export function setLang(code) {
  current = STRINGS[code] ? code : 'fa';
}

/** @returns {string} کد زبان جاری. */
export function getLang() {
  return current;
}

/** @returns {string} جهت نوشتار زبان جاری. */
export function dir() {
  return current === 'en' ? 'ltr' : 'rtl';
}

/** @returns {string} زبان دیگر برای کلید تغییر زبان. */
export function nextLang() {
  return current === 'fa' ? 'en' : 'fa';
}

/**
 * گرفتن رشته ترجمه‌شده.
 * @param {string} key کلید.
 * @returns {string}
 */
export function t(key) {
  const table = STRINGS[current] || STRINGS.fa;
  return table[key] ?? STRINGS.fa[key] ?? key;
}

/**
 * اعمال ترجمه روی همه عناصر دارای data-i18n داخل یک ریشه.
 * @param {HTMLElement} root ریشه.
 */
export function applyI18n(root) {
  root.querySelectorAll('[data-i18n]').forEach((el) => {
    const key = el.getAttribute('data-i18n');
    const value = t(key);

    if (value) {
      el.textContent = value;
    }
  });

  root.querySelectorAll('[data-i18n-aria]').forEach((el) => {
    el.setAttribute('aria-label', t(el.getAttribute('data-i18n-aria')));
  });
}

/**
 * تبدیل ارقام به فارسی برای نمایش.
 * @param {string|number} value مقدار.
 * @returns {string}
 */
export function num(value) {
  const text = String(value);

  if (current !== 'fa') {
    return text;
  }

  return text.replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
}