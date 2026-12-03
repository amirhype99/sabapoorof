/**
 * رابط کاربری برنامه پروف صبا.
 *
 * این فایل هم داخل وردپرس (مودال روی صفحه محصول) و هم در نسخه اپلیکیشن مستقل
 * استفاده می‌شود. تفاوت دو حالت فقط در منبع «آیتم» است:
 *   - حالت محصول: تصویر واقعی محصول به‌عنوان روکش
 *   - حالت کتابخانه: لباس‌های برداری داخلی با امکان تغییر رنگ
 *
 * نکته امنیتی: هیچ داده‌ای به سرور فرستاده نمی‌شود؛ دوربین فقط محلی است.
 */

import { TryOnRenderer, createModels, loadTasksVision, keyOutImage } from './engine.js';
import { GARMENTS, findGarment, loadGarmentImage } from './garments.js';
import { applyI18n, setLang, t, dir, nextLang } from './i18n.js';

/* ---------- خواندن پیکربندی ---------- */

/**
 * پیکربندی چاپ‌شده توسط PHP.
 * @returns {object}
 */
function readConfig() {
  const node = document.getElementById('slp-config');

  if (!node) {
    return {};
  }

  try {
    return JSON.parse(node.textContent || '{}');
  } catch (err) {
    return {};
  }
}

const cfg = readConfig();

/* ---------- وضعیت ---------- */

const state = {
  item: null,
  zone: 'upper',
  audience: 'women',
  colors: [],
  color: '',
  isVector: false,
  canCapture: true,
  stream: null,
  video: null,
  renderer: null,
  models: null,
  modelsPromise: null,
  resultBlob: null,
  resultUrl: '',
  facing: 'user',
  step: 'consent',
  settling: 0,
  gesture: null,

  // لباسی که خود کاربر بارگذاری کرده است (فقط در حافظه همین دستگاه).
  custom: false,
  customName: '',
};

/** عناصر DOM پس از آماده شدن صفحه. */
let el = {};

/**
 * کش کردن عناصر رابط.
 * @returns {void}
 */
function cacheDom() {
  el = {
    modal: document.getElementById('slp-modal'),
    steps: Array.from(document.querySelectorAll('[data-step]')),
    canvas: document.querySelector('[data-slp-canvas]'),
    loading: document.querySelector('[data-slp-loading]'),
    loadingText: document.querySelector('[data-slp-loading-text]'),
    progress: document.querySelector('[data-slp-progress]'),
    hint: document.querySelector('[data-slp-hint]'),
    status: document.querySelector('[data-slp-status]'),
    audienceChip: document.querySelector('[data-slp-audience-chip]'),
    productName: document.querySelector('[data-slp-product-name]'),
    file: document.querySelector('[data-slp-file]'),
    resultImg: document.querySelector('[data-slp-result]'),
    error: document.querySelector('[data-slp-error]'),
    errorText: document.querySelector('[data-slp-error-text]'),
    sheet: document.querySelector('[data-slp-sheet]'),
    langBtn: document.querySelector('[data-slp-lang]'),
    colorsRow: document.querySelector('[data-slp-colors-row]'),
    colors: document.querySelector('[data-slp-colors]'),
    audienceRow: document.querySelector('[data-slp-audience-row]'),
    ranges: Array.from(document.querySelectorAll('[data-slp-range]')),

    // متن حریم خصوصی که مدیر فروشگاه تنظیم کرده است (نباید با متن پیش‌فرض بازنویسی شود).
    privacy: document.querySelector('[data-slp-privacy]'),

    // بارگذاری تصویر توسط کاربر.
    garmentFile: document.querySelector('[data-slp-garment-file]'),
    zoneRow: document.querySelector('[data-slp-zone-row]'),
    zoneSelect: document.querySelector('[data-slp-zone]'),
    dropPhoto: document.querySelector('[data-slp-drop-photo]'),
    dropGarment: document.querySelector('[data-slp-drop-garment]'),
  };
}

/* ---------- ابزارهای کوچک ---------- */

/**
 * نمایش پیام کوتاه پایین صفحه.
 * @param {string} message متن.
 * @returns {void}
 */
function toast(message) {
  let node = document.querySelector('.slp-toast');

  if (!node) {
    node = document.createElement('div');
    node.className = 'slp-toast';
    document.body.appendChild(node);
  }

  node.textContent = message;
  node.classList.add('is-visible');

  clearTimeout(node._timer);
  node._timer = setTimeout(() => node.classList.remove('is-visible'), 2600);
}

/**
 * ساخت تصویر از Blob.
 * @param {Blob} blob فایل.
 * @returns {Promise<HTMLImageElement>}
 */
function blobToImage(blob) {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(blob);
    const img = new Image();

    img.onload = () => {
      URL.revokeObjectURL(url);
      resolve(img);
    };
    img.onerror = () => {
      URL.revokeObjectURL(url);
      reject(new Error('image-decode'));
    };
    img.src = url;
  });
}

