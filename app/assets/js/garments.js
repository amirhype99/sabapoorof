/**
 * کتابخانه لباس‌های برداری (SVG).
 *
 * چرا برداری؟ چون تصویر محصول در همه فروشگاه‌ها PNG تمیز و بدون پس‌زمینه ندارد.
 * این کتابخانه برای «حالت نمایشی» و آزمایش سریع است و مدیر فروشگاه می‌تواند
 * به‌جای آن، عکس واقعی محصول را به‌عنوان روکش بارگذاری کند.
 *
 * هر لباس: شناسه، ناحیه بدن، مخاطب‌های مجاز، پالت رنگ و تابع ساخت SVG.
 * رنگ‌ها هنگام ساخت جایگزین می‌شوند تا کاربر بتواند رنگ لباس را عوض کند.
 */

/* ---------- ابزارهای رنگ ---------- */

/**
 * تبدیل هگز به آرایه RGB.
 * @param {string} hex رنگ.
 * @returns {number[]}
 */
function rgb(hex) {
  const clean = hex.replace('#', '');
  const full = clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean;

  return [0, 2, 4].map((i) => parseInt(full.slice(i, i + 2), 16));
}

/**
 * ترکیب رنگ با سفید (روشن‌تر) یا مشکی (تیره‌تر).
 * @param {string} hex    رنگ پایه.
 * @param {number} amount شدت ۰ تا ۱.
 * @param {string} target رنگ مقصد.
 * @returns {string}
 */
function mix(hex, amount, target = '#ffffff') {
  const a = rgb(hex);
  const b = rgb(target);
  const out = a.map((v, i) => Math.round(v + (b[i] - v) * amount));

  return '#' + out.map((v) => v.toString(16).padStart(2, '0')).join('');
}

/** رنگ تیره‌تر. */
const dark = (hex, amount = 0.28) => mix(hex, amount, '#000000');

/** رنگ روشن‌تر. */
const light = (hex, amount = 0.35) => mix(hex, amount, '#ffffff');

/** پوشش SVG با تعریف گرادیان. */
function doc(w, h, inner, defs = '') {
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${w} ${h}" width="${w}" height="${h}">${defs}${inner}</svg>`;
}

/**
 * گرادیان افقی برای حجم دادن به پارچه.
 * @param {string} id     شناسه.
 * @param {string} color  رنگ پایه.
 * @returns {string}
 */
function bodyGradient(id, color) {
  return `<defs><linearGradient id="${id}" x1="0" y1="0" x2="1" y2="0">
    <stop offset="0" stop-color="${dark(color, 0.22)}"/>
    <stop offset="0.22" stop-color="${color}"/>
    <stop offset="0.55" stop-color="${light(color, 0.12)}"/>
    <stop offset="0.85" stop-color="${color}"/>
    <stop offset="1" stop-color="${dark(color, 0.26)}"/>
  </linearGradient></defs>`;
}

/* ---------- لباس‌ها ---------- */

