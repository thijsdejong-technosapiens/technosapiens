# Local page performance research (Techno Sapiens)

**Date audited:** 2026-12-16  
**Environment:** `https://technosapiens.test` (Laravel Herd, local TLS)  
**Build:** production webpack (`npm run build`); frontend CSS on disk ≈ **107 KiB** minimized (`technosapiens-frontend-73a306ef7dcbfe45fca1.min.css`). Prior watch build left a ~534 KiB unminified-style CSS; watch was stopped before this audit.  
**Tooling:** Lighthouse 12 via `npx lighthouse@12`, Chrome `/Applications/Google Chrome.app/Contents/MacOS/Google Chrome`, form factors mobile (all URLs) + desktop (home, about, contact). Raw JSON under `/tmp/ts-perf/`.

---

## 1. Method & caveats

### Method

1. Stopped webpack `--watch` / `npm run dev`, ran `npm run build` (production hashes + cssnano/terser).
2. For each URL: Lighthouse Performance only, `throttling-method=simulate`, `--ignore-certificate-errors`, headless Chrome.
3. Curl HTML with a mobile Chrome UA; counted `<script`, `rel=stylesheet`, `<img`; noted Herd / GTM / reCAPTCHA / brands.
4. Cross-checked theme/plugin source for global enqueue, fonts, Dialog, Image `fetchpriority`, Gravity Forms / reCAPTCHA, GSAP chunks.

### Caveats (local ≠ production)

| Factor | Impact on these numbers |
| --- | --- |
| **Herd Studio** injects `/herd-studio/loader.js` → loads `herd-studio/main-*.js` (~**2035 KiB** transfer on every page). Dominates `total-byte-weight` and `unused-javascript`. **Local-only contamination** — not shipped to production. | Inflates transfer ~2 MiB; unused-JS “savings” largely Herd. Performance *scores* still usable but byte-weight audits are not production-representative. |
| No CDN, no page cache, local PHP | TTFB ~170–240 ms is fine for local; production CDN/cache should be better or different. |
| Simulated throttling | Mobile scores look strong while Speed Index stays mediocre; desktop LCP can look worse relative to “fast CPU” expectations. |
| Third parties (GTM, Cookiebot, reCAPTCHA) | Present on local as on a live-like stack; consent/tag timing may differ in prod. |
| Fonts | Theme uses `rel="prefetch"` (not `preload`) for three Plus Jakarta Sans woff2 files — weaker than preload for first paint. |

**Adjusted mental model:** subtract ~2 MiB Herd + its unused-JS noise when prioritizing production work. Remaining heavy hitters: reCAPTCHA (~360 KiB script), GTM (~186 KiB), Cookiebot, Gravity Forms CSS/JS on contact, GSAP section chunks where used.

---

## 2. Scores & Core Web Vitals (per page)

Values from Lighthouse JSON: `categories.performance.score`, audits `first-contentful-paint`, `largest-contentful-paint`, `total-blocking-time`, `cumulative-layout-shift`, `speed-index`, `server-response-time`, `total-byte-weight`, `network-requests.details.items` length.

### Mobile (required — all URLs)

| Page | Perf | FCP | LCP | TBT | CLS | Speed Index | TTFB | Transfer | Reqs |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `/` | **91** | 1.2 s | 2.1 s | 110 ms | 0.098 | 5.6 s | 220 ms | 3013 KiB | 51 |
| `/about/` | **96** | 1.0 s | 1.5 s | 110 ms | 0.031 | 5.0 s | 210 ms | 2996 KiB | 71 |
| `/contact/?topic=meet` | **74** | 1.5 s | **4.9 s** | 130 ms | 0.066 | 6.2 s | 220 ms | 3234 KiB | 79 |
| `/privacybeleid/` | **95** | 0.9 s | 2.4 s | 80 ms | 0.015 | 4.6 s | 190 ms | 2938 KiB | 46 |
| `/algemene-voorwaarden/` | **95** | 1.0 s | 1.5 s | 165 ms | 0.003 | 4.7 s | 180 ms | 2943 KiB | 46 |
| `/cookieverklaring/` | **96** | 0.9 s | 1.5 s | 130 ms | 0.018 | 4.5 s | 180 ms | 2942 KiB | 49 |

### Desktop (home + contact + about)