/**
 * بارگذاری تصویر از آدرس با تلاش برای CORS.
 * اگر CORS نبود، تصویر بدون دسترسی پیکسل بارگذاری می‌شود (پیش‌نمایش کار می‌کند
 * اما ذخیره عکس ممکن نیست) و همین موضوع به کاربر گفته می‌شود.
 *
 * @param {string} url آدرس تصویر.
 * @returns {Promise<{element: HTMLCanvasElement|HTMLImageElement, keyed: boolean, canvasSafe: boolean}>}
 */
async function loadOverlay(url) {
  try {
    const response = await fetch(url, { mode: 'cors', credentials: 'omit' });

    if (!response.ok) {
      throw new Error('http');
    }

    const blob = await response.blob();
    const img = await blobToImage(blob);
    const keyed = keyOutImage(img, { maxSide: 1100 });

    return { element: keyed.canvas, keyed: keyed.keyed, canvasSafe: true };
  } catch (err) {
    const img = await new Promise((resolve, reject) => {
      const node = new Image();
      node.onload = () => resolve(node);
      node.onerror = () => reject(new Error('image-load'));
      node.src = url;
    });

    return { element: img, keyed: false, canvasSafe: false };
  }
}

/* ---------- مراحل نمایش ---------- */

/**
 * تغییر گام نمایش.
 * @param {string} step نام گام.
 * @returns {void}
 */
function setStep(step) {
  state.step = step;

  el.steps.forEach((node) => {
    node.classList.toggle('is-active', node.getAttribute('data-step') === step);
  });

  if (el.error) {
    el.error.hidden = true;
  }
}

/**
 * نمایش خطا.
 * @param {string} key کلید ترجمه.
 * @returns {void}
 */
function showError(key) {
  if (!el.error) {
    toast(t(key));
    return;
  }

  el.errorText.textContent = t(key);
  el.error.hidden = false;
}

/* ---------- زبان ---------- */

/**
 * اعمال زبان روی کل رابط و ذخیره انتخاب.
 * @param {string} code کد زبان.
 * @returns {void}
 */
function applyLanguage(code) {
  setLang(code);
  applyI18n(el.modal || document);

  // جهت نوشتار فقط داخل مودال تنظیم می‌شود تا چیدمان قالب فروشگاه به‌هم نریزد.
  if (el.modal) {
    el.modal.setAttribute('dir', dir());
    el.modal.setAttribute('lang', code === 'en' ? 'en' : 'fa-IR');
    el.modal.classList.toggle('slp-dir-ltr', code === 'en');
    el.modal.classList.toggle('slp-dir-rtl', code !== 'en');
  } else {
    document.documentElement.setAttribute('dir', dir());
  }

  if (el.langBtn) {
    el.langBtn.textContent = code === 'fa' ? 'EN' : 'فا';
  }

  // ذخیره انتخاب برای بار بعد (کوکی برای سمت سرور، localStorage برای سمت کاربر).
  document.cookie = `slp_lang=${code};path=/;max-age=31536000;samesite=lax`;

  try {
    localStorage.setItem('slp_lang', code);
  } catch (err) {
    /* حالت خصوصی مرورگر */
  }

  updateStatusChip();
  updateAudienceChip();
}

/* ---------- آیتم جاری ---------- */

/**
 * بارگذاری لباس برداری از کتابخانه.
 * @param {string} id       شناسه لباس.
 * @param {string} color    رنگ.
 * @param {string} audience مخاطب.
 * @returns {Promise<void>}
 */
async function setVectorGarment(id, color, audience) {
  const garment = findGarment(id) || findGarment('tee');
  const paint = color || garment.palette[0];
  const image = await loadGarmentImage(garment, paint);

  state.zone = garment.zone;
  state.audience = audience || state.audience;
  state.isVector = true;
  state.custom = false;
  state.customName = '';
  state.colors = garment.palette;
  state.color = paint;

  if (state.renderer) {
    state.renderer.setZone(garment.zone);
    state.renderer.setAudience(state.audience);
    state.renderer.setGarment(image, (image.naturalHeight || 1) / (image.naturalWidth || 1));
    state.renderer.setTint('');
  }

  renderColors();
  syncZoneSelect();
  updateAudienceChip();
}

/**
 * آماده‌سازی آیتم محصول.
 * @param {object} product پیکربندی محصول.
 * @returns {Promise<void>}
 */
async function setProduct(product) {
  const overlay = await loadOverlay(product.overlay);

  state.zone = product.zone || 'upper';
  state.audience = product.audience || 'women';
  state.isVector = false;
  state.custom = false;
  state.customName = '';
  state.colors = [];
  state.canCapture = overlay.canvasSafe;

  if (state.renderer) {
    state.renderer.setZone(state.zone);
    state.renderer.setAudience(state.audience);
    state.renderer.setGarment(
      overlay.element,
      (overlay.element.height || overlay.element.naturalHeight || 1) /
        (overlay.element.width || overlay.element.naturalWidth || 1)
    );
    // رنگ اختیاری محصول (اگر مدیر فروشگاه ست کرده باشد).
    state.renderer.setTint(product.tint || '');
    state.renderer.tune = Object.assign({ scale: 0, offsetX: 0, offsetY: 0, rotation: 0, opacity: 0.98 }, product.tune || {});
  }

  if (el.productName) {
    el.productName.textContent = product.name || '';
  }

  if (el.hint) {
    el.hint.textContent = t('align');
  }

  renderColors();
  syncRanges();
  syncZoneSelect();
  updateAudienceChip();
}

