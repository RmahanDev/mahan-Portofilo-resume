# Graph Report - mahan-Portofilo-resume  (2026-12-03)

## Corpus Check
- 105 files · ~354,358 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 44 file(s) not represented in the graph (top: .css 15, .woff 9, .woff2 9)

## Summary
- 996 nodes · 2089 edges · 110 communities (30 shown, 80 thin omitted)
- Extraction: 83% EXTRACTED · 17% INFERRED · 0% AMBIGUOUS · INFERRED: 346 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `37272d9f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- plugins.min.js
- mapbox-gl.js
- jquery-3.4.1.min.js
- Bt
- stats.php
- i
- r
- J
- gr
- ut
- At
- schedule.php
- core.php
- app/theme.php
- helpers.php
- app/tools.php
- Ae
- راهنمای نصب روی هاست cPanel
- Vt
- common.js
- publish.js
- PDO
- Ct
- me
- enhance.js
- Ue
- ne
- 2026_11_27_003_php2shell_article_images.php
- seed.php
- e
- resources.php
- 2026_10_25_002_categories.php
- admin.js
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- tools.js
- t
- CLAUDE.md
- .claude/CLAUDE.md
- Xt
- st
- track_visit
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- deployment
- {closure#1}
- {closure#1}
- {closure#1}
- setting
- Gt
- U

## God Nodes (most connected - your core abstractions)
1. `Bt` - 37 edges
2. `i()` - 32 edges
3. `o()` - 32 edges
4. `J` - 26 edges
5. `a()` - 26 edges
6. `ut` - 25 edges
7. `E()` - 25 edges
8. `r()` - 25 edges
9. `h()` - 24 edges
10. `n()` - 24 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --calls--> `rows()`  [INFERRED]
  admin/stats.php → app/helpers.php
- `{closure#3}()` --calls--> `rows()`  [INFERRED]
  admin/stats.php → app/helpers.php
- `theme_font_info()` --calls--> `theme_font_path()`  [INFERRED]
  admin/theme.php → app/theme.php
- `{closure#1}()` --calls--> `row()`  [INFERRED]
  admin/stats.php → app/helpers.php
- `{closure#1}()` --calls--> `row()`  [INFERRED]
  admin/index.php → app/helpers.php

## Import Cycles
- None detected.

## Communities (110 total, 80 thin omitted)

### Community 0 - "plugins.min.js"
Cohesion: 0.08
Nodes (51): M(), a(), b(), t(), c(), d(), E(), en() (+43 more)

### Community 1 - "mapbox-gl.js"
Cohesion: 0.03
Nodes (26): an(), bu(), Cn(), Ct(), Do(), ei(), en(), Gi() (+18 more)

### Community 2 - "jquery-3.4.1.min.js"
Cohesion: 0.07
Nodes (42): A(), Ae(), b(), be(), bt(), ce(), ct(), d() (+34 more)

### Community 3 - "Bt"
Cohesion: 0.08
Nodes (3): xt(), Bt, Ft

### Community 5 - "i"
Cohesion: 0.17
Nodes (30): a(), c(), ce(), e(), ee(), f(), h(), he() (+22 more)

### Community 6 - "r"
Cohesion: 0.11
Nodes (29): _a(), ao(), ba(), bo(), co(), da(), eo(), fa() (+21 more)

### Community 7 - "J"
Cohesion: 0.16
Nodes (3): X(), Y(), J

### Community 8 - "gr"
Cohesion: 0.18
Nodes (26): Ar(), Bt(), dr(), _e(), Et(), gr(), hr(), Ir() (+18 more)

### Community 11 - "schedule.php"
Cohesion: 0.22
Nodes (18): render_schedule(), fa_digits(), gregorian_to_jalali(), jalali_date(), jalali_month_names(), schedule_check_allowed(), schedule_date_text(), schedule_day_text() (+10 more)

### Community 12 - "core.php"
Cohesion: 0.10
Nodes (18): {closure#1}(), {closure#1}(), csrf_field(), csrf_token(), current_admin(), login_failed(), login_locked(), login_succeeded() (+10 more)

### Community 13 - "app/theme.php"
Cohesion: 0.13
Nodes (32): save_setting(), {closure#3}(), theme_build_css(), theme_clear_favicon_files(), theme_color(), theme_color_label(), theme_declarations(), theme_defaults() (+24 more)

### Community 14 - "helpers.php"
Cohesion: 0.16
Nodes (8): latest_posts(), phone_international(), project_category_names(), related_projects(), rows(), published_tools(), tool_categories_in_use(), tool_files()

### Community 15 - "app/tools.php"
Cohesion: 0.11
Nodes (19): client_ip(), meta_text(), captcha_challenge(), captcha_sign(), captcha_solve(), captcha_token_valid(), faq_parse(), format_bytes() (+11 more)

### Community 16 - "Ae"
Cohesion: 0.15
Nodes (15): Ae(), al(), cl(), el(), Es(), hl(), il(), i (+7 more)

### Community 17 - "راهنمای نصب روی هاست cPanel"
Cohesion: 0.14
Nodes (12): اجرای محلی (اختیاری), به‌روزرسانی سایت بعد از هر Push, راهنمای نصب روی هاست cPanel, سئو و معرفی سایت به گوگل, نکات مهم, پیش‌نیازها, ۱. ساخت دیتابیس در cPanel, ۲. انتخاب نسخه PHP (+4 more)

### Community 19 - "common.js"
Cohesion: 0.23
Nodes (4): formError(), formSuccess(), submitForm(), submitMSG()

### Community 20 - "publish.js"
Cohesion: 0.41
Nodes (12): choose(), makeWheel(), monthDays(), paint(), refresh(), scrollWheel(), selectedText(), setDayCount() (+4 more)

### Community 21 - "PDO"
Cohesion: 0.13
Nodes (9): db(), db_connect(), str_contains(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}() (+1 more)

### Community 23 - "me"
Cohesion: 0.16
Nodes (18): be(), cr(), d(), De(), Dt(), fr(), g(), ge() (+10 more)

### Community 24 - "enhance.js"
Cohesion: 0.57
Nodes (6): finish(), frame(), playBar(), render(), show(), startReveal()

### Community 25 - "Ue"
Cohesion: 0.29
Nodes (4): Fe(), Oe(), pe(), Ue()

### Community 27 - "ne"
Cohesion: 0.33
Nodes (6): Di(), Ji(), ne(), Qi(), _t(), Yi()

### Community 30 - "e"
Cohesion: 0.17
Nodes (12): theme_field_html(), theme_font_info(), store_upload(), {closure#1}(), field_default(), field_options(), read_field(), render_field() (+4 more)

### Community 34 - "admin.js"
Cohesion: 0.42
Nodes (6): changed(), counts(), globalValue(), normalize(), paint(), refresh()

### Community 51 - "tools.js"
Cohesion: 0.20
Nodes (12): endpoint(), getJson(), initFaq(), openFromHash(), setOpen(), runCaptcha(), step(), sha256Hex() (+4 more)

### Community 55 - "t"
Cohesion: 0.18
Nodes (11): As(), b(), Jt(), k(), ko(), ks(), _o(), _s() (+3 more)

### Community 59 - "CLAUDE.md"
Cohesion: 0.50
Nodes (3): Article code blocks, Article images, graphify

### Community 83 - "Xt"
Cohesion: 0.31
Nodes (8): Gt(), Nt(), Qe(), qt(), se(), Vt(), Xt(), Zt()

### Community 93 - "track_visit"
Cohesion: 0.27
Nodes (11): analytics_browser(), analytics_device(), analytics_is_bot(), analytics_os(), analytics_referrer(), analytics_timer_token(), analytics_timer_token_for_page(), analytics_timer_visit() (+3 more)

### Community 106 - "setting"
Cohesion: 0.16
Nodes (15): absolute_url(), setting(), settings(), auto_migrate(), migration_names(), migrations_pending(), run_migrations(), redirect_to_canonical_host() (+7 more)

## Knowledge Gaps
- **80 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `E()` connect `plugins.min.js` to `i`, `Ct`?**
  _High betweenness centrality (0.088) - this node is a cross-community bridge._
- **Are the 19 inferred relationships involving `i()` (e.g. with `A()` and `M()`) actually correct?**
  _`i()` has 19 INFERRED edges - model-reasoned connections that need verification._
- **Should `plugins.min.js` be split into smaller, more focused modules?**
  _Cohesion score 0.0754897276636407 - nodes in this community are weakly interconnected._
- **Why does `i()` connect `i` to `plugins.min.js`, `mapbox-gl.js`, `jquery-3.4.1.min.js`, `r`, `J`, `Ae`, `me`, `t`, `ne`?**
  _High betweenness centrality (0.068) - this node is a cross-community bridge._
- **Are the 24 inferred relationships involving `o()` (e.g. with `ce()` and `De()`) actually correct?**
  _`o()` has 24 INFERRED edges - model-reasoned connections that need verification._
- **Should `mapbox-gl.js` be split into smaller, more focused modules?**
  _Cohesion score 0.026466916354556804 - nodes in this community are weakly interconnected._
- **Why does `Z()` connect `plugins.min.js` to `jquery-3.4.1.min.js`, `i`, `J`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._