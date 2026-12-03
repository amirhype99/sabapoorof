/**
 * موتور پروف مجازی صبا.
 *
 * چرخه هر فریم:
 *   ۱) فریم دوربین روی بوم نمایش کشیده می‌شود (در حالت سلفی، آینه‌ای)
 *   ۲) مدل تشخیص مفاصل، خط شانه/باسن/چشم/گوش/مچ پا را پیدا می‌کند
 *   ۳) لباس داخل یک بوم کمکی با همان زاویه و مقیاس رسم می‌شود
 *   ۴) بوم کمکی با ماسک جداسازی بدن برش می‌خورد تا آستین و دامن از بدن بیرون نزند
 *   ۵) نتیجه روی فریم اصلی ترکیب می‌شود
 *
 * همه محاسبات داخل مرورگر انجام می‌شود؛ هیچ فریم، ماسک یا عکسی ارسال نمی‌شود.
 */

/**
 * تنظیمات هر ناحیه بدن.
 * anchor: جفت نقطه تکیه‌گاه، width: عرض لباس به نسبت فاصله آن دو نقطه،
 * drop: جابه‌جایی عمودی به نسبت همان فاصله، align: مبدأ رسم.
 */
export const PRESETS = {
  upper:     { anchor: 'shoulders', width: 1.52, drop: 0.14, align: 'top', minPx: 0.14 },
  outerwear: { anchor: 'shoulders', width: 1.74, drop: 0.16, align: 'top', minPx: 0.14 },
  full:      { anchor: 'shoulders', width: 1.50, drop: 0.10, align: 'top', minPx: 0.14 },
  lower:     { anchor: 'hips',      width: 1.58, drop: -0.04, align: 'top', minPx: 0.12 },
  eyewear:   { anchor: 'eyes',      width: 2.15, drop: 0.00, align: 'center', minPx: 0.04 },
  headwear:  { anchor: 'ears',      width: 2.05, drop: -0.28, align: 'center', minPx: 0.05 },
  shawl:     { anchor: 'ears',      width: 2.55, drop: 0.50, align: 'center', minPx: 0.05 },
  neck:      { anchor: 'neck',      width: 0.78, drop: 0.06, align: 'center', minPx: 0.10 },
  necklace:  { anchor: 'neck',      width: 0.62, drop: 0.16, align: 'center', minPx: 0.10 },
  waist:     { anchor: 'hips',      width: 1.28, drop: -0.06, align: 'center', minPx: 0.10 },
  footwear:  { anchor: 'ankles',    width: 2.30, drop: 0.14, align: 'center', minPx: 0.06 },
  bag:       { anchor: 'hips',      width: 1.00, drop: 0.14, align: 'center', minPx: 0.10, shiftX: 0.62 },
};

/** جفت نقاط تکیه‌گاه در مدل ۳۳ نقطه‌ای MediaPipe. */
const PAIRS = {
  shoulders: [11, 12],
  hips: [23, 24],
  eyes: [2, 5],
  ears: [7, 8],
  ankles: [27, 28],
  wrists: [15, 16],
};

/**
 * ضریب تناسب هر مخاطب.
 * مرد: شانه پهن‌تر و قد بلندتر. کودک: قد کوتاه‌تر نسبت به عرض شانه.
 */
export const AUDIENCE_SCALE = {
  women: { w: 1.0, h: 1.0 },
  men: { w: 1.07, h: 1.03 },
  kids: { w: 0.98, h: 0.86 },
  unisex: { w: 1.02, h: 1.0 },
};

/** درون‌یابی خطی. */
const lerp = (a, b, t) => a + (b - a) * t;

/** محدود کردن عدد در بازه. */
const clamp = (v, lo, hi) => (v < lo ? lo : v > hi ? hi : v);

/**
 * حذف پس‌زمینه روشن استودیویی و برش تنگ دور لباس.
 * برای عکس‌های محصول با پس‌زمینه سفید کار می‌کند و اگر پس‌زمینه رنگی باشد
 * تصویر را دست‌نخورده برمی‌گرداند.
 *
 * @param {HTMLImageElement} img     تصویر بارگذاری‌شده.
 * @param {object}           options تنظیمات اختیاری.
 * @returns {{canvas: HTMLCanvasElement, keyed: boolean, coverage: number}}
 */
