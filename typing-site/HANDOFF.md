# HANDOFF — Alert Typing (xlstudy.in)

Ye file naye Claude account/session ke liye hai. Pehle poori padho, phir kaam shuru karo.
Last update: 14 Nov 2026.

## 1. User ke rules (zaroori)
- Jawab **chhote**, seedhe, **Hindi (Devanagari)** me. User Hinglish me likhta hai.
- Bada kaam banane se **pehle plan batao, user ke "yes" ka wait karo**. Chhote fix seedhe kar do.
- **Password kabhi mat daalo.** Hostinger / WordPress / Google login user khud karta hai.
- **Bot token** user khud WP admin me daalta hai, chat me kabhi mat maango.
- Design **AR Typing (artypingplatform.com) jaisa**, par **copy nahi**: AR ka text, passage, logo, code mat uthao.
- Exam ki tareekh khud se mat banao.
- Cron/scheduled job, DNS delete, DB bulk delete: pehle user se poochho.
- **Telegram:** post pehle sirf atul account ke **Saved Messages** ("me") me bhejo. Channel/group me tabhi jab user "yes" bole.
- Telegram message: **professional, kam shabd, sirf fact**. "AI jaisa" mat likho ("आसान", "मेल नहीं खाता", "बिल्कुल Free", bahut emoji: nahi).
- Admit card me personal data hota hai: sirf typing ke niyam use karo.
- ⚠️ VPS **14 Nov 2026** ko expire: user ko renew yaad dilao.

## 2. Project
- Site: **https://xlstudy.in** (brand **Alert Typing** / UPSSSC Alert, "By XL Study"). Purana domain erojgarresult.com → 301 redirect.
- Free typing test site: 129 exam, English + Hindi (Krutidev, Mangal Inscript, Remington Gail), exam jaisi window, result dashboard, Live Typing, 3284 section, Exam Hall, Download PDF, Insight, Typing History, Google login.
- Telegram: channel @upssscalertt, group @upssscalert, support contact **@TypingAlert**. Account "atul" (k tiwari) Telegram MCP me jud ta hai.
- User ke 3284 groups: "3284 आखिरी उम्मीद" @JA3280 (id -1004329143751), "3284 TYPING SKIP अभियान" @typingskip3284 (id -1004217768021), "3284 TYPING GROUP" (id -1004344915499).

## 3. Server
- Hostinger VPS, IP 72.60.192.158, Ubuntu 24.04, Caddy + PHP 8.3-FPM + MariaDB.
- WordPress: `/var/www/erojgarresult`, wp-cli: `wp --allow-root`.
- Terminal: hPanel → VPS → Web console.

## 4. Code aur deploy
- Repo **kdthobbit-eng/exam-hub-files**, theme: `typing-site/examhub-pro/`.
- Push: `cd typing-site && sh tools-push.sh "message"` → PHP lint, preview build, zip, commit, push.
  - Push reject ho (dusre session ka commit): `git pull --rebase`; conflict sirf `examhub-pro.zip` / `preview/index.html` me ho to `git checkout --theirs` + `git rebase --continue`, phir dobara push script chalao.
- **Live karna (13 Dec 2026 se user ka niyam):** push ke baad **Claude khud** live kare: Telegram MCP, account **atul**, bot chat 9132575238 → ☰ Menu → **🔄 Update theme** → **✅ हाँ, Update करो** → "✅ Theme update हो गई, Version: <sha>" aane tak dekho. User se mat kaho. (Dusra raasta: WP admin → eh-settings → Update theme now.)
- Local check: `php -l`, aur passage list ke liye chhota PHP harness (stub `get_option`, `wp_date`, `current_time`) jo `inc/data.php` require karke `eh_live_schedule('')` / `eh_live_schedule('3284')` / `eh_passage_days('en', 7)` print kare.