/**
 * بارگذاری تصویر لباس توسط خود کاربر.
 *
 * فایل فقط در حافظه مرورگر می‌ماند؛ نه آپلود می‌شود و نه ذخیره.
 * پس‌زمینه روشن (عکس استودیویی) خودکار حذف و تصویر تنگ برش داده می‌شود.
 *
 * @param {File} file فایل انتخاب‌شده یا رهاشده.
 * @returns {Promise<void>}
 */
async function applyGarment(file) {
  let image;

  try {
    image = await blobToImage(file);
  } catch (err) {
    showError('err_garment');
    return;
  }

  const keyed = keyOutImage(image, { maxSide: 1200 });
  const base = keyed.canvas;
  const renderer = ensureRenderer();

  state.custom = true;
  state.isVector = false;
  state.colors = [];

  // نام فایل بدون پسوند، برای نمایش در نشان بالای صحنه.
  state.customName = (file.name || '').replace(/\.[^.]+$/, '').slice(0, 28);

  if (!state.item) {
    state.item = { custom: true };
  } else {
    state.item = { ...state.item, custom: true };
  }

  renderer.setZone(state.zone);
  renderer.setGarment(base, base.height / (base.width || 1));
  renderer.setTint('');
  renderer.setTune({ scale: 0, offsetX: 0, offsetY: 0, rotation: 0, opacity: 0.98 });

  if (el.productName && state.customName) {
    el.productName.textContent = state.customName;
  }

  renderColors();
  syncRanges();
  syncZoneSelect();
  updateAudienceChip();

  // لباس آماده شد ولی هنوز تصویری از کاربر نداریم؛ در گام رضایت می‌مانیم تا
  // کاربر دوربین را روشن کند یا عکس بدهد (رفتن به صحنه خالی بی‌معنی است).
  if ('stage' === state.step || 'result' === state.step) {
    settle(4);
  }

  ensureModels().catch(() => {});

  toast(t('custom_badge'));
}

/**
 * هم‌گام‌سازی فهرست نواحی بدن با وضعیت فعلی.
 * @returns {void}
 */
function syncZoneSelect() {
  if (!el.zoneSelect) {
    return;
  }

  el.zoneSelect.value = state.zone;

  // فهرست نوع لباس برای لباس بارگذاری‌شده همیشه نمایش داده می‌شود؛
  // در حالت عادی فقط اگر مدیر «کلید نوع پوشاک» را روشن کرده باشد.
  if (el.zoneRow) {
    const allowed = state.custom || (cfg.ui ? cfg.ui.showType !== false : false);
    el.zoneRow.hidden = !allowed;
  }
}

/* ---------- رنگ‌ها ---------- */

/**
 * ساخت دکمه‌های رنگ برای لباس برداری.
 * @returns {void}
 */
function renderColors() {
  if (!el.colors || !el.colorsRow) {
    return;
  }

  if (!state.isVector || !state.colors.length) {
    el.colorsRow.hidden = true;
    el.colors.innerHTML = '';
    return;
  }

  el.colorsRow.hidden = false;
  el.colors.innerHTML = '';

  state.colors.forEach((color) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'slp-color' + (color === state.color ? ' is-active' : '');
    button.style.setProperty('--swatch', color);
    button.setAttribute('aria-label', color);

    button.addEventListener('click', async () => {
      state.color = color;

      const garmentId = state.item ? state.item.id : 'tee';
      await setVectorGarment(garmentId, color, state.audience);
      settle();
    });

    el.colors.appendChild(button);
  });
}

/* ---------- برچسب‌ها ---------- */

/** به‌روزرسانی نشان وضعیت. */
function updateStatusChip() {
  if (!el.status) {
    return;
  }

  let key = 'status_searching';

  if (state.step === 'result') {
    key = 'status_tracking';
  } else if (state.renderer && state.renderer.manual) {
    key = 'status_manual';
  } else if (state.renderer && state.renderer.poseVisible) {
    key = 'status_tracking';
  } else if (state.item && state.item.still) {
    key = 'status_still';
  }

  el.status.textContent = t(key);
  el.status.classList.toggle('is-live', key === 'status_tracking');
}

/** به‌روزرسانی نشان مخاطب. */
function updateAudienceChip() {
  if (!el.audienceChip) {
    return;
  }

  const labels = { women: 'women', men: 'men', kids: 'kids', unisex: 'unisex' };
  el.audienceChip.textContent = t(labels[state.audience] || 'unisex');
  el.audienceChip.hidden = !state.audience || state.audience === 'unisex';
}

/**
 * اعمال دسترسی‌هایی که مدیر فروشگاه تعیین کرده است.
 *
 * اگر «بارگذاری عکس»، «تصویر لباس کاربر» یا «ذخیره نتیجه» خاموش باشد،
 * دکمه‌های مربوطه از رابط حذف می‌شوند تا کاربر گزینه‌ای را نبیند که کار نمی‌کند.
 *
 * @returns {void}
 */