export function keyOutImage(img, options = {}) {
  const tolerance = options.tolerance ?? 34;
  const maxSide = options.maxSide ?? 1100;
  const w0 = img.naturalWidth || img.width;
  const h0 = img.naturalHeight || img.height;
  const factor = Math.min(1, maxSide / Math.max(w0, h0));
  const w = Math.max(1, Math.round(w0 * factor));
  const h = Math.max(1, Math.round(h0 * factor));

  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;

  const ctx = canvas.getContext('2d', { willReadFrequently: true });
  ctx.drawImage(img, 0, 0, w, h);

  let data;

  try {
    data = ctx.getImageData(0, 0, w, h);
  } catch (err) {
    // تصویر از دامنه دیگر و بدون CORS: پیکسل‌ها خواندنی نیستند.
    return { canvas, keyed: false, coverage: 1 };
  }

  const px = data.data;
  const total = w * h;

  // رنگ پس‌زمینه از چهار گوشه گرفته می‌شود.
  const corners = [0, w - 1, (h - 1) * w, (h - 1) * w + w - 1].map((i) => [px[i * 4], px[i * 4 + 1], px[i * 4 + 2]]);
  const bg = [0, 1, 2].map((ch) => Math.round(corners.reduce((sum, cur) => sum + cur[ch], 0) / corners.length));

  const isLight = bg[0] + bg[1] + bg[2] > 660;

  if (!isLight) {
    return { canvas, keyed: false, coverage: 1 };
  }

  const lo = tolerance;
  const hi = tolerance + 44;
  let visible = 0;

  for (let i = 0; i < total; i += 1) {
    const o = i * 4;
    const r = px[o];
    const g = px[o + 1];
    const b = px[o + 2];
    const dist = Math.max(Math.abs(r - bg[0]), Math.abs(g - bg[1]), Math.abs(b - bg[2]));
    const sat = Math.max(r, g, b) - Math.min(r, g, b);

    let alpha = 255;

    if (dist <= lo && sat < 26) {
      alpha = 0;
    } else if (dist < hi && sat < 42) {
      alpha = Math.round(((dist - lo) / (hi - lo)) * 255);
    }

    px[o + 3] = alpha;

    if (alpha > 8) {
      visible += 1;
    }
  }

  // برش تنگ دور بخش قابل مشاهده.
  let minX = w;
  let minY = h;
  let maxX = 0;
  let maxY = 0;

  for (let y = 0; y < h; y += 1) {
    for (let x = 0; x < w; x += 1) {
      if (px[(y * w + x) * 4 + 3] > 12) {
        if (x < minX) minX = x;
        if (x > maxX) maxX = x;
        if (y < minY) minY = y;
        if (y > maxY) maxY = y;
      }
    }
  }

  ctx.putImageData(data, 0, 0);

  if (maxX <= minX || maxY <= minY) {
    return { canvas, keyed: false, coverage: 1 };
  }

  const padX = Math.round((maxX - minX) * 0.02);
  const padY = Math.round((maxY - minY) * 0.02);
  const cw = maxX - minX + 1 + padX * 2;
  const ch = maxY - minY + 1 + padY * 2;

  const out = document.createElement('canvas');
  out.width = cw;
  out.height = ch;
  out.getContext('2d').drawImage(canvas, minX - padX, minY - padY, cw, ch, 0, 0, cw, ch);

  return { canvas: out, keyed: true, coverage: visible / total };
}

/**
 * بارگذاری بسته MediaPipe با دو CDN جایگزین.
 *
 * @param {object} engine تنظیمات موتور.
 * @returns {Promise<object>}
 */
export async function loadTasksVision(engine) {
  const urls = [
    engine.tasksVisionUrl,
    'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs',
    'https://unpkg.com/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs',
  ].filter(Boolean);

  let lastError;

  for (const url of urls) {
    try {
      return await import(/* webpackIgnore: true */ url);
    } catch (err) {
      lastError = err;
    }
  }

  throw lastError || new Error('tasks-vision unavailable');
}