### Main files
- `inc/data.php` — passages load (`eh_passages()` = passages.json + DB option `eh_bot_passages`), `eh_live_schedule($want)` (Live list; `'3284'` = 3284 set), `eh_passage_days($lang)` (All Exams practice dates).
- `templates/live.php` — Live Typing + 3284 page (info tiles `.eh-3284-grid`, level chips, next-passage button, video card).
- `templates/_test-ui.php`, `assets/eh-typing.js` (engine), `assets/eh-eval.js` (mistakes + dashboard), `assets/eh-hindi.js` (Krutidev/Inscript maps).
- `templates/result.php` (result page), `templates/dashboard.php` (Typing History), `templates/results.php`.
- `functions.php` — `eh_result_verdict()`, `eh_row_speeds()` (history speeds = result page jaise).
- `inc/tgbot.php` — Telegram stats bot.
- `data/exams.json`, `data/passages.json` (indent=1). Passage generator scripts: `tools-news/*.py`.

## 5. Result ke niyam
- **UPSSSC** (`eval: upsssc`): words = keystrokes/5 (keys = screen par likhe akshar), errors = full + half/2, pehli 5 galti maaf, uske baad har galti par **6 shabd** kate (AR jaisa). Speed = net words / max(time, exam minutes).
- **UP Police SI/ASI/Computer Operator** (`eval: uppolice`): net WPM = (words − mistakes) / 15 min; Hindi 25, English 30 (ASI Accounts 15); 15% tak galti (85% accuracy). Poora passage khatam karna zaroori nahi.
- Baaki exams: target words/keys + allowed error %.
- Result page "Total Key Strokes" = screen par diya gaya text (live test agle passage me chala jata hai), kabhi typed keys se kam nahi.
- UP Police exams me word highlight band (`nohl: true`).

## 6. Passages — format aur niyam
- Field: `id` (sirf **chhote akshar**, `sanitize_key` capital ko small kar deta hai), `lang` en/hi, `title`, `text`, `words`, `chars`, `level` E/M/H/S, `day`, `both` (practice me bhi), `added` ("YYYY-MM-DD HH:MM", list me sabse upar), `tag` (3284 me label: "Evening Shift", "Easy"…).
- **Live Typing** sirf sabse nayi `day` ke passages dikhata hai (har din nayi list). `added` wale sabse upar; same time par English pehle, phir random level order.
- **3284 set**: `day: '3284'`, ids `x3284en..`/`x3284hi..`. Upar "Evening Shift"/"New"/tag wale.
- **All Exams**: `both: true` + `added` wale apni tareekh par sabse upar.
- **Hindi text me mana:** `"` `;` `%` `₹` latin akshar, curly quotes. Visarga (ः) theek hai (Mangal Shift+-, Krutidev %). 3284 Hindi me English ank (1947) aur "ई." chalta hai.
- **Duplicate check zaroori:** naye passage ko sab purane + aapas me 8-word shingles se milao; match mile to vaakya badlo. Purane topic dobara mat lo.
- User ka pasand: "thoda hard", levels Easy/Moderate/Hard **random order** me, aaj ki date me.

### Ab tak (Nov 2026)
- 11–13 Nov: news sets hx1/hx2/hx3, Super Hard (S), hx4 (5 Moderate, 13 Nov).
- 14 Nov: **hx5** = 120 Live (EN 60, HI 60) + **x3284enf/hif** = 30 (EN 15, HI 15).
- 3284 exam info (13 Nov): subah — English Netaji Subhas Bose, Hindi Deepawali, shabd Jewellery/Precious/Education/Agitation/01.10.1945, keyboard HP K100, 1 min demo, Alt+Shift language. Shaam — Hindi 1947 vibhajan, Lahore→Amritsar doctor (Moderate–Hard, "थे:" colon, डॉ॰/ई॰), English Indian Army (Medium). Passages "सभी शिफ्टों के पैटर्न व परीक्षा केंद्र से मिली समीक्षा पर आधारित".