function applyCapabilities() {
  const ui = cfg.ui || {};

  const hide = (selector) => {
    document.querySelectorAll(selector).forEach((node) => {
      node.hidden = true;
    });
  };

  if (ui.allowUpload === false) {
    hide('[data-slp-upload], [data-slp-upload-stage], .slp-consent__drop');
  }

  if (ui.allowUserGarment === false) {
    hide('[data-slp-garment], [data-slp-drop-garment]');
  }

  if (ui.captureDownload === false) {
    hide('[data-slp-download], [data-slp-share]');
  }
}

/* ---------- بوم ---------- */

/**
 * رسم چند فریم پشت‌سرهم تا حالت نرم شود (برای عکس ثابت).
 * @param {number} frames تعداد فریم.
 * @returns {void}
 */
function settle(frames = 14) {
  if (!state.renderer) {
    return;
  }

  cancelAnimationFrame(state.settling);

  const tick = () => {
    state.renderer.redraw();
    frames -= 1;

    if (frames > 0) {
      state.settling = requestAnimationFrame(tick);
    }
  };

  state.settling = requestAnimationFrame(tick);
}

/** هم‌گام‌سازی اسلایدرها با تنظیمات فعلی. */
function syncRanges() {
  if (!state.renderer) {
    return;
  }

  el.ranges.forEach((input) => {
    const key = input.getAttribute('data-slp-range');
    const value = key === 'opacity' ? Math.round(state.renderer.tune.opacity * 100) : state.renderer.tune[key];
    input.value = String(value);
  });
}

/* ---------- موتور و مدل‌ها ---------- */

/**
 * ساخت موتور در اولین استفاده.
 * @returns {TryOnRenderer}
 */
function ensureRenderer() {
  if (state.renderer) {
    return state.renderer;
  }

  state.renderer = new TryOnRenderer(el.canvas, {
    brand: cfg.ui ? cfg.ui.watermark : '',
    minConfidence: cfg.engine ? cfg.engine.minConfidence : 0.55,
    smoothing: cfg.engine ? cfg.engine.smoothing : 0.42,
    mirror: cfg.ui ? cfg.ui.mirror !== false : true,
    onStatus: () => updateStatusChip(),
  });

  return state.renderer;
}

/**
 * بارگذاری مدل‌ها تنها یک‌بار.
 * @returns {Promise<void>}
 */
function ensureModels() {
  if (state.modelsPromise) {
    return state.modelsPromise;
  }

  state.modelsPromise = (async () => {
    const progress = (value, label) => {
      if (el.progress) {
        el.progress.style.width = `${Math.round(value * 100)}%`;
      }

      if (el.loadingText) {
        const map = { wasm: 'loading_wasm', seg: 'loading_seg', pose: 'loading_pose', ready: 'loading_ready' };
        el.loadingText.textContent = t(map[label] || 'loading');
      }
    };

    const vision = await loadTasksVision(cfg.engine || {});
    const models = await createModels(vision, cfg.engine || {}, progress);

    state.models = models;
    ensureRenderer().setModels(models);

    if (el.loading) {
      el.loading.classList.add('is-done');
    }

    return models;
  })().catch((err) => {
    state.modelsPromise = null;

    if (el.loading) {
      el.loading.classList.add('is-done');
    }

    // موتور بالا نیامد: حالت دستی با موقعیت پیش‌فرض.
    ensureRenderer().setModels({ segmenter: null, pose: null });
    showError('err_engine');

    throw err;
  });

  return state.modelsPromise;
}

/* ---------- دوربین ---------- */

/**
 * روشن کردن دوربین و شروع حلقه رندر.
 * @returns {Promise<void>}
 */
async function startCamera() {
  try {
    state.stream = await navigator.mediaDevices.getUserMedia({
      audio: false,
      video: {
        facingMode: state.facing,
        width: { ideal: 1280 },
        height: { ideal: 720 },
      },
    });
  } catch (err) {
    const denied = err && (err.name === 'NotAllowedError' || err.name === 'SecurityError');
    showError(denied ? 'err_camera_denied' : 'err_no_camera');
    return;
  }

  if (!state.video) {
    state.video = document.createElement('video');
    state.video.playsInline = true;
    state.video.muted = true;
    state.video.setAttribute('playsinline', '');
  }

  state.video.srcObject = state.stream;

  // منتظر فراداده می‌مانیم؛ اگر پیش از آن resizeTo صدا زده شود، ابعاد صفر است
  // و بوم خالی می‌ماند (باگ کلاسیک دوربین روی برخی گوشی‌ها).
  if (!state.video.videoWidth) {
    await new Promise((resolve) => {
      const done = () => {
        state.video.removeEventListener('loadedmetadata', done);

        if (state.video.requestVideoFrameCallback) {
          state.video.requestVideoFrameCallback(() => resolve());
        } else {
          setTimeout(resolve, 60);
        }
      };

      state.video.addEventListener('loadedmetadata', done);
      setTimeout(resolve, 1500);
    });
  }

  try {
    await state.video.play();
  } catch (err) {
    /* برخی مرورگرها نیاز به تعامل دارند */
  }

  const renderer = ensureRenderer();
  renderer.resizeTo(state.video);
  renderer.setZone(state.zone);
  renderer.setAudience(state.audience);

  setStep('stage');

  if (el.loading) {
    el.loading.classList.remove('is-done');
  }

  renderer.start(state.video);

  // مدل‌ها در پس‌زمینه بارگذاری می‌شوند تا کاربر معطل نماند.
  ensureModels().catch(() => {});
}