/**
 * ساخت مدل‌های جداسازی بدن و تشخیص مفاصل.
 *
 * @param {object}   vision     بسته tasks-vision.
 * @param {object}   engine     تنظیمات موتور.
 * @param {Function} onProgress گزارش پیشرفت (۰..۱، برچسب).
 * @returns {Promise<{segmenter: object, pose: object|null}>}
 */
export async function createModels(vision, engine, onProgress) {
  const report = (value, label) => onProgress && onProgress(value, label);

  report(0.12, 'wasm');

  const fileset = await vision.FilesetResolver.forVisionTasks(engine.wasmBase);
  const base = (engine.modelBase || '').replace(/\/$/, '');
  const candidates = (name, remote) => [base && `${base}/${name}`, remote].filter(Boolean);

  report(0.38, 'seg');

  let segmenter;
  let segError;

  for (const url of candidates('selfie_segmenter.tflite', engine.segModel)) {
    try {
      segmenter = await vision.ImageSegmenter.createFromOptions(fileset, {
        baseOptions: { modelAssetPath: url, delegate: 'GPU' },
        runningMode: 'VIDEO',
        outputCategoryMask: false,
        outputConfidenceMasks: true,
      });
      break;
    } catch (err) {
      segError = err;
    }
  }

  if (!segmenter) {
    throw segError || new Error('segmenter failed');
  }

  report(0.72, 'pose');

  let pose = null;

  for (const url of candidates('pose_landmarker_lite.task', engine.poseModel)) {
    try {
      pose = await vision.PoseLandmarker.createFromOptions(fileset, {
        baseOptions: { modelAssetPath: url, delegate: 'GPU' },
        runningMode: 'VIDEO',
        numPoses: 1,
        minPoseDetectionConfidence: 0.45,
        minPosePresenceConfidence: 0.45,
        minTrackingConfidence: 0.45,
      });
      break;
    } catch (err) {
      pose = null;
    }
  }

  report(1, 'ready');

  return { segmenter, pose };
}

/**
 * ترکیب‌کننده فریم‌ها.
 */
export class TryOnRenderer {
  /**
   * @param {HTMLCanvasElement} canvas بوم نمایش.
   * @param {object}            opts   تنظیمات.
   */
  constructor(canvas, opts = {}) {
    this.canvas = canvas;
    this.ctx = canvas.getContext('2d');

    this.layer = document.createElement('canvas');
    this.ctxLayer = this.layer.getContext('2d');

    this.mask = document.createElement('canvas');
    this.ctxMask = this.mask.getContext('2d');

    this.aspect = 1.3;
    this.zone = 'upper';
    this.audience = opts.audience || 'women';
    this.tune = Object.assign({ scale: 0, offsetX: 0, offsetY: 0, rotation: 0, opacity: 0.98 }, opts.tune || {});
    this.brand = opts.brand || '';
    this.minConfidence = opts.minConfidence ?? 0.55;
    this.smoothing = clamp(opts.smoothing ?? 0.42, 0.15, 0.9);

    this.garment = null;
    this.tint = '';
    // حالت جاری مدل‌ها: VIDEO برای دوربین، IMAGE برای عکس ثابت.
    this.runningMode = 'VIDEO';
    this.segmenter = null;
    this.pose = null;
    this.mirrored = opts.mirror ?? true;
    this.paused = false;

    this.state = null;
    this.poseVisible = false;
    this.manual = false;
    this.lastTs = 0;
    this.raf = 0;
    this.lastFrame = null;
    this.onStatus = opts.onStatus || (() => {});
  }

  /**
   * تعیین لباس.
   * @param {HTMLCanvasElement|HTMLImageElement} el    تصویر لباس.
   * @param {number}                            aspect نسبت ارتفاع به عرض.
   */
  setGarment(el, aspect) {
    this.garment = el;
    this.aspect = aspect || (el.height || el.naturalHeight) / (el.width || el.naturalWidth || 1);
    this.state = null;
  }