## 7. Telegram bot (`inc/tgbot.php`)
- Webhook `/wp-json/eh/v1/tgbot` (secret header). Options: `eh_tgb_token`, `eh_tgb_secret`, `eh_tgb_admins`, `eh_tgb_ids`, `eh_tgb_join`. Bot: @Xlstudy_bot.
- Menu: Today, Last 1 hour, Yesterday, 7 days, Month, Full, Live Typing, Top exams, 🔴 3284 (count), Sign-ups, Admins.
- **📝 पैसेज जोड़ें / 📋 मेरे पैसेज** — sab admin: bhasha → level → title → paste → jhalak → ✅. DB option `eh_bot_passages` me jata hai (theme update se nahi mitta), Live + 3284 + All Exams me sabse upar. Admin sirf apne passage dekhe/hataye, owner sab.
- **➕ Add admin, 🔄 Update theme** (`eh_self_update()`), `/update` — sirf owner.
- Atul account se bot ke button `press_inline_button` se dabaye ja sakte hain (bot chat id 9132575238).

- **Polity PYQ page** `/polity-pyq/` (30 Nov): chhupa page, sirf login (`inc/polity-pyq.php`, `templates/polity-pyq.html`, `data/polity-pyq.json` = 2866 Q&A, 21 adhyay). ★/yaad/hataya user meta `eh_ppyq_state` me (har device par same). Keyboard: ↑↓, Enter agla, S star, Y yaad, Delete hatao, Ctrl+Z wapas.
- **Science PYQ page** `/science-pyq/` (30 Nov): polity jaisa hi chhupa login page (`inc/science-pyq.php`, `templates/science-pyq.html`, `data/science-pyq.json` = 4617 Q&A, 48 adhyay: bhautiki/rasayan/jeev vigyan/praudyogiki). State user meta `eh_spyq_state`, REST `eh/v1/spyq`.

- **HC RO/ARO Rank Checker** `/ahc-ro-aro-rank/` (alias `/hc-ro-rank/`, 13 Dec 2026): `inc/hc-rank.php`, `templates/hc-rank.php`. Candidate sirf digialm response sheet ka **link** deta hai (user ne file upload band karwaya, wapas mat lagao; API me `html` param abhi bhi chalta hai); parser `menu-tbl` (Question ID, Option N ID, Chosen Option) padhta hai, na mile to plain text se. Table `wp_eh_hcrank` (roll no sirf hash `rh`, naam/photo nahi), options `eh_hcr_key` (admin key), `eh_hcr_autokey` (sheets me `rightAns` se, majority), `eh_hcr_cfg` (+/- ank, note). Admin: UPSSSC Alert → **HC RO Rank** me key paste ("QuestionID OptionID", "QID B" bonus, "QID D" drop, "QID #2" option number); save par sab sheets dobara score. REST `eh/v1/hcr` (POST, 15 baar/10 min per IP), `eh/v1/hcr/stats`. Home par hero ke neeche band `.uh-hcr`. Asli sheet se abhi test nahi hua (synthetic sheet se hua).