/** خاموش کردن دوربین. */
function stopCamera() {
  if (state.stream) {
    state.stream.getTracks().forEach((track) => track.stop());
    state.stream = null;
  }

  if (state.renderer) {
    state.renderer.stop();
  }
}

/* ---------- عکس ثابت ---------- */

/**
 * شروع حالت عکس (فایل کاربر یا تصویر آماده).
 * @param {File|string} source فایل یا آدرس.
 * @returns {Promise<void>}
 */
async function startStill(source) {
  let image;

  try {
    if (typeof source === 'string') {
      const loaded = await loadOverlay(source);
      image = loaded.element;
    } else {
      image = await blobToImage(source);
    }
  } catch (err) {
    showError('err_upload');
    return;
  }

  stopCamera();

  const renderer = ensureRenderer();
  renderer.resizeTo(image);
  renderer.setZone(state.zone);
  renderer.setAudience(state.audience);

  // تصویر پایه را به‌عنوان منبع رسم معرفی می‌کنیم؛ لباس قبلی حفظ می‌شود.
  renderer.lastFrame = image;
  renderer.state = null;

  setStep('stage');
  settle(20);

  ensureModels().then(() => settle(24)).catch(() => {});
}

/* ---------- گرفتن و ذخیره ---------- */

/**
 * گرفتن عکس از فریم جاری.
 * @returns {Promise<void>}
 */
async function capture() {
  // بدون فریم (نه دوربین و نه عکس) چیزی برای ذخیره وجود ندارد.
  if (!state.renderer || !state.renderer.lastFrame) {
    toast(t('err_generic'));
    return;
  }

  try {
    const blob = await state.renderer.capture();

    if (state.resultUrl) {
      URL.revokeObjectURL(state.resultUrl);
    }

    state.resultBlob = blob;
    state.resultUrl = URL.createObjectURL(blob);

    if (el.resultImg) {
      el.resultImg.src = state.resultUrl;
    }

    const download = document.querySelector('[data-slp-download]');

    if (download) {
      download.href = state.resultUrl;
    }

    stopCamera();
    setStep('result');
  } catch (err) {
    // بوم آلوده (تصویر از دامنه دیگر بدون CORS).
    state.canCapture = false;
    toast(t('err_generic'));
  }
}

/** ذخیره عکس. */
function download() {
  if (!state.resultUrl) {
    return;
  }

  const link = document.createElement('a');
  link.href = state.resultUrl;
  link.download = 'saba-proof.jpg';
  link.click();

  toast(t('saved'));
}

/**
 * اشتراک‌گذاری عکس با Web Share.
 * @returns {Promise<void>}
 */
async function share() {
  if (!state.resultBlob) {
    return;
  }

  const file = new File([state.resultBlob], 'saba-proof.jpg', { type: 'image/jpeg' });

  if (navigator.canShare && navigator.canShare({ files: [file] })) {
    try {
      await navigator.share({ files: [file], title: 'Saba Live Proof' });
      return;
    } catch (err) {
      /* کاربر لغو کرد */
    }
  }

  toast(t('share_fail'));
}

/* ---------- باز کردن / بستن ---------- */

/**
 * باز کردن مودال برای یک آیتم.
 * @param {object} item آیتم.
 * @returns {Promise<void>}
 */
async function openItem(item) {
  if (!el.modal) {
    return;
  }

  state.item = item;
  state.audience = item.audience || 'women';

  ensureRenderer();

  // مودال پیش از بارگذاری تصویر باز می‌شود تا اگر تصویر محصول در دسترس نبود،
  // کاربر با صفحه‌ای بدون واکنش روبه‌رو نشود.
  el.modal.classList.add('is-open');
  el.modal.setAttribute('aria-hidden', 'false');
  document.body.classList.add('slp-locked');
  setStep('consent');

  try {
    if (item.vector) {
      await setVectorGarment(item.id, item.color, state.audience);
    } else if (item.customOnly) {
      // حالت «لباس خودم»: تا انتخاب فایل، صحنه خالی می‌ماند.
      state.custom = true;
      state.isVector = false;
      state.colors = [];

      const renderer = ensureRenderer();
      renderer.setZone(state.zone);
      renderer.setAudience(state.audience);

      if (el.productName) {
        el.productName.textContent = t('own_garment_title');
      }

      renderColors();
      syncZoneSelect();
    } else {
      await setProduct(item);
    }
  } catch (err) {
    // تصویر محصول بارگذاری نشد؛ حالت دستی با لباس خالی ادامه می‌دهد.
    showError('err_upload');
  }

  if (el.productName && item.name) {
    el.productName.textContent = item.name;
  }

  // مخفی کردن کلید نوع/مخاطب اگر تنظیمات اجازه نداده باشد.
  if (el.audienceRow) {
    el.audienceRow.hidden = cfg.ui ? cfg.ui.showAudience === false : false;
  }

  // نشان دادن مخاطب فعلی روی کلید سه‌حالته.
  document.querySelectorAll('[data-slp-audience] button').forEach((node) => {
    node.classList.toggle('is-active', node.getAttribute('data-value') === state.audience);
  });

  updateAudienceChip();
}