export const GARMENTS = [
  {
    id: 'tee',
    zone: 'upper',
    audiences: ['women', 'men'],
    nameFa: 'تی‌شرت',
    nameEn: 'T-shirt',
    palette: ['#8e24aa', '#f8fafc', '#111827', '#e11d48', '#0ea5e9', '#f59e0b'],
    build(c) {
      const g = bodyGradient('g-tee', c);
      return doc(
        240,
        320,
        `<path d="M84 22 C98 44 142 44 156 22 L192 30 L222 78 L214 112 L180 100 L176 96 L176 296 Q120 310 64 296 L64 96 L60 100 L26 112 L18 78 L48 30 Z"
            fill="url(#g-tee)"/>
         <path d="M84 22 C98 44 142 44 156 22" fill="none" stroke="${dark(c, 0.35)}" stroke-width="8" stroke-linecap="round"/>
         <path d="M64 96 L60 100 L26 112" fill="none" stroke="${dark(c, 0.3)}" stroke-width="3" opacity=".7"/>
         <path d="M176 96 L180 100 L214 112" fill="none" stroke="${dark(c, 0.3)}" stroke-width="3" opacity=".7"/>
         <path d="M92 180 Q120 190 148 180" fill="none" stroke="${dark(c, 0.16)}" stroke-width="4" opacity=".5"/>`,
        g
      );
    },
  },

  {
    id: 'shirt',
    zone: 'upper',
    audiences: ['men', 'women'],
    nameFa: 'پیراهن',
    nameEn: 'Shirt',
    palette: ['#f8fafc', '#1e3a8a', '#0f766e', '#111827', '#7c3aed', '#b91c1c'],
    build(c) {
      const g = bodyGradient('g-shirt', c);
      return doc(
        240,
        330,
        `<path d="M86 26 L54 34 L20 82 L26 118 L62 108 L62 306 Q120 320 178 306 L178 108 L214 118 L220 82 L186 34 L154 26 C146 46 94 46 86 26 Z"
            fill="url(#g-shirt)"/>
         <path d="M86 26 L120 62 L154 26 L146 20 L120 46 L94 20 Z" fill="${light(c, 0.55)}"/>
         <rect x="114" y="60" width="12" height="248" fill="${dark(c, 0.12)}"/>
         <g fill="${light(c, 0.7)}">
           <circle cx="120" cy="110" r="4.5"/><circle cx="120" cy="170" r="4.5"/>
           <circle cx="120" cy="230" r="4.5"/><circle cx="120" cy="288" r="4.5"/>
         </g>`,
        g
      );
    },
  },

  {
    id: 'manto',
    zone: 'outerwear',
    audiences: ['women'],
    nameFa: 'مانتو',
    nameEn: 'Manto',
    palette: ['#1f2937', '#7c2d12', '#4c1d95', '#0f172a', '#9d174d', '#3f6212'],
    build(c) {
      const g = bodyGradient('g-manto', c);
      return doc(
        260,
        410,
        `<path d="M96 22 L56 34 L14 98 L22 156 L56 148 L54 386 Q130 404 206 386 L204 148 L238 156 L246 98 L204 34 L164 22 C150 48 110 48 96 22 Z"
            fill="url(#g-manto)"/>
         <path d="M130 52 L130 392" stroke="${dark(c, 0.4)}" stroke-width="4" opacity=".85"/>
         <path d="M96 22 C112 56 148 56 164 22" fill="none" stroke="${dark(c, 0.45)}" stroke-width="7"/>
         <path d="M130 120 L104 132 L104 392" fill="none" stroke="${dark(c, 0.22)}" stroke-width="3" opacity=".6"/>
         <path d="M130 120 L156 132 L156 392" fill="none" stroke="${dark(c, 0.22)}" stroke-width="3" opacity=".6"/>
         <g fill="${light(c, 0.5)}" opacity=".9">
           <circle cx="142" cy="150" r="4"/><circle cx="142" cy="230" r="4"/><circle cx="142" cy="310" r="4"/>
         </g>`,
        g
      );
    },
  },

  {
    id: 'dress',
    zone: 'full',
    audiences: ['women'],
    nameFa: 'پیراهن یکسره',
    nameEn: 'Dress',
    palette: ['#9d174d', '#0f172a', '#7e22ce', '#b91c1c', '#0d9488', '#1d4ed8'],
    build(c) {
      const g = bodyGradient('g-dress', c);
      return doc(
        250,
        410,
        `<path d="M92 22 C106 44 144 44 158 22 L192 30 L210 74 L194 102 L180 94 L182 132 L186 156 L224 388 Q125 408 26 388 L64 156 L68 132 L70 94 L56 102 L40 74 L58 30 Z"
            fill="url(#g-dress)"/>
         <path d="M64 156 L186 156" stroke="${dark(c, 0.35)}" stroke-width="7" opacity=".85"/>
         <path d="M92 22 C106 48 144 48 158 22" fill="none" stroke="${dark(c, 0.4)}" stroke-width="7"/>
         <path d="M110 200 L106 380 M140 200 L144 380" stroke="${light(c, 0.3)}" stroke-width="3" opacity=".35"/>
         <path d="M70 94 L56 102 L40 74" fill="none" stroke="${dark(c, 0.3)}" stroke-width="3" opacity=".6"/>`,
        g
      );
    },
  },

  {
    id: 'trousers',
    zone: 'lower',
    audiences: ['men', 'women'],
    nameFa: 'شلوار',
    nameEn: 'Trousers',
    palette: ['#1f2937', '#374151', '#1e3a8a', '#78350f', '#111827', '#4b5563'],
    build(c) {
      const g = bodyGradient('g-trousers', c);
      return doc(
        240,
        370,
        `<path d="M56 18 H184 L188 54 L176 352 H130 L120 172 L110 352 H64 L52 54 Z" fill="url(#g-trousers)"/>
         <rect x="56" y="18" width="128" height="30" fill="${dark(c, 0.3)}"/>
         <path d="M120 48 L120 172" stroke="${dark(c, 0.35)}" stroke-width="3" opacity=".8"/>
         <path d="M64 352 L62 350 M176 352 L178 350" stroke="${dark(c, 0.4)}" stroke-width="3"/>
         <path d="M78 70 Q86 96 78 120" fill="none" stroke="${light(c, 0.25)}" stroke-width="3" opacity=".4"/>
         <path d="M162 70 Q154 96 162 120" fill="none" stroke="${light(c, 0.25)}" stroke-width="3" opacity=".4"/>`,
        g
      );
    },
  },

  {
    id: 'jeans',
    zone: 'lower',
    audiences: ['men', 'women'],
    nameFa: 'شلوار جین',
    nameEn: 'Jeans',
    palette: ['#1e3a8a', '#1d4ed8', '#0f172a', '#6b7280', '#312e81'],
    build(c) {
      const g = bodyGradient('g-jeans', c);
      return doc(
        240,
        370,
        `<path d="M56 18 H184 L188 54 L176 352 H130 L120 172 L110 352 H64 L52 54 Z" fill="url(#g-jeans)"/>
         <rect x="56" y="18" width="128" height="26" fill="${dark(c, 0.28)}"/>
         <path d="M62 62 Q78 66 92 60 M178 62 Q162 66 148 60" fill="none" stroke="${light(c, 0.55)}" stroke-width="2.5" stroke-dasharray="5 4" opacity=".8"/>
         <path d="M120 46 L120 172" stroke="${light(c, 0.4)}" stroke-width="2.5" stroke-dasharray="6 5" opacity=".7"/>
         <path d="M70 200 L70 340 M170 200 L170 340" stroke="${light(c, 0.35)}" stroke-width="2.5" stroke-dasharray="6 6" opacity=".55"/>
         <path d="M86 40 L86 58 M154 40 L154 58" stroke="${dark(c, 0.35)}" stroke-width="3"/>`,
        g
      );
    },
  },

  {
    id: 'skirt',
    zone: 'lower',
    audiences: ['women'],
    nameFa: 'دامن',
    nameEn: 'Skirt',
    palette: ['#7e22ce', '#be123c', '#111827', '#a16207', '#0f766e', '#1e3a8a'],
    build(c) {
      const g = bodyGradient('g-skirt', c);
      return doc(
        240,
        300,
        `<path d="M76 20 H164 L170 58 L206 274 Q120 294 34 274 L70 58 Z" fill="url(#g-skirt)"/>
         <rect x="76" y="20" width="88" height="22" fill="${dark(c, 0.32)}"/>
         <path d="M96 60 L84 268 M120 60 L120 278 M144 60 L156 268" stroke="${light(c, 0.28)}" stroke-width="3" opacity=".35"/>`,
        g
      );
    },
  },

  {
    id: 'glasses',
    zone: 'eyewear',
    audiences: ['women', 'men', 'kids'],
    nameFa: 'عینک',
    nameEn: 'Glasses',
    palette: ['#111827', '#78350f', '#6b7280', '#b91c1c', '#0f766e'],
    build(c) {
      const frame = c;
      const lens = mix(c, 0.72, '#ffffff');
      return doc(
        300,
        110,
        `<g fill="${lens}" fill-opacity=".34" stroke="${frame}" stroke-width="7">
           <rect x="18" y="24" width="104" height="62" rx="28"/>
           <rect x="178" y="24" width="104" height="62" rx="28"/>
         </g>
         <path d="M122 44 C138 32 162 32 178 44" fill="none" stroke="${frame}" stroke-width="8" stroke-linecap="round"/>
         <path d="M18 42 L2 28 M282 42 L298 28" fill="none" stroke="${frame}" stroke-width="6" stroke-linecap="round"/>
         <path d="M34 40 Q56 30 78 40" fill="none" stroke="#ffffff" stroke-width="4" opacity=".45"/>`
      );
    },
  },

  {
    id: 'sunglasses',
    zone: 'eyewear',
    audiences: ['women', 'men', 'kids'],
    nameFa: 'عینک آفتابی',
    nameEn: 'Sunglasses',
    palette: ['#111827', '#78350f', '#4c1d95', '#b91c1c'],
    build(c) {
      return doc(
        300,
        110,
        `<g fill="${dark(c, 0.15)}" fill-opacity=".9" stroke="${c}" stroke-width="7">
           <rect x="18" y="22" width="106" height="66" rx="26"/>
           <rect x="176" y="22" width="106" height="66" rx="26"/>
         </g>
         <path d="M124 44 C140 32 160 32 176 44" fill="none" stroke="${c}" stroke-width="8" stroke-linecap="round"/>
         <path d="M18 40 L2 26 M282 40 L298 26" fill="none" stroke="${c}" stroke-width="6" stroke-linecap="round"/>
         <path d="M36 38 Q58 28 80 38" fill="none" stroke="#ffffff" stroke-width="5" opacity=".35"/>`
      );
    },
  },

  {
    id: 'cap',
    zone: 'headwear',
    audiences: ['women', 'men', 'kids'],
    nameFa: 'کلاه کپ',
    nameEn: 'Cap',
    palette: ['#111827', '#1d4ed8', '#b91c1c', '#f8fafc', '#a16207'],
    build(c) {
      return doc(
        260,
        200,
        `<path d="M34 138 C34 42 226 42 226 138 Z" fill="${c}"/>
         <path d="M34 138 Q130 190 236 138 L236 158 Q130 208 34 158 Z" fill="${dark(c, 0.3)}"/>
         <path d="M126 48 L126 138 M96 54 Q86 96 82 136 M164 54 Q174 96 178 136" stroke="${dark(c, 0.28)}" stroke-width="3" opacity=".6" fill="none"/>
         <circle cx="130" cy="50" r="7" fill="${dark(c, 0.35)}"/>`
      );
    },
  },

  {
    id: 'beanie',
    zone: 'headwear',
    audiences: ['women', 'men', 'kids'],
    nameFa: 'کلاه بافت',
    nameEn: 'Beanie',
    palette: ['#111827', '#be123c', '#0f766e', '#f8fafc', '#7e22ce'],
    build(c) {
      const ribs = Array.from({ length: 11 }, (_, i) => {
        const x = 40 + i * 16;
        return `<path d="M${x} 60 Q${x - 3} 100 ${x} 140" />`;
      }).join('');

      return doc(
        240,
        210,
        `<path d="M28 148 C28 48 212 48 212 148 Z" fill="${c}"/>
         <rect x="22" y="136" width="196" height="52" rx="16" fill="${dark(c, 0.22)}"/>
         <g stroke="${dark(c, 0.3)}" stroke-width="3" fill="none" opacity=".55">${ribs}</g>
         <circle cx="120" cy="52" r="12" fill="${light(c, 0.4)}"/>`
      );
    },
  },

  {
    id: 'shawl',
    zone: 'shawl',
    audiences: ['women'],
    nameFa: 'شال و روسری',
    nameEn: 'Shawl',
    palette: ['#7e22ce', '#be185d', '#0f172a', '#f8fafc', '#0d9488', '#a16207'],
    build(c) {
      const outer =
        'M140 8 C56 8 18 84 18 158 C18 236 30 300 26 366 L120 372 C104 300 104 240 108 196 L172 196 C176 240 176 300 160 372 L254 366 C250 300 262 236 262 158 C262 84 224 8 140 8 Z';
      const hole =
        'M140 74 C104 74 88 106 88 148 C88 196 110 226 140 226 C170 226 192 196 192 148 C192 106 176 74 140 74 Z';

      return doc(
        280,
        380,
        `<path d="${outer} ${hole}" fill="${c}" fill-rule="evenodd"/>
         <path d="${outer}" fill="none" stroke="${dark(c, 0.25)}" stroke-width="4" opacity=".7"/>
         <path d="M40 300 C60 320 80 340 96 366 M240 300 C220 320 200 340 184 366" stroke="${light(c, 0.25)}" stroke-width="3" opacity=".35" fill="none"/>
         <path d="M60 180 C70 240 78 300 84 350" stroke="${dark(c, 0.18)}" stroke-width="6" opacity=".35" fill="none"/>
         <path d="M220 180 C210 240 202 300 196 350" stroke="${dark(c, 0.18)}" stroke-width="6" opacity=".35" fill="none"/>`
      );
    },
  },

  {
    id: 'scarf_neck',
    zone: 'neck',
    audiences: ['women', 'men'],
    nameFa: 'شال گردن',
    nameEn: 'Neck scarf',
    palette: ['#be185d', '#111827', '#a16207', '#0f766e', '#7e22ce', '#f8fafc'],
    build(c) {
      return doc(
        230,
        220,
        `<ellipse cx="115" cy="66" rx="58" ry="32" fill="none" stroke="${c}" stroke-width="26"/>
         <path d="M88 92 L74 200 Q96 212 118 200 L112 96 Z" fill="${dark(c, 0.12)}"/>
         <path d="M136 94 L150 190 Q168 200 186 190 L174 90 Z" fill="${c}"/>
         <path d="M74 200 L118 200 M150 190 L186 190" stroke="${light(c, 0.4)}" stroke-width="4" opacity=".5"/>`
      );
    },
  },

  {
    id: 'necklace',
    zone: 'necklace',
    audiences: ['women', 'men'],
    nameFa: 'گردنبند',
    nameEn: 'Necklace',
    palette: ['#f5c542', '#e5e7eb', '#f59e0b', '#d1d5db'],
    build(c) {
      return doc(
        220,
        150,
        `<path d="M40 14 C50 96 170 96 180 14" fill="none" stroke="${c}" stroke-width="4" stroke-linecap="round"/>
         <circle cx="110" cy="102" r="15" fill="${c}"/>
         <circle cx="110" cy="102" r="7" fill="${light(c, 0.5)}"/>
         <g fill="${c}"><circle cx="58" cy="62" r="4"/><circle cx="86" cy="84" r="4"/><circle cx="134" cy="84" r="4"/><circle cx="162" cy="62" r="4"/></g>`
      );
    },
  },

  {
    id: 'belt',
    zone: 'waist',
    audiences: ['women', 'men', 'kids'],
    nameFa: 'کمربند',
    nameEn: 'Belt',
    palette: ['#111827', '#78350f', '#f5c542', '#4b5563'],
    build(c) {
      return doc(
        240,
        90,
        `<rect x="4" y="26" width="232" height="38" rx="10" fill="${c}"/>
         <rect x="98" y="16" width="46" height="58" rx="10" fill="none" stroke="${light(c, 0.45)}" stroke-width="7"/>
         <path d="M104 45 H138" stroke="${light(c, 0.45)}" stroke-width="6"/>
         <g fill="${dark(c, 0.3)}"><circle cx="40" cy="45" r="4"/><circle cx="60" cy="45" r="4"/><circle cx="180" cy="45" r="4"/><circle cx="200" cy="45" r="4"/></g>`
      );
    },
  },

  {
    id: 'bag',
    zone: 'bag',
    audiences: ['women', 'men'],
    nameFa: 'کیف',
    nameEn: 'Bag',
    palette: ['#78350f', '#111827', '#be123c', '#f8fafc', '#7e22ce'],
    build(c) {
      return doc(
        200,
        240,
        `<path d="M64 92 C64 30 136 30 136 92" fill="none" stroke="${dark(c, 0.25)}" stroke-width="11" stroke-linecap="round"/>
         <path d="M34 88 H166 L182 212 Q100 228 18 212 Z" fill="${c}"/>
         <path d="M34 88 H166 L170 122 Q100 134 30 122 Z" fill="${light(c, 0.12)}"/>
         <rect x="94" y="140" width="14" height="16" rx="4" fill="${light(c, 0.6)}"/>`
      );
    },
  },

  {
    id: 'sneaker',
    zone: 'footwear',
    audiences: ['women', 'men', 'kids'],
    nameFa: 'کتانی',
    nameEn: 'Sneaker',
    palette: ['#f8fafc', '#111827', '#1d4ed8', '#be123c', '#a16207'],
    build(c) {
      return doc(
        260,
        160,
        `<path d="M22 120 Q22 62 84 56 L124 54 Q154 52 172 72 L236 100 Q252 108 248 126 L28 130 Z" fill="${c}"/>
         <path d="M20 116 L250 112 L252 132 Q140 148 22 132 Z" fill="${dark(c, 0.55)}"/>
         <g stroke="${dark(c, 0.3)}" stroke-width="4" opacity=".7" fill="none">
           <path d="M92 70 L118 92"/><path d="M100 62 L126 84"/><path d="M108 56 L134 78"/>
         </g>
         <path d="M170 74 Q206 88 232 104" fill="none" stroke="${light(c, 0.4)}" stroke-width="4" opacity=".6"/>`
      );
    },
  },

  {
    id: 'kids_tee',
    zone: 'upper',
    audiences: ['kids'],
    nameFa: 'تی‌شرت بچگانه',
    nameEn: 'Kids tee',
    palette: ['#f59e0b', '#0ea5e9', '#22c55e', '#e11d48', '#8b5cf6'],
    build(c) {
      const g = bodyGradient('g-kids', c);
      return doc(
        240,
        300,
        `<path d="M88 26 C100 44 140 44 152 26 L186 34 L214 78 L206 108 L176 98 L172 94 L172 278 Q120 292 68 278 L68 94 L64 98 L34 108 L26 78 L54 34 Z"
            fill="url(#g-kids)"/>
         <path d="M88 26 C100 46 140 46 152 26" fill="none" stroke="${dark(c, 0.35)}" stroke-width="8"/>
         <path d="M120 150 l10 22 24 3 -18 17 5 24 -21-12 -21 12 5-24 -18-17 24-3 Z" fill="${light(c, 0.78)}" opacity=".9"/>`,
        g
      );
    },
  },

  {
    id: 'kids_dress',
    zone: 'full',
    audiences: ['kids'],
    nameFa: 'پیراهن بچگانه',
    nameEn: 'Kids dress',
    palette: ['#e11d48', '#8b5cf6', '#f59e0b', '#0ea5e9', '#22c55e'],
    build(c) {
      const g = bodyGradient('g-kidsdress', c);
      return doc(
        240,
        330,
        `<path d="M92 26 C104 44 136 44 148 26 L180 34 L196 72 L180 96 L170 88 L172 122 L176 142 L206 318 Q120 336 34 318 L64 142 L68 122 L70 88 L60 96 L44 72 L60 34 Z"
            fill="url(#g-kidsdress)"/>
         <path d="M70 122 L172 122" stroke="${light(c, 0.6)}" stroke-width="8"/>
         <path d="M86 130 Q120 148 154 130" fill="none" stroke="${light(c, 0.75)}" stroke-width="6" opacity=".85"/>
         <circle cx="120" cy="200" r="8" fill="${light(c, 0.75)}"/>`,
        g
      );
    },
  },
];