  /** @param {{segmenter:object, pose:object|null}} models */
  setModels(models) {
    this.segmenter = models.segmenter || null;
    this.pose = models.pose || null;
    this.manual = !this.pose;

    // مدل‌های تازه در حالت VIDEO ساخته می‌شوند؛ هم‌گام‌سازی در فریم بعد انجام می‌شود.
    this.runningMode = '';
  }

  /** @param {object} tune مقادیر جزئی تنظیم. */
  setTune(tune) {
    Object.assign(this.tune, tune);
  }

  /** @param {string} zone ناحیه بدن. */
  setZone(zone) {
    this.zone = PRESETS[zone] ? zone : 'upper';
    this.state = null;
  }

  /** @param {string} audience مخاطب. */
  setAudience(audience) {
    this.audience = AUDIENCE_SCALE[audience] ? audience : 'women';
    this.state = null;
  }

  /** @param {string} color رنگ جایگزین (خالی = بدون تغییر). */
  setTint(color) {
    this.tint = color || '';
  }

  /** @param {boolean} value آینه‌ای بودن. */
  setMirror(value) {
    this.mirrored = !!value;
    this.state = null;
  }

  /**
   * هم‌اندازه کردن بوم با منبع تصویر.
   * @param {HTMLVideoElement|HTMLImageElement} media منبع.
   * @returns {boolean}
   */
  resizeTo(media) {
    const w = media.videoWidth || media.naturalWidth || media.width;
    const h = media.videoHeight || media.naturalHeight || media.height;

    if (!w || !h) {
      return false;
    }

    // سقف ۹۶۰ پیکسل برای مصرف کمتر باتری در گوشی.
    const cap = 960;
    const ratio = Math.min(1, cap / Math.max(w, h));

    this.canvas.width = Math.round(w * ratio);
    this.canvas.height = Math.round(h * ratio);
    this.layer.width = this.canvas.width;
    this.layer.height = this.canvas.height;

    // ابعاد منبع برای تشخیص تغییر (چرخش گوشی یا تغییر دوربین).
    this.srcW = w;
    this.srcH = h;

    this.state = null;

    return true;
  }

  /**
   * محاسبه نقطه تکیه‌گاه.
   * @param {Array}  landmarks نقاط طبیعی.
   * @param {string} name      نام تکیه‌گاه.
   * @param {number} W         عرض بوم.
   * @param {number} H         ارتفاع بوم.
   * @returns {{x:number,y:number,ref:number,vis:number,angle:number}|null}
   */
  anchorFor(landmarks, name, W, H) {
    const flip = this.mirrored;
    const toPx = (p) => ({ x: (flip ? 1 - p.x : p.x) * W, y: p.y * H });

    if ('neck' === name) {
      const a = landmarks[11];
      const b = landmarks[12];

      if (!a || !b) {
        return null;
      }

      const pa = toPx(a);
      const pb = toPx(b);
      const ref = Math.hypot(pb.x - pa.x, pb.y - pa.y);
      const angle = this.normaliseAngle(Math.atan2(pb.y - pa.y, pb.x - pa.x));

      return {
        x: (pa.x + pb.x) / 2,
        y: (pa.y + pb.y) / 2 - ref * 0.16,
        ref,
        vis: Math.min(a.visibility ?? 1, b.visibility ?? 1),
        angle,
      };
    }

    const pair = PAIRS[name] || PAIRS.shoulders;
    const a = landmarks[pair[0]];
    const b = landmarks[pair[1]];

    if (!a || !b) {
      return null;
    }

    const pa = toPx(a);
    const pb = toPx(b);

    return {
      x: (pa.x + pb.x) / 2,
      y: (pa.y + pb.y) / 2,
      ref: Math.hypot(pb.x - pa.x, pb.y - pa.y),
      vis: Math.min(a.visibility ?? 1, b.visibility ?? 1),
      angle: this.normaliseAngle(Math.atan2(pb.y - pa.y, pb.x - pa.x)),
    };
  }

  /**
   * زاویه را در بازه ۹۰- تا ۹۰ درجه نگه می‌دارد تا لباس وارونه نشود.
   * @param {number} angle زاویه رادیانی.
   * @returns {number}
   */
  normaliseAngle(angle) {
    let a = angle;

    if (a > Math.PI / 2) a -= Math.PI;
    if (a < -Math.PI / 2) a += Math.PI;

    return a;
  }