/** بستن مودال و آزادسازی منابع. */
function closeModal() {
  if (!el.modal) {
    return;
  }

  el.modal.classList.remove('is-open');
  el.modal.setAttribute('aria-hidden', 'true');
  document.body.classList.remove('slp-locked');

  stopCamera();

  if (state.resultUrl) {
    URL.revokeObjectURL(state.resultUrl);
    state.resultUrl = '';
    state.resultBlob = null;
  }

  setStep('consent');

  if (el.sheet) {
    el.sheet.hidden = true;
  }
}

/* ---------- کشیدن و انداختن ---------- */

/**
 * فعال کردن رها کردن فایل روی یک ناحیه.
 *
 * @param {HTMLElement|null} node   ناحیه هدف.
 * @param {Function}         onFile تابعی که فایل را می‌گیرد.
 * @returns {void}
 */
function bindDrop(node, onFile) {
  if (!node) {
    return;
  }

  const stop = (event) => {
    event.preventDefault();
    event.stopPropagation();
  };

  ['dragenter', 'dragover'].forEach((name) => {
    node.addEventListener(name, (event) => {
      stop(event);
      node.classList.add('is-dragover');
    });
  });

  ['dragleave', 'dragend'].forEach((name) => {
    node.addEventListener(name, (event) => {
      stop(event);
      node.classList.remove('is-dragover');
    });
  });

  node.addEventListener('drop', async (event) => {
    stop(event);
    node.classList.remove('is-dragover');

    const file = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0];

    if (file) {
      await onFile(file);
    }
  });
}

/* ---------- رویدادها ---------- */