- **AHC Mains** `/ahc-mains/` (alias `/hc-mains/`, 15 Dec 2026): `inc/mains.php`, `templates/mains.php`, `assets/eh-mains.css/js`, `data/ahc-mains.json` (test + sections A, B, C1, C2, D + model answers + typing passage). Teen mode: **कॉपी** (2 घंटे paper, phir 15 min upload), **टाइपिंग** (AHC typing page `?mains=<id>`, test ka apna ~500 shabd passage, 20 min lock), **एग्जाम** (likhit → jama → 20 min break → typing). Table `wp_eh_mains`. Copy files private: `option eh_mns_dir` (web root ke bahar, warna uploads me hashed folder), sirf `admin-post.php?action=eh_mns_file` se (student khud / admin). Upload 1 MB chunks, photo browser me ~1800px JPEG.
  - Jaanch: WP admin → UPSSSC Alert → **AHC Mains** (khand-war ank + tippani, save / jari / wapas). Student ko ank, rank, tippani sirf **jari** ke baad; model answers jama ke baad. Student page par kabhi mat likho ki copy kaun/kya jaanchta hai.
  - **Abhi sirf admin ko dikhta hai** (user, 15 Dec): option `eh_mns_public` = 0 → `/ahc-mains/` baaki sab ko 404, home button/patti aur drawer link chhupe. User jab bole tab WP admin → AHC Mains → setting "सेक्शन सबको दिखाएँ" tick karo. Typing passage lamba (1,464 shabd), engine use kaatta nahi aur dohrata nahi (`CFG.mains`).
  - **Paid batch ₹699** (user, 15 Dec): `inc/mains-pay.php`, Razorpay Standard Checkout. Fee option `eh_mns_fee` (default 699). Keys `eh_rzp_kid` / `eh_rzp_ksec` **sirf user khud WP admin → AHC Mains → "बैच और पेमेंट" me daalta hai**; chat, code, repo, bot, mini app me kabhi nahi, kabhi mat maango. Order server par banta hai (`eh/v1/mns/order`), `eh/v1/mns/paid` HMAC-SHA256(order|payment, secret) check karke user meta `eh_mns_paid` = 1. Browser band ho gaya to page khulne par Razorpay se order ke payments poochh kar jod deta hai. Table `wp_eh_mns_pay`. Paywall tabhi jab "सिर्फ़ बैच वाले (paid)" (`eh_mns_gate`) on ho. Naya payment → owner ko bot par 💰 message. Admin ko page par "एडमिन के लिए: Pay & Join" test link dikhta hai.
  - Telegram mini app: **✍️ Mains** tab (sirf owner): batch students, payments, copiyon ki ginti, do switch (section sabko dikhe, test sirf batch wale). Fee aur keys sirf WP admin me.
  - Bot (sirf owner): **✍️ AHC Mains — कॉपियाँ** (ginti, 📥 nayi copy bot chat me bhejo, 2 ek baar me). Draft: `#mains <id>` + lines `A 24 | tippani`, `B …`, `C1 …`, `C2 …`, `D …`, `F | poori copy par raay` → sirf draft, student ko nahi dikhta; jari user kare (admin ya ✅ button). Claude draft bhej sakta hai, **✅ jari button khud kabhi mat dabao**.
  - Payment nahi bana: `eh_mns_gate` (admin setting, abhi band) + user meta `eh_mns_paid` (admin me email daal kar). Fee aur Razorpay keys user se aayengi.
  - Naya test: JSON me jodo (ya option `eh_mns_extra`). Test chhupana = admin checkbox (`eh_mns_hidden`), delete nahi.
  - Pattern StudyIQ PDF se (advt 1 Jun 2026, 5.1/5.10/5.11/5.14); official detailed advt padha nahi gaya. Typing ke ank ka formula nahi mila, isliye sirf WPM, 25+ = qualified.

- **Typing sirf login ke baad** (user, 15 Dec): `templates/typing.php` guest ko 🔒 login panel dikhata hai (demo bhi), `eh/v1/result` guest ko 401. Live Typing pehle se login wala.
- **Passage kabhi chhota mat karo** (user ne baar baar kaha): HC RO/ARO typing (`exams.json` me `"long": true`) par 500 shabd ka cut nahi, 20 min ke liye ~2,400+ shabd jod ke dikhte hain.

## 8. Baaki / aage
- Tablet hardware keyboard Hindi fix bana tha (commit f4495e0), user ne "abhi rahne do" bola — maange to wapas lagao.
- Home par "Upcoming Exams (4)" list khaali dikhi thi — user se confirm karna.
- Google Search Console me xlstudy.in + Change of address (baaki).
- Telegram MCP kabhi kabhi is chat me connect nahi hota — tab nayi chat ya user se screenshot.

## Speed work (Dec 16, c86ca97 + a34adf3)
- `eh_passages()` is memoized per request (inc/data.php); the old body is `eh_passages_build()`. Memo resets when the bot passage list changes.
- Typing pages that use the full passage list no longer inline it: `eh_passages_file($lang)` writes `uploads/eh-cache/passages-<lang>-<hash>.json` and `EH_TEST.passagesUrl` points to it; eh-typing.js loads it in the background (Start waits, 3 retries). Pages that pass their own `passages` (live, 3284, Mains, Super TET) still inline. If the file can't be written the list stays inline.
- Google Fonts load without blocking (style_loader_tag for `eh-fonts`). Hero uses `<picture>` with webp (assets/hero-banner-640/960/1774.webp); `.uh-hero-in > picture{display:contents}` keeps the grid. Unsplash photos q=60 with srcset. Logo is assets/logo-mark-128.png.
- PageSpeed mobile home: 93 → 98 (FCP/LCP 1.7 → 1.2 s, TBT 40 → 0, SI 6.6 → 4.0).
- Still open (server only, user's step): Caddy sends no Cache-Control on static files (theme can't set it).