  /**
   * هم‌گام‌کردن حالت اجرای مدل‌ها با نوع منبع.
   *
   * عکس بارگذاری‌شده باید در حالت IMAGE و فریم دوربین در حالت VIDEO پردازش شود؛
   * در غیر این صورت MediaPipe روی عکس ثابت نتیجه نمی‌دهد و لباس روی مرکز کادر می‌افتد.
   *
   * @param {boolean} isVideo آیا منبع ویدیو است.
   * @returns {void}
   */
  ensureMode(isVideo) {
    const want = isVideo ? 'VIDEO' : 'IMAGE';

    if (this.runningMode === want) {
      return;
    }

    const models = [this.segmenter, this.pose].filter((model) => model && typeof model.setOptions === 'function');

    if (!models.length) {
      this.runningMode = want;
      return;
    }

    // اگر مدل در حال پردازش باشد setOptions خطا می‌دهد؛ در این حالت حالت را
    // ثبت نمی‌کنیم تا فریم بعدی دوباره تلاش کند (وگرنه مدل برای همیشه در
    // حالت اشتباه می‌ماند و تشخیص کار نمی‌کند).
    let switched = true;

    models.forEach((model) => {
      try {
        model.setOptions({ runningMode: want });
      } catch (err) {
        switched = false;
      }
    });

    if (switched) {
      this.runningMode = want;
    }
  }

  /**
   * ساخت ماسک بدن از فریم جاری.
   * @param {object}  media   منبع تصویر.
   * @param {number}  ts      زمان.
   * @param {boolean} isVideo آیا منبع ویدیو است (برای انتخاب حالت اجرای مدل).
   * @returns {boolean}
   */
  buildMask(media, ts, isVideo) {
    if (!this.segmenter) {
      return false;
    }

    try {
      // مدل در حالت IMAGE برای عکس ثابت و در حالت VIDEO برای دوربین صدا زده می‌شود.
      const out = isVideo === false ? this.segmenter.segment(media) : this.segmenter.segmentForVideo(media, ts);
      const masks = out.confidenceMasks || [];

      if (!masks.length) {
        if (out.close) out.close();
        return false;
      }

      const conf = masks[0];
      const mw = conf.width;
      const mh = conf.height;
      const data = conf.getAsFloat32Array();

      if (this.mask.width !== mw || this.mask.height !== mh) {
        this.mask.width = mw;
        this.mask.height = mh;
      }

      const img = this.ctxMask.createImageData(mw, mh);
      const lo = clamp(this.minConfidence - 0.25, 0.05, 0.9);
      const hi = clamp(this.minConfidence + 0.15, lo + 0.05, 1);

      for (let i = 0; i < mw * mh; i += 1) {
        const v = data[i];
        const k = clamp((v - lo) / (hi - lo), 0, 1);
        const t = k * k * (3 - 2 * k); // هموارسازی نرم لبه‌ها
        const o = i * 4;

        img.data[o] = 255;
        img.data[o + 1] = 255;
        img.data[o + 2] = 255;
        img.data[o + 3] = (t * 255) | 0;
      }

      this.ctxMask.putImageData(img, 0, 0);

      if (out.close) out.close();

      return true;
    } catch (err) {
      return false;
    }
  }

  /**
   * رسم یک فریم.
   * @param {HTMLVideoElement|HTMLImageElement|HTMLCanvasElement} media منبع.
   * @param {number}                                             ts    زمان (میلی‌ثانیه، صعودی).
   */
  draw(media, ts) {
    const { canvas, ctx, layer, ctxLayer } = this;
    const W = canvas.width;
    const H = canvas.height;

    if (!W || !H) {
      return;
    }

    this.lastFrame = media;

    // حالت اجرای مدل‌ها با نوع منبع هم‌گام می‌شود؛ عکس ثابت در حالت IMAGE و
    // دوربین در حالت VIDEO پردازش می‌شود تا هر دو مسیر نتیجه درست بدهند.
    const isVideo = !media || media.tagName === 'VIDEO';
    this.ensureMode(isVideo);

    // ۱) فریم پایه.
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, W, H);