/**
 * یافتن لباس با شناسه.
 * @param {string} id شناسه.
 * @returns {object|undefined}
 */
export function findGarment(id) {
  return GARMENTS.find((g) => g.id === id);
}

/**
 * لباس‌های مناسب یک ناحیه و مخاطب.
 * @param {string} zone     ناحیه بدن.
 * @param {string} audience مخاطب.
 * @returns {object[]}
 */
export function garmentsFor(zone, audience = 'women') {
  return GARMENTS.filter((g) => g.zone === zone && g.audiences.includes(audience));
}

/**
 * ساخت آدرس داده‌ای SVG برای بارگذاری به‌عنوان تصویر.
 * @param {object} garment لباس.
 * @param {string} color   رنگ.
 * @returns {string}
 */
export function svgDataUrl(garment, color) {
  const markup = garment.build(color || garment.palette[0]);
  return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(markup);
}

/**
 * بارگذاری SVG به‌صورت HTMLImageElement.
 * @param {object} garment لباس.
 * @param {string} color   رنگ.
 * @returns {Promise<HTMLImageElement>}
 */
export function loadGarmentImage(garment, color) {
  return new Promise((resolve, reject) => {
    const img = new Image();
    img.decoding = 'async';
    img.onload = () => resolve(img);
    img.onerror = () => reject(new Error('garment-load-failed'));
    img.src = svgDataUrl(garment, color);
  });
}