| Page | Perf | FCP | LCP | TBT | CLS | Speed Index | TTFB | Transfer | Reqs |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `/` | **60** | 0.9 s | **3.8 s** | 220 ms | 0.098 | 4.9 s | 170 ms | 3014 KiB | 51 |
| `/about/` | **75** | 1.0 s | 1.5 s | 290 ms | 0.031 | 3.0 s | 240 ms | 2994 KiB | 71 |
| `/contact/?topic=meet` | **53** | 1.4 s | **3.1 s** | 290 ms | **0.133** | 4.9 s | 180 ms | 3234 KiB | 79 |

### LCP elements & phases (selected)

| Run | LCP node (selector / label) | Dominant phase |
| --- | --- | --- |
| home-mobile / home-desktop | `h2.section-heading__title` — “Bouwen aan digitale oplossingen…” | **Render Delay** ~71–84% of LCP (`largest-contentful-paint-element`) |
| contact-mobile / contact-desktop | `div.hm-main-hero__content > p` — hero supporting copy | **Render Delay** ~80–87% (contact-mobile ~4.3 s of 4.9 s) |
| about-* | `div.hm-main-hero__content > p` | Text LCP; score still strong |
| privacy / terms / cookies | `section-content__text > p` | Text LCP |

**Interpretation:** LCP is text waiting on CSS/font/main-thread work, not a large hero image. Contact’s render delay aligns with Gravity Forms render-blocking CSS + large JS surface.

### HTML inventory (curl, mobile UA)

| Page | `<script` | `rel=stylesheet` | `<img` | Herd | GTM | reCAPTCHA | `section-brands` | Dialog handles |
| --- | ---: | ---: | ---: | --- | --- | --- | --- | --- |
| home | 16 | 8 | 13 | yes | yes | yes | yes | yes |
| about | 15 | 8 | 43 | yes | yes | yes | yes | yes |
| contact | **38** | **10** | 18 | yes | yes | yes | yes | yes |
| privacy | 14 | 6 | 13 | yes | yes | yes | yes | yes |
| terms | 14 | 6 | 13 | yes | yes | yes | yes | yes |
| cookies | 15 | 7 | 13 | yes | yes | yes | yes | yes |

Notes from HTML:

- Herd: `<script type="module" src="/herd-studio/loader.js">` inside `</head>` (injected; not theme code).
- GTM hard-coded after `</head>` in theme (`header.php`).
- No `fetchpriority` on any audited page HTML; brand logos use `loading="lazy"` (12–42 lazy imgs).
- Contact uniquely loads Gravity Forms theme CSS (4 stylesheets) + GF JS stack (jquery, gravityforms, conditional_logic, theme vendors, etc.) + `section-chat-form` assets.

### Production dist sizes (post-`npm run build`)

| Asset | Size on disk | Role |
| --- | ---: | --- |
| `technosapiens-frontend-*.min.css` | **107 KiB** | Global CSS (was ~534 KiB under watch) |
| `technosapiens-frontend-*.min.js` | ~5.8 KiB | Theme frontend entry |
| `technosapiens-chunk-9437-*.min.js` | **536 KiB** | Vendor (Three.js) — **not** requested on these six URLs |
| `technosapiens-chunk-section-cards-gsap-*.min.js` | 86 KiB disk / ~33 KiB transfer | Loaded on home |
| `technosapiens-chunk-section-techstack-gsap-*.min.js` | 51 KiB disk / ~20 KiB transfer | Loaded on about |
| `technosapiens-Dialog-*.min.js` | **28 B** stub (`!function(){"use strict"}();`) | Still enqueued globally; real Dialog code lives in related chunks / `initDialogs` |

---

## 3. Ranked improvements (P0 / P1 / P2)

Impact ≈ expected CWV / score effect in production. Effort = S/M/L. Owner = theme | plugin | content | ops/local.

### P0

| # | Improvement | Impact | Effort | Owner | Evidence |
| --- | --- | --- | --- | --- | --- |
| 1 | **Treat Herd Studio as local-only** when reading byte-weight / unused-JS. For local Lighthouse baselines, disable Herd Studio injection or exclude `/herd-studio/*`. | Unblocks honest budgets (~2 MiB / ~1 MiB “unused JS” today) | S | ops/local | Every run: top transfer `https://technosapiens.test/herd-studio/main-DLT-F9lV.js` ~2035 KiB; `unused-javascript` wastedBytes ~1 001 087 |
| 2 | **Contact: cut render-blocking Gravity Forms CSS / shrink render delay** (defer non-critical GF theme CSS, delay GF JS until chat UI interaction, or slim Orbital theme CSS). | High — contact mobile LCP **4.9 s** (score 74); desktop **53**; render-blocking GF framework CSS + frontend CSS (~400 ms est. savings desktop) | M | plugin + theme | `contact-*-json` → `audits.render-blocking-resources`, `unused-css-rules` (GF `gravity-forms-theme-framework.min.css`, `…-foundation.min.css`); HTML: 38 scripts / 10 stylesheets |
| 3 | **Defer or gate sitewide reCAPTCHA Enterprise** until consent / form intent where product allows (GF documents intentional sitewide load for v3 scoring). | High bytes + third-party main-thread (~360 KiB `recaptcha__nl.js` + anchor iframe on **every** page including legal) | M | plugin / product | HTML all pages: `gforms_recaptcha_recaptcha-js` → `google.com/recaptcha/enterprise.js`; plugin comment `class-gf-recaptcha.php:1294–1296` (“needed on every … page”); `requires_recaptcha_script()` front-end always when API initializes (`:1207–1208`) |