    if (this.mirrored) {
      ctx.translate(W, 0);
      ctx.scale(-1, 1);
    }

    ctx.drawImage(media, 0, 0, W, H);
    ctx.setTransform(1, 0, 0, 1, 0, 0);

    if (!this.garment) {
      return;
    }

    // ۲) ماسک بدن.
    const maskReady = this.buildMask(media, ts, isVideo);

    // ۳) نقاط بدن.
    let anchor = null;

    if (this.pose && !this.manual) {
      try {
        const res = isVideo ? this.pose.detectForVideo(media, ts) : this.pose.detect(media);
        const landmarks = res.landmarks && res.landmarks[0];

        if (landmarks) {
          anchor = this.anchorFor(landmarks, PRESETS[this.zone].anchor, W, H);
        }

        if (res.close) res.close();
      } catch (err) {
        anchor = null;
      }
    }

    const preset = PRESETS[this.zone] || PRESETS.upper;
    const aud = AUDIENCE_SCALE[this.audience] || AUDIENCE_SCALE.women;

    this.poseVisible = !!(anchor && anchor.vis >= 0.35 && anchor.ref > W * preset.minPx);

    if (this.poseVisible) {
      this.onStatus('tracking');
    } else if (!this.manual) {
      this.onStatus('searching');
    }

    // ۴) هدف: یا از نقاط بدن، یا حالت دستی وسط کادر.
    const target = this.poseVisible
      ? {
          x: anchor.x + (preset.shiftX || 0) * anchor.ref,
          y: anchor.y,
          ref: anchor.ref,
          angle: anchor.angle,
        }
      : {
          x: W / 2,
          y: H * 0.5,
          ref: W * 0.32,
          angle: 0,
        };

    // ۵) هموارسازی حرکت (فیلتر نمایی).
    if (!this.state) {
      this.state = { ...target };
    } else {
      const k = this.manual ? 0.3 : this.smoothing;

      this.state.x = lerp(this.state.x, target.x, k);
      this.state.y = lerp(this.state.y, target.y, k);
      this.state.ref = lerp(this.state.ref, target.ref, k);
      this.state.angle = lerp(this.state.angle, target.angle, k);
    }

    const st = this.state;
    const widthFactor = preset.width * aud.w * (1 + this.tune.scale / 100);
    const gw = st.ref * widthFactor;
    const gh = gw * this.aspect * aud.h;

    const x = st.x + (this.tune.offsetX / 100) * st.ref;
    const y = st.y + (this.tune.offsetY / 100) * st.ref;

    // ۶) رسم لباس در بوم کمکی.
    ctxLayer.setTransform(1, 0, 0, 1, 0, 0);
    ctxLayer.clearRect(0, 0, W, H);
    ctxLayer.save();
    ctxLayer.translate(x, y);
    ctxLayer.rotate(st.angle + (this.tune.rotation * Math.PI) / 180);
    ctxLayer.globalAlpha = clamp(this.tune.opacity ?? 0.98, 0.3, 1);

    const drawY = 'center' === preset.align ? -gh / 2 + preset.drop * st.ref : -preset.drop * st.ref;

    ctxLayer.drawImage(this.garment, -gw / 2, drawY, gw, gh);

    // رنگ‌آمیزی اختیاری (فقط لباس‌های تک‌رنگ): ضرب رنگ روی لباس،
    // نواحی شفاف دست‌نخورده می‌مانند و سایه پارچه حفظ می‌شود.
    if (this.tint) {
      ctxLayer.save();
      ctxLayer.globalCompositeOperation = 'multiply';
      ctxLayer.globalAlpha = 0.9;
      ctxLayer.fillStyle = this.tint;
      ctxLayer.fillRect(-gw / 2, drawY, gw, gh);
      ctxLayer.restore();
    }

    // سایه کناری تا لباس شبیه برچسب تخت نباشد.
    ctxLayer.globalCompositeOperation = 'source-atop';
    const grad = ctxLayer.createLinearGradient(-gw / 2, 0, gw / 2, 0);