## Admin Panel speed (Dec 16, 0c8ce2d)
- Slow because every tab (KPI strip) and every save re-counted the whole eh_results table (73k+ rows, mediumtext). Now `eh_xlv_cache()` in inc/xl-admin-views.php keeps visits/typing/mocks numbers 60 s and rank 120 s in transients; `?fresh=1` skips the cache. Typing KPI scans only the last 7 days; all-time total is a plain COUNT(*).
- eh-xla.js: any form in `.xla` shows "सेव हो रहा है…"/"खुल रहा है…", a thin top bar, blocks a double submit and keeps the pressed button's name/value (copy form `go`). Tab links dim + top bar while loading.

## AHC Mains premium refresh (Dec 16, 5793a28)
- Owner: "pehle wali website bhi bani rahe, agar main kahun wapas kar do". RESTORE POINT: git branch `backup/mains-old-2026-12-16` (= 71bd0f4, the site just before this change). To roll back the Mains pages only: `git checkout backup/mains-old-2026-12-16 -- typing-site/examhub-pro/templates/mains.php typing-site/examhub-pro/templates/mains-home.php typing-site/examhub-pro/assets/eh-mains.js typing-site/examhub-pro/assets/eh-mains.css typing-site/examhub-pro/inc/mains.php typing-site/examhub-pro/inc/mains-learn.php typing-site/examhub-pro/inc/dash-home.php typing-site/examhub-pro/inc/dash-start.php`, push, Update theme.
- Owner asked: some Hindi, few words, premium, clear where to upload, section-wise. Home: hero with 3 stat tiles + "कॉपी कैसे जमा करें" card, 4-step path, five section cards (guide + tests), Hindi tabs/buttons, short Hindi start-dialog rules. Writing page: upload board, one box per section (A, B, C(i), C(ii), D) with its own फ़ोटो लें / PDF-गैलरी buttons and its own pages, progress "x / 5 खण्ड". Instructions page and guides stay English.
- New helpers: eh_mns_status_hi(), eh_mns_mode_hi(); secmeta has 'hi'. New CSS prefix `.mx-` at the end of eh-mains.css.
- v2 (same day): owner said the Hindi version was too Hindi, not professional: "मिला जुला रहे हिंदी इंग्लिश दोनों", high-tech, premium, sold as a paid course. Now English-first with small Hindi sublines (`.mx-thi`, `.mx-fh`, secmeta 'hi'). Home: hero with sample Report Card (ring, rank, section bars), 6 feature tiles, 4 numbered steps, five section cards, Test Library, gradient-border batch box. Writing page and eh-mains.js strings English ("Upload Your Copy", "Submit Copy", "Page n"). Status/mode labels back to English (`_en`). Restore point is still `backup/mains-old-2026-12-16`; the Hindi v1 is commit 5793a28.
- Photos (fd8197c): owner asked for premium pictures in every Mains section, like the home page. Unsplash photos (same source/licence as front-page.php) via `$pic()` in mains-home.php: hero court photo behind the report card (`.mx-art/.mx-hph`), and a banner `figure.mx-ph` with a glass caption in features, how, sections, test library, pattern/modes. Lazy, srcset 480/800/1200, auto=format (WebP/AVIF).
- Pause/Resume (fd8197c): owner: "jb tk resume test n kre tb tk kuchh bhi timer start mt kro". DB v3 adds `paused`, `psum`, `beat`. eh_mns_times() adds psum + current pause to the start, so nothing expires while paused. Leaving the page (pagehide, fetch keepalive → /mns/pause) or opening the test page again (template, unless Begin/Resume was <15 s ago) pauses it; the #mn-fs dialog then shows "Test paused" + Resume Test → /mns/resume. Uploads are refused while paused. Rules text changed from "timer does not stop" to "pauses until Resume Test". Typing part unchanged.