### P1

| # | Improvement | Impact | Effort | Owner | Evidence |
| --- | --- | --- | --- | --- | --- |
| 4 | **Load GTM only after consent (or move into Cookiebot/GTM Consent Mode properly)**; fix placement (currently between `</head>` and `<body>`). | Medium — ~186 KiB + Cookiebot chain; third-party blockingTime GTM up to ~47 ms mobile home | S–M | theme + tags | `header.php:39–44`; Lighthouse `third-party-summary` / unused GTM |
| 5 | **Fonts: `preload` (+ `crossorigin`) for critical weights instead of `prefetch`** (or subset / fewer weights). | Medium — LCP is mostly **Render Delay** on text; prefetch does not prioritize for first paint | S | theme | `header.php:30–35`; LCP phases render delay 71–87% |
| 6 | **Remove or replace `section-brands` on legal pages** (privacy / terms / cookies). | Medium content weight + CSS (`section-brands-style`) + 12 lazy logos on pages that don’t need social proof | S | content | Curl: `section-brands` present; 13 imgs on privacy/terms/cookies; brands CSS in stylesheet list |
| 7 | **Gate global Dialog enqueue** (`ts_global_enable_core_dialog_assets` defaults `true`) so pages without `<dialog>` skip scripts. | Low–medium request/parse noise; Dialog file is empty stub but still two requests | S | theme | `GlobalScripts.php:28–30`, `:118–124`; HTML always `ts-dialog-js` + `ts-dialog-init-js` |
| 8 | **Contact CLS (desktop 0.133)** — investigate chat-form / gradient-bands / GF layout; promote composited animations. | Medium CLS (fails “good” &lt; 0.1 on desktop contact) | M | theme | `contact-desktop` CLS 0.133; `non-composited-animations` → `.gradient-band` under `section-chat-form__card-background` |

### P2

| # | Improvement | Impact | Effort | Owner | Evidence |
| --- | --- | --- | --- | --- | --- |
| 9 | **Home CLS 0.098** (borderline) — reserve space for late sections / font swap / brands. | Low–medium | M | theme | home CLS 0.098 both form factors |
| 10 | **Audit GSAP chunk loading** on home (`section-cards-gsap` ~33 KiB transfer + unused portion) and about (`section-techstack-gsap`); keep dynamic import but avoid eager path on mobile if tilt unused. | Low | M | theme | Home network: `technosapiens-chunk-section-cards-gsap-*.min.js`; about: techstack gsap; disk 86 / 51 KiB |
| 11 | **Ensure Three.js vendor chunk (536 KiB) stays route-only** (section-3dfolio). Confirm never pulled into global frontend. | Prevent regression | S (verify) | theme | Dist `technosapiens-chunk-9437-*.min.js` 536 KiB; not in these six pages’ network lists |
| 12 | **Hero LCP strategy:** if hero copy is intended LCP, reduce CSS blocking ahead of `hm-main-hero`; if heading below fold is LCP (home), consider content/CSS so above-the-fold hero paints first. | Medium UX clarity | M | theme + content | home LCP = `section-heading__title` at `boundingRect.top` 492 (below first screen) |
| 13 | **Image::render `fetchpriority`** only applies when `lazy === false`; heroes currently aren’t using eager+high — optional for true LCP images. | Low on these text-LCP pages | S | theme | `Image.php:296–304` |

---

## 4. Follow-up ticket titles

Ready for `/to-tickets` or `/implement`:

1. **Perf: Defer Gravity Forms CSS/JS on contact chat-form until interaction**  
2. **Perf: Consent-gate GTM + document Herd Studio exclusion for local Lighthouse**  
3. **Perf: Switch theme font `prefetch` to critical `preload` (with crossorigin)**  
4. **Content: Remove section-brands from privacy / terms / cookie declaration pages**  
5. **Perf: Disable global Dialog enqueue when no dialogs on page (filter default off or detect)**  