    grad.addColorStop(0, 'rgba(0,0,0,0.22)');
    grad.addColorStop(0.26, 'rgba(0,0,0,0)');
    grad.addColorStop(0.74, 'rgba(0,0,0,0)');
    grad.addColorStop(1, 'rgba(0,0,0,0.24)');
    ctxLayer.fillStyle = grad;
    ctxLayer.fillRect(-gw / 2, drawY, gw, gh);
    ctxLayer.globalCompositeOperation = 'source-over';
    ctxLayer.restore();

    // ۷) برش با ماسک بدن.
    if (maskReady) {
      ctxLayer.globalCompositeOperation = 'destination-in';
      ctxLayer.save();

      if (this.mirrored) {
        ctxLayer.translate(W, 0);
        ctxLayer.scale(-1, 1);
      }

      ctxLayer.imageSmoothingEnabled = true;
      ctxLayer.imageSmoothingQuality = 'high';
      ctxLayer.drawImage(this.mask, 0, 0, W, H);
      ctxLayer.restore();
      ctxLayer.globalCompositeOperation = 'source-over';
    }

    // ۸) ترکیب روی فریم.
    ctx.drawImage(layer, 0, 0);
  }

  /**
   * شروع حلقه رندر روی ویدیو.
   * @param {HTMLVideoElement} video ویدیو در حال پخش.
   */
  start(video) {
    const loop = () => {
      if (!this.paused && video.readyState >= 2) {
        // اگر ابعاد فریم هنوز آماده نبود یا تغییر کرده (چرخش گوشی)، بوم را
        // دوباره هم‌اندازه می‌کنیم؛ در غیر این صورت تصویر خالی می‌ماند.
        if (video.videoWidth && (video.videoWidth !== this.srcW || video.videoHeight !== this.srcH)) {
          this.resizeTo(video);
        }

        const ts = Math.max(performance.now(), this.lastTs + 1);
        this.lastTs = ts;
        this.draw(video, ts);
      }

      this.raf = requestAnimationFrame(loop);
    };

    this.raf = requestAnimationFrame(loop);
  }

  /** توقف حلقه. */
  stop() {
    if (this.raf) {
      cancelAnimationFrame(this.raf);
      this.raf = 0;
    }
  }

  /** رسم مجدد آخرین فریم (مثلاً بعد از تغییر تنظیمات در حالت عکس). */
  redraw() {
    if (this.lastFrame) {
      const ts = Math.max(performance.now(), this.lastTs + 1);
      this.lastTs = ts;
      this.draw(this.lastFrame, ts);
    }
  }

  /**
   * خروجی گرفتن از فریم جاری با واترمارک اختیاری.
   * @returns {Promise<Blob>}
   */
  capture() {
    const out = document.createElement('canvas');
    out.width = this.canvas.width;
    out.height = this.canvas.height;

    const c = out.getContext('2d');
    c.drawImage(this.canvas, 0, 0);

    if (this.brand) {
      const pad = Math.round(out.width * 0.035);
      const size = Math.max(14, Math.round(out.width * 0.03));

      c.font = `600 ${size}px "Vazirmatn", system-ui, -apple-system, "Segoe UI", sans-serif`;
      c.textAlign = 'right';
      c.textBaseline = 'bottom';
      c.globalAlpha = 0.9;
      c.fillStyle = '#ffffff';
      c.shadowColor = 'rgba(0,0,0,0.5)';
      c.shadowBlur = 8;
      c.fillText(this.brand, out.width - pad, out.height - pad);
    }

    return new Promise((resolve, reject) => {
      try {
        out.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('capture-failed'))), 'image/jpeg', 0.92);
      } catch (err) {
        reject(err);
      }
    });
  }

  /** آزادسازی منابع. */
  destroy() {
    this.stop();

    try {
      if (this.segmenter) this.segmenter.close();
      if (this.pose) this.pose.close();
    } catch (err) {
      /* قبلاً بسته شده است */
    }

    this.segmenter = null;
    this.pose = null;
    this.garment = null;
    this.state = null;
  }
}