## AHC Mains test card status + rules (Dec 17)
- Team (Hariom, via owner): Resume/Start inside each test, timer only after Resume, passage rules in easy words, "Test Submitted" + evaluation progress after submit, "View Results" after admin release, test list near the top.
- RESTORE POINT: branch `backup/mains-before-teststate-2026-12-17` (= c596f91). Roll back: `git checkout backup/mains-before-teststate-2026-12-17 -- typing-site/examhub-pro/templates/mains-home.php typing-site/examhub-pro/templates/mains.php typing-site/examhub-pro/templates/_test-ui.php typing-site/examhub-pro/inc/mains.php typing-site/examhub-pro/assets/eh-mains.js typing-site/examhub-pro/assets/eh-mains.css`, push, Update theme.
- `eh_mns_state_html($r)` (inc/mains.php): status box per test card (Start Test / Resume Test / Test Submitted + progress bar + track / Result Out + View Results / Typing complete). `/mns/mine` returns it as `state`; eh-mains.js swaps `[data-st="<id>"]` every 30 s.
- `eh_mns_typing_rules()`, `eh_mns_write_rules()`: easy Hindi rules; shown in the start dialog (copy, typing), on the home "नियम" panel (`#rules`, under the test tabs) and on the typing page (?mains=) above the usual instructions.
- Home order now: hero, Test Library, My Tests, features, how, sections, pattern. Mode buttons read "Start Copy / Start Typing / Start Exam"; sectional "Start" or "Retake".

## Home page cleanup + header fix (Dec 17)
- Owner asked: ☰ menu button to the left on phones, rank checker button + RO/ARO rank band and the big Live Mock cards off the home page (pages stay; reachable from the ☰ menu: Live Mock, new link "HC RO/ARO Rank"), batches stay, no colour change yet (colours to be discussed later).
- RESTORE POINT: branch `backup/home-before-cleanup-2026-12-17` (= a203441). Quick undo of the bands only: `$uh_old_bands = true` in front-page.php.
- Phone header (≤900px): ☰ on the left, "by XL Study" on the right. The phone menu now starts at 900px (was 980px): Chrome desktop mode on a phone (~980px) showed the desktop header with the menu stacked over the logo.
- Hero has 3 buttons (Live Mock Test, Live Typing, HC RO/ARO Typing full width). Home no longer loads eh-mock.css.

## New top bar + left side menu (Dec 17)
- Owner asked for a header like a reference site: floating rounded top bar (side-menu button on the left, "Live Mock" / "Live Typing" pills, Login on the right) and a left slide-in side menu (logo + tagline, English/Hindi typing tiles, menu rows with icons, soft coloured rows for Live Mock / HC RO/ARO Rank / Live Typing / AHC Mains / Admin Panel, social icons and Login or profile at the bottom).
- Markup in header.php (classes `xh-*`), items in `eh_side_items()` (functions.php), CSS at the end of style.css, JS at the end of assets/eh-site.js. `/exams/?lang=en|hi` now preselects the language filter.
- Old header classes (`eh-header`, `eh-nav`, `eh-menu`) are no longer printed; their CSS is left in place but unused.
- Restore point: branch `backup/header-before-sidebar-2026-12-17` (= bd46569).

## Inner pages hub layout + UPSSSC ALERT caps (Dec 17)
- Brand shows as "UPSSSC ALERT" everywhere (eh_caps_brand on eh_opt('brand'), blogname front-end, Rank Math JSON-LD names). e15987d.
- Inner pages (not home): eh_hub_head() = Home pill + right pill + soft tinted hero (icon, kicker, big title, watermark letter); eh_hub_tiles() = "अपनी प्रैक्टिस चुनें" tile grid (2 col desktop, 1 col phone). Used in exams, results, download, blog, info (slim), index (slim), live list view (bare). CSS block "Inner pages: hero band" at end of style.css. Tones: br/green/blue/gold/rose/violet. 8b5d1f5, 3b731bc.
- Layout idea from stenomitra.com only; no text/logo/images copied. Home page and footer unchanged.
- Restore: branch backup/before-redesign-2-2026-12-17 (e586e1f).