/** اتصال همه رویدادها. */
function bindEvents() {
  // وقتی مودال باز است، رها کردن فایل بیرون نواحی مجاز نباید صفحه را ترک کند.
  ['dragover', 'drop'].forEach((name) => {
    document.addEventListener(name, (event) => {
      if (el.modal && el.modal.classList.contains('is-open')) {
        event.preventDefault();
      }
    });
  });

  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-slp-open]');

    if (opener && cfg.product) {
      openItem({
        vector: false,
        ...cfg.product,
      });
      return;
    }

    const card = event.target.closest('[data-slp-card]');

    if (card) {
      try {
        const product = JSON.parse(card.getAttribute('data-slp-card'));
        openItem({ vector: false, ...product });
      } catch (err) {
        /* داده نامعتبر */
      }
      return;
    }

    // پروف آزاد: صفحه اپلیکیشن وردپرس، وقتی هنوز محصولی انتخاب نشده است.
    if (event.target.closest('[data-slp-custom]')) {
      openItem({ customOnly: true, audience: 'women', zone: 'upper' });
    }
  });

  if (!el.modal) {
    return;
  }

  el.modal.addEventListener('click', (event) => {
    if (event.target.closest('[data-slp-close]')) {
      closeModal();
      return;
    }

    if (event.target.closest('[data-slp-start]')) {
      startCamera();
      return;
    }

    if (event.target.closest('[data-slp-upload]') || event.target.closest('[data-slp-upload-stage]')) {
      if (el.file) {
        el.file.click();
      }
      return;
    }

    // بارگذاری تصویر لباس توسط خود کاربر.
    if (event.target.closest('[data-slp-garment]')) {
      if (el.garmentFile) {
        el.garmentFile.click();
      }
      return;
    }

    if (event.target.closest('[data-slp-capture]')) {
      capture();
      return;
    }

    if (event.target.closest('[data-slp-flip]')) {
      state.facing = state.facing === 'user' ? 'environment' : 'user';
      const renderer = ensureRenderer();
      renderer.setMirror(state.facing === 'user');

      if (state.stream) {
        stopCamera();
        startCamera();
      }
      return;
    }

    if (event.target.closest('[data-slp-sheet-open]')) {
      if (el.sheet) {
        el.sheet.hidden = false;
      }
      return;
    }

    if (event.target.closest('[data-slp-sheet-close]')) {
      if (el.sheet) {
        el.sheet.hidden = true;
      }
      return;
    }

    if (event.target.closest('[data-slp-download]')) {
      download();
      return;
    }

    if (event.target.closest('[data-slp-share]')) {
      share();
      return;
    }

    if (event.target.closest('[data-slp-retake]')) {
      setStep('stage');
      startCamera();
      return;
    }

    if (event.target.closest('[data-slp-retry]')) {
      startCamera();
      return;
    }

    if (event.target.closest('[data-slp-reset]')) {
      const renderer = ensureRenderer();
      renderer.setTune({ scale: 0, offsetX: 0, offsetY: 0, rotation: 0, opacity: 0.98 });
      syncRanges();
      settle();
      return;
    }

    if (event.target.closest('[data-slp-zoom-in]')) {
      ensureRenderer().setTune({ scale: Math.min(60, ensureRenderer().tune.scale + 4) });
      syncRanges();
      settle();
      return;
    }

    if (event.target.closest('[data-slp-zoom-out]')) {
      ensureRenderer().setTune({ scale: Math.max(-40, ensureRenderer().tune.scale - 4) });
      syncRanges();
      settle();
    }
  });

  // تغییر زبان.
  if (el.langBtn) {
    el.langBtn.addEventListener('click', () => applyLanguage(nextLang()));
  }

  // انتخاب عکس از گالری.
  if (el.file) {
    el.file.addEventListener('change', async () => {
      const file = el.file.files && el.file.files[0];

      if (!file) {
        return;
      }

      await startStill(file);
      el.file.value = '';
    });
  }

  // انتخاب عکس لباس از گالری (اختیاری، فقط اگر مدیر اجازه داده باشد).
  if (el.garmentFile) {
    el.garmentFile.addEventListener('change', async () => {
      const file = el.garmentFile.files && el.garmentFile.files[0];

      if (!file) {
        return;
      }

      await applyGarment(file);
      el.garmentFile.value = '';
    });
  }

  // تغییر نوع لباسِ بارگذاری‌شده.
  if (el.zoneSelect) {
    el.zoneSelect.addEventListener('change', () => {
      state.zone = el.zoneSelect.value;

      const renderer = ensureRenderer();
      renderer.setZone(state.zone);
      renderer.state = null;

      settle();
    });
  }

  // رها کردن فایل با کشیدن و انداختن (فقط اگر مدیر اجازه داده باشد).
  if (!cfg.ui || cfg.ui.allowUpload !== false) {
    bindDrop(el.dropPhoto, async (file) => {
      await startStill(file);
    });
  }

  if (!cfg.ui || cfg.ui.allowUserGarment !== false) {
    bindDrop(el.dropGarment, async (file) => {
      await applyGarment(file);
    });
  }

  // اسلایدرهای تنظیم.
  el.ranges.forEach((input) => {
    input.addEventListener('input', () => {
      const key = input.getAttribute('data-slp-range');
      const value = Number(input.value);
      const renderer = ensureRenderer();

      if (key === 'opacity') {
        renderer.setTune({ opacity: value / 100 });
      } else {
        renderer.setTune({ [key]: value });
      }

      settle();
    });
  });

  // کلید مخاطب.
  document.querySelectorAll('[data-slp-audience] button').forEach((button) => {
    button.addEventListener('click', async () => {
      const audience = button.getAttribute('data-value');
      state.audience = audience;

      document.querySelectorAll('[data-slp-audience] button').forEach((node) => {
        node.classList.toggle('is-active', node === button);
      });

      ensureRenderer().setAudience(audience);
      updateAudienceChip();

      // در حالت کتابخانه، لباس متناسب همان مخاطب بارگذاری می‌شود.
      if (state.isVector) {
        const pool = GARMENTS.filter((g) => g.zone === state.zone && g.audiences.includes(audience));
        const next = pool[0] || findGarment('tee');
        state.item = { ...state.item, id: next.id };
        await setVectorGarment(next.id, state.color, audience);
      }

      settle();
    });
  });

  // کشیدن لباس با انگشت/ماوس.
  if (el.canvas) {
    el.canvas.addEventListener('pointerdown', (event) => {
      const renderer = ensureRenderer();
      state.gesture = {
        x: event.clientX,
        y: event.clientY,
        startX: renderer.tune.offsetX,
        startY: renderer.tune.offsetY,
      };
      el.canvas.setPointerCapture(event.pointerId);
    });

    el.canvas.addEventListener('pointermove', (event) => {
      if (!state.gesture || !state.renderer) {
        return;
      }

      const ref = state.renderer.canvas.width * 0.32;
      const dx = ((event.clientX - state.gesture.x) / ref) * 100;
      const dy = ((event.clientY - state.gesture.y) / ref) * 100;

      // جهت افقی در حالت آینه‌ای برعکس است تا حرکت طبیعی حس شود.
      const sign = state.renderer.mirrored ? -1 : 1;

      state.renderer.setTune({
        offsetX: Math.max(-40, Math.min(40, state.gesture.startX + dx * sign)),
        offsetY: Math.max(-40, Math.min(40, state.gesture.startY + dy)),
      });

      syncRanges();
      settle(3);
    });

    const end = (event) => {
      state.gesture = null;

      try {
        el.canvas.releasePointerCapture(event.pointerId);
      } catch (err) {
        /* نادیده */
      }
    };

    el.canvas.addEventListener('pointerup', end);
    el.canvas.addEventListener('pointercancel', end);
  }

  // بستن با کلید Escape.
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && el.modal && el.modal.classList.contains('is-open')) {
      closeModal();
    }
  });
}

/* ---------- تزریق دکمه در قالب‌های سفارشی ---------- */