---

## 5. Theme / plugin cross-check (citations)

| Topic | Finding | Source |
| --- | --- | --- |
| Font hints | Three `rel="prefetch" as="font"` links for Plus Jakarta Sans regular/500/700 | `public/wp-content/themes/technosapiens/header.php:30–35` |
| GTM | Async GTM `GTM-57QBDZXW` + inline `dataLayer`/`gtag` **after** `</head>` | `header.php:39–44` |
| Dialog global | Filter `ts_global_enable_core_dialog_assets` defaults **true**; enqueues `Dialog.js` + `initDialogs.js` on `wp_enqueue_scripts` priority 9 | `inc/core/scripts/GlobalScripts.php:28–30`, `:53–59`, `:118–124` |
| Section CSS/JS | Conditional on `has_block('acf/section-' . SECTION_SLUG)` | `inc/features/section-reference/SectionReferenceTrait.php:73–84`, `:152–163` |
| Main hero CSS | Enqueued when preset active via `initFrontendAssets` | `inc/features/header-module/presets/main-hero/MainHeroPreset.php:203–205` |
| Image fetchpriority | Auto `fetchpriority="high"` only when `lazy === false` | `inc/core/utils/Image.php:296–304` |
| reCAPTCHA sitewide | Explicit GF design: enterprise script on every front-end page for interaction scoring | `plugins/gravityformsrecaptcha/class-gf-recaptcha.php:320–321`, `:1197–1208`, `:1291–1296` |
| Brands on legal | Present in HTML for privacy/terms/cookies (content composition) | Curl inventory; brands CSS in stylesheet lists |
| GSAP | Dynamic chunks for cards / techstack (and others in dist) | Dist + home/about network; section JS pattern |
| Three.js | Large vendor chunk exists; not loaded on audited URLs | Dist `chunk-9437` 536 KiB; absent from Lighthouse network top lists |
| Herd | `loader.js` + ~2 MiB main bundle | HTML + Lighthouse `network-requests` / `total-byte-weight` |

---

## 6. Sources appendix

### Lighthouse JSON (`/tmp/ts-perf/`)

| File | URL | Form factor |
| --- | --- | --- |
| `home-mobile.json` | `https://technosapiens.test/` | mobile |
| `home-desktop.json` | `https://technosapiens.test/` | desktop |
| `about-mobile.json` | `https://technosapiens.test/about/` | mobile |
| `about-desktop.json` | `https://technosapiens.test/about/` | desktop |
| `contact-mobile.json` | `https://technosapiens.test/contact/?topic=meet` | mobile |
| `contact-desktop.json` | `https://technosapiens.test/contact/?topic=meet` | desktop |
| `privacy-mobile.json` | `https://technosapiens.test/privacybeleid/` | mobile |
| `terms-mobile.json` | `https://technosapiens.test/algemene-voorwaarden/` | mobile |
| `cookies-mobile.json` | `https://technosapiens.test/cookieverklaring/` | mobile |
| `summary.json` | Aggregated metrics used while drafting | — |

Primary Lighthouse fields used: `categories.performance.score`; audits `first-contentful-paint`, `largest-contentful-paint`, `largest-contentful-paint-element`, `total-blocking-time`, `cumulative-layout-shift`, `speed-index`, `server-response-time`, `total-byte-weight`, `network-requests`, `render-blocking-resources`, `unused-javascript`, `unused-css-rules`, `third-party-summary`, `non-composited-animations`.

### HTML captures

`/tmp/ts-perf/html/{home,about,contact,privacy,terms,cookies}.html` — curl with mobile Chrome UA.

### Theme / plugin paths

- `public/wp-content/themes/technosapiens/header.php`
- `public/wp-content/themes/technosapiens/inc/core/scripts/GlobalScripts.php`
- `public/wp-content/themes/technosapiens/inc/core/utils/Image.php`
- `public/wp-content/themes/technosapiens/inc/features/section-reference/SectionReferenceTrait.php`
- `public/wp-content/themes/technosapiens/inc/features/header-module/presets/main-hero/MainHeroPreset.php`
- `public/wp-content/plugins/gravityformsrecaptcha/class-gf-recaptcha.php`
- Dist after build: `public/wp-content/themes/technosapiens/dist/` (hashed `*.min.css` / `*.min.js`)

### Build verification

- Before: `technosapiens-frontend.min.css` ≈ 534 KiB (watch).  
- After `npm run build`: hashed frontend CSS **107 KiB** minimized; webpack reported successful production compile (~3.5 s).