## Footer column layout (Dec 17)
- footer.php: `footer.eh-footer.hf` → `.hf-panel` grid (brand+tagline+QR, Typing, Results & Help, Legal (.hf-legal), Social pills), `.hf-bar` copyright row. CSS block "Footer: column layout (Dec 17)" at end of style.css (overrides older .eh-footer rules).
- Phone ≤640px: brand full width, Typing + Results side by side, Legal full width with 2-column list, Social pills full width. 641–980px: 3 cols. Desktop: 5 cols.
- Commits cb94c57, 8f08611. Restore: branch backup/before-footer-2026-12-17 (35bc1b5).

- **AHC Mains study PDFs** (17 Dec 2026): `inc/mains-study.php`. Owner ne 17 Dec ko haan kaha: 5 PDF theme me bhi hain `data/study-pdf/NN.pdf` (+ pages.json); Admin Panel upload unhe replace karta hai. Admin Panel `/xl-admin/?t=study` (Mains → स्टडी PDF) se 5 slot (00 Master Guide, 01 A, 02 B, 03 C, 04 D) upload; file private `eh_mns_dir()` me, option `eh_mns_study`. Bot se bhi: owner PDF bheje caption `#study 00`..`04` → `eh_mns_bot_study`. Padhna/download sirf `admin-post.php?action=eh_mns_study&p=NN` (login + `eh_mns_access`). Dikhti hain: Mains home `#notes`, `/ahc-mains/learn/` aur har guide ke side me "PDF notes".
- **AHC Mains typing tests** (17 Dec): `data/ahc-mains-typing.json` ty01–ty50, kind `typ`, mode sirf typing, Typing tab (`?tab=typ`).

## Speed work 2 (Dec 20)
- Restore point: branch `backup/speed-before-2026-12-20` (= e2042fe).
- Bug from c86ca97: `</picture>` sat inside the hero img's src, so the picture never closed and the whole hero (h1, buttons, stats) sat inside it; `.uh-hero-in>*` did not reach those items. Fixed in front-page.php.
- Hero stats no longer count up (the text re-write held LCP ~2.3 s); CSS pop instead. Hero photo zoom no longer starts at opacity 0. Typing demo runs only while on screen and the tab is visible.
- Images: hero-banner-760.webp and batch-mech-760.webp steps for phones, book-supertet-600.webp re-compressed, logo-mark-128.webp (header + eh_logo_mark).
- Home "Students practising now": `eh_recent_named()` caches the 100 rows with names for 60 s (was up to 100 get_userdata calls per home load).
- Still open (server, not theme): Caddy sends no Cache-Control on static files.