/**
 * ساخت دکمه پروف کنار «افزودن به سبد خرید» وقتی قالب فروشگاه قلاب استاندارد
 * ووکامرس را اجرا نمی‌کند.
 *
 * بسیاری از قالب‌های ایرانی (مثل نیکان) خلاصه محصول را با ویجت‌های اختصاصی
 * می‌سازند و `woocommerce_single_product_summary` را صدا نمی‌زنند؛ در نتیجه
 * دکمه‌ای که PHP چاپ می‌کند هیچ‌جا ظاهر نمی‌شود. این تابع همان دکمه را در
 * DOM کنار دکمه خرید می‌سازد و اگر آن هم نبود، دکمه شناور می‌گذارد.
 *
 * @returns {void}
 */
function ensureInlineTrigger() {
  if (!cfg.product || !el.modal) {
    return;
  }

  // اگر PHP دکمه را چاپ کرده یا دکمه شناور وجود دارد، کاری لازم نیست.
  if (document.querySelector('[data-slp-open]')) {
    return;
  }

  const label = (cfg.ui && cfg.ui.label) || 'پروف کن';
  const teaser = (cfg.ui && cfg.ui.teaser) || '';

  const cta = document.createElement('div');
  cta.className = 'slp-cta slp-cta--injected';
  cta.setAttribute('data-slp-injected', '1');

  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'slp-cta__btn';
  button.setAttribute('data-slp-open', '');
  button.innerHTML =
    '<span class="slp-cta__icon" aria-hidden="true">' +
    '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' +
    '<path d="M4 8V6a2 2 0 0 1 2-2h2M20 8V6a2 2 0 0 0-2-2h-2M4 16v2a2 2 0 0 0 2 2h2M20 16v2a2 2 0 0 1-2 2h-2"/>' +
    '<circle cx="12" cy="12" r="3.2"/></svg></span>';

  const text = document.createElement('span');
  text.className = 'slp-cta__text';
  text.textContent = label;
  button.appendChild(text);

  cta.appendChild(button);

  if (teaser) {
    const note = document.createElement('span');
    note.className = 'slp-cta__teaser';
    note.textContent = teaser;
    cta.appendChild(note);
  }

  const addToCart = document.querySelector('.single_add_to_cart_button');

  // بهترین جای درج: بلافاصله بعد از کل بلوک «افزودن به سبد خرید».
  // در محصولات متغیر، دکمه داخل .woocommerce-variation-add-to-cart است و درج
  // بعد از خود دکمه، چیدمان ردیف تعداد/دکمه را می‌شکند.
  const host = addToCart
    ? addToCart.closest('.woocommerce-variation-add-to-cart, form.cart, form')
    : null;

  if (host && host.parentNode) {
    host.insertAdjacentElement('afterend', cta);
    return;
  }

  if (addToCart && addToCart.parentNode) {
    addToCart.parentNode.insertBefore(cta, addToCart.nextSibling);
    return;
  }

  const anchor = document.querySelector('.woocommerce-tabs, .woocommerce-product-gallery, .product');
  if (anchor && anchor.parentNode) {
    anchor.parentNode.insertBefore(cta, anchor.nextSibling);
    return;
  }

  // آخرین راه‌حل: دکمه شناور، تا قابلیت از دست نرود.
  cta.classList.add('slp-cta--fallback-fixed');
  document.body.appendChild(cta);
}

/* ---------- شروع ---------- */

/** نقطه ورود. */
export function boot() {
  cacheDom();

  if (!el.modal) {
    return;
  }

  const saved = (() => {
    try {
      return localStorage.getItem('slp_lang');
    } catch (err) {
      return '';
    }
  })();

  applyLanguage(saved || cfg.lang || 'fa');
  bindEvents();
  applyCapabilities();
  ensureInlineTrigger();

  // متن رضایتِ تنظیم‌شده در پیشخان بر متن پیش‌فرض دیکشنری اولویت دارد.
  if (el.privacy && cfg.ui && cfg.ui.privacy) {
    el.privacy.textContent = cfg.ui.privacy;
  }

  // کلاس جهت روی مودال برای استایل‌های RTL/LTR.
  el.modal.classList.add('slp-dir-' + dir());
}

/**
 * باز کردن لباس کتابخانه‌ای از بیرون (نسخه اپلیکیشن مستقل).
 * @param {string} id       شناسه لباس.
 * @param {string} color    رنگ.
 * @param {string} audience مخاطب.
 * @returns {Promise<void>}
 */
export function openGarment(id, color = '', audience = 'women') {
  const garment = findGarment(id) || findGarment('tee');

  return openItem({
    vector: true,
    id: garment.id,
    name: garment.nameFa,
    zone: garment.zone,
    audience: garment.audiences.includes(audience) ? audience : garment.audiences[0],
    color: color || garment.palette[0],
  });
}

/**
 * باز کردن حالت «لباس خودم» تا کاربر تصویر لباس خودش را بارگذاری کند.
 *
 * @param {string} zone ناحیه پیش‌فرض بدن.
 * @returns {Promise<void>}
 */
export function openCustom(zone = 'upper') {
  state.zone = zone;

  return openItem({ customOnly: true, audience: 'women', zone });
}

/** دسترسی عمومی برای صفحه اپلیکیشن. */
window.SabaProof = { boot, openGarment, openCustom, close: closeModal };

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot);
} else {
  boot();
}