## XL Study Typing Tutor (Dec 20, live f4a0313)
- Owner asked: a full Typing Tutor like the big sites (TypingBaba, SpeedTypingOnline, IndiaTyping studied for lesson order only; no text/code copied), English + Hindi, max chapters, keys checked, in place of the home "Students practising now" table, in every menu, login only.
- RESTORE POINT: branch `backup/before-tutor-2026-12-20` (= 4105d3f).
- Page `/typing-tutor/` (alias `/xl-typing-tutor/`): `inc/tutor.php` (route, REST POST `eh/v1/tutor`, user meta `eh_tut_prog` = {course:{lessonId:{s stars, w best WPM, a acc, n tries, t}}}, daily count option `eh_tut_day_YYYYMMDD`, bot line `eh_tut_stats_line()` in the "अभी लाइव" view), `templates/tutor.php` (guest = 🔒 login panel), `assets/eh-tutor.js` (engine), `assets/eh-tutor.css` (prefix `.xt-`), `assets/eh-tutor-data.js` (lessons).
- Courses: `en` 80 lessons / 12 chapters, `rem` Remington Gail + Krutidev (same keys, the site's KD map) 96 / 15, `insc` Mangal Inscript 93 / 14. Remington text shows in the Krutidev font, so each glyph is the key to press; Inscript shows words plus a key strip for the current word. Keys come from e.code, so no Hindi keyboard install is needed.
- Lessons are built by `tools-tutor/build.js` from `tools-tutor/content-en.js` and `content-hi.js` (edit content there, then `node tools-tutor/build.js`). The build fails if any word can't be typed on its layout or doesn't round-trip (KD: unicodeToKD → kdToUnicode). Hindi content avoids ँ ञ brackets ? " ; % (Alt codes in Krutidev / missing in Inscript); ऊ is typed as m + w.
- Tested: all 269 lessons typed end to end in jsdom with 0 mistakes (every unit reachable on its layout). Layout check page: `preview/tutor-demo.html` (open via raw.githack, not part of the theme).
- Home: `.uh-tt` band at the bottom of the Live Typing section (front-page.php, CSS in eh-home.css); `$recent` query removed from the home page. Links: side menu (NEW badge) + Typing World tile, header pill (wide screens), footer Typing column, member links, guest default menu, /exams/ hub tile, dashboard card (`.dh-gc-tt`).

## Typing speed fix (Dec 21) — student said typing and Backspace lag
- Cause: the live mistake counter matched ALL typed words against the whole passage after every pause (cost grows with every word; long 20-min passages made it heavy), plus Hindi text re-converted from the first letter ~5 times per key and the whole box rewritten per key.
- Fix (assets/eh-typing.js): `liveErrors()` keeps words >40 behind counted (`LS` cache) and re-matches only the tail; `current()` keeps the converted finished words (`CU`) and converts only the word being typed; `typedWords()` memo; `spanAt()` uses cached spans; `render()` changes only the end of the textarea (setRangeText). Result page still uses the full compare (unchanged).
- Checked: same live counts as before (100–500 words), split conversion identical on 20k cut points; jsdom at ~550 words typed: Backspace 1124 → 62 ms (English), 318 → 48 ms (Krutidev).
- Restore: branch `backup/before-typing-speed-2026-12-21` (= e998d77): `git checkout backup/before-typing-speed-2026-12-21 -- typing-site/examhub-pro/assets/eh-typing.js`, push, Update theme.

## AHC Mains day PDF for XL Copy Check (Dec 21, commit 1196671)
- inc/mains-daypdf.php. Admin Panel → AHC Mains → सभी कॉपियाँ (/xl-admin/?t=copies) top form "दिन की PDF": date + से/तक time → admin-post.php?action=eh_mns_daypdf (manage_options + nonce; logged out = 400). Built on the server with Imagick (PDF pages at 130 dpi), streamed as download; cached file daypdf-*.pdf in eh_mns_dir() (older than 3 days deleted).
- Only status 'submitted' copies (not typing), submit order. Pages: sections in paper order, upload order inside. Code = "C<id>".
- Page 905x868 pt: left 110 pt info strip (no ink) | A4 copy | 200 pt blank writing margin; 26 pt top label strip (Helvetica, ASCII names). %XLCC-INDEX split=0.12151, top=0.02996 → app + tools/split_checked.py give the student copy + margin.
- Server check: wp eval 'eh_dpf_build(from,till)' → copies/pages/skipped. 21 Dec 00:00-19:25: 30 copies, 46 pages, 15 s, 8.9 MB.
- Copies never leave the server except this admin download (safety check blocked moving them to Claude's workspace).

## Live Typing HC — one full passage per test (Dec 22, ead91ce)
- Owner (22 Dec): students complained a test ran 2-3 different passages back to back. Rule now: each Live passage is ONE complete editorial (yesterday's news/editorials), Hard, never split, never joined with another.
- Each passage is >= 14,400 chars (engine need = 20 min x 720), so eh-typing.js shows it alone and never repeats it. inc/data.php: for the HC list, `if ($len >= $need && ($q >= 1 || $hc)) break;` so a passage that is long enough on its own gets plist = [itself] (old short passages still join as before).
- 22 Dec set: ids hc1222h01..h20, day 2026-12-22, level H, ~15,000-16,500 chars each. Restore: branch backup/before-live-1222-2026-12-22 (= dac8e85).
