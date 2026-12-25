# Graph Report - mahan-Portofilo-resume  (2026-12-25)

## Corpus Check
- 149 files · ~384,670 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 46 file(s) not represented in the graph (top: .css 16, .woff 9, .woff2 9)

## Summary
- 1177 nodes · 2333 edges · 148 communities (37 shown, 111 thin omitted)
- Extraction: 81% EXTRACTED · 19% INFERRED · 0% AMBIGUOUS · INFERRED: 434 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a4a9a508`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- plugins.min.js
- mapbox-gl.js
- jquery-3.4.1.min.js
- Bt
- str_contains
- i
- r
- J
- gr
- setting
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
- security.php
- {closure#1}
- enhance.js
- Ue
- str_ends_with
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
- str_starts_with
- CLAUDE.md
- .claude/CLAUDE.md
- app/contact.php
- me
- contact.php
- 2026_12_25_002_dakhlokharj_project.php
- track_visit
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- deployment
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- setting
- At
- t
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
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- {closure#1}
- Xt
- ne

## God Nodes (most connected - your core abstractions)
1. `Bt` - 37 edges
2. `str_contains()` - 36 edges
3. `i()` - 32 edges
4. `o()` - 32 edges
5. `J` - 26 edges
6. `a()` - 26 edges
7. `ut` - 25 edges
8. `E()` - 25 edges
9. `r()` - 25 edges
10. `h()` - 24 edges

## Surprising Connections (you probably didn't know these)
- `theme_font_info()` --calls--> `theme_font_path()`  [INFERRED]
  admin/theme.php → app/theme.php
- `{closure#1}()` --calls--> `row()`  [INFERRED]
  sitemap.php → app/helpers.php
- `{closure#1}()` --calls--> `row()`  [INFERRED]
  admin/index.php → app/helpers.php
- `{closure#1}()` --calls--> `row()`  [INFERRED]
  admin/stats.php → app/helpers.php
- `{closure#2}()` --calls--> `rows()`  [INFERRED]
  admin/stats.php → app/helpers.php

## Import Cycles
- None detected.

## Communities (148 total, 111 thin omitted)

### Community 0 - "plugins.min.js"
Cohesion: 0.05
Nodes (53): M(), a(), b(), t(), c(), d(), E(), en() (+45 more)

### Community 1 - "mapbox-gl.js"
Cohesion: 0.03
Nodes (26): an(), bu(), Cn(), Ct(), Do(), ei(), en(), Gi() (+18 more)

### Community 2 - "jquery-3.4.1.min.js"
Cohesion: 0.07
Nodes (42): A(), Ae(), b(), be(), bt(), ce(), ct(), d() (+34 more)

### Community 3 - "Bt"
Cohesion: 0.09
Nodes (3): xt(), Bt, Ft

### Community 4 - "str_contains"
Cohesion: 0.13
Nodes (6): str_contains(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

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

### Community 9 - "setting"
Cohesion: 0.26
Nodes (12): save_setting(), setting(), settings(), auto_migrate(), migration_names(), migrations_pending(), run_migrations(), security_secret() (+4 more)

### Community 10 - "At"
Cohesion: 0.07
Nodes (4): Ct, Gt, st, U

### Community 11 - "schedule.php"
Cohesion: 0.20
Nodes (19): field_default(), render_schedule(), fa_digits(), gregorian_to_jalali(), jalali_date(), jalali_month_names(), schedule_check_allowed(), schedule_date_text() (+11 more)

### Community 12 - "core.php"
Cohesion: 0.10
Nodes (17): {closure#1}(), {closure#1}(), csrf_field(), csrf_token(), current_admin(), login_failed(), login_locked(), login_succeeded() (+9 more)

### Community 13 - "app/theme.php"
Cohesion: 0.14
Nodes (28): {closure#3}(), theme_build_css(), theme_clear_favicon_files(), theme_color(), theme_color_label(), theme_declarations(), theme_defaults(), theme_effective() (+20 more)

### Community 14 - "helpers.php"
Cohesion: 0.10
Nodes (11): {closure#2}(), {closure#3}(), latest_posts(), project_category_names(), related_projects(), rows(), services_enabled(), services_with_items() (+3 more)

### Community 15 - "app/tools.php"
Cohesion: 0.12
Nodes (20): captcha_challenge(), captcha_scope(), captcha_sign(), captcha_solve(), captcha_token_expiry(), captcha_token_spend(), captcha_token_valid(), faq_parse() (+12 more)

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
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 22 - "security.php"
Cohesion: 0.16
Nodes (16): client_ip(), db(), db_connect(), rate_limit_cleanup(), rate_limit_consume(), security_abort(), security_attack_patterns(), security_guard() (+8 more)

### Community 24 - "enhance.js"
Cohesion: 0.57
Nodes (6): finish(), frame(), playBar(), render(), show(), startReveal()

### Community 25 - "Ue"
Cohesion: 0.29
Nodes (4): Fe(), Oe(), pe(), Ue()

### Community 27 - "str_ends_with"
Cohesion: 0.15
Nodes (5): str_ends_with(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 30 - "e"
Cohesion: 0.19
Nodes (11): theme_field_html(), theme_font_info(), store_upload(), {closure#1}(), field_options(), read_field(), render_field(), asset() (+3 more)

### Community 34 - "admin.js"
Cohesion: 0.42
Nodes (6): changed(), counts(), globalValue(), normalize(), paint(), refresh()

### Community 51 - "tools.js"
Cohesion: 0.12
Nodes (21): getJson(), sha256Hex(), sha256Sync(), sleep(), solve(), step(), solver(), tokenPromise() (+13 more)

### Community 55 - "str_starts_with"
Cohesion: 0.15
Nodes (5): str_starts_with(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 59 - "CLAUDE.md"
Cohesion: 0.50
Nodes (3): Article code blocks, Article images, graphify

### Community 61 - "app/contact.php"
Cohesion: 0.29
Nodes (6): contact_message_error(), contact_name_error(), contact_subject_error(), contact_text_gibberish(), latin_digits(), mobile_normalize()

### Community 83 - "me"
Cohesion: 0.16
Nodes (18): be(), cr(), d(), De(), Dt(), fr(), g(), ge() (+10 more)

### Community 93 - "track_visit"
Cohesion: 0.27
Nodes (11): analytics_browser(), analytics_device(), analytics_is_bot(), analytics_os(), analytics_referrer(), analytics_timer_token(), analytics_timer_token_for_page(), analytics_timer_visit() (+3 more)

### Community 106 - "setting"
Cohesion: 0.16
Nodes (13): absolute_url(), phone_international(), xml_text(), meta_text(), redirect_to_canonical_host(), schema_breadcrumb(), schema_page(), schema_site_nodes() (+5 more)

### Community 108 - "t"
Cohesion: 0.18
Nodes (11): As(), b(), Jt(), k(), ko(), ks(), _o(), _s() (+3 more)

### Community 145 - "Xt"
Cohesion: 0.31
Nodes (8): Gt(), Nt(), Qe(), qt(), se(), Vt(), Xt(), Zt()

### Community 146 - "ne"
Cohesion: 0.33
Nodes (6): Di(), Ji(), ne(), Qi(), _t(), Yi()

## Knowledge Gaps
- **111 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `E()` connect `plugins.min.js` to `At`, `i`?**
  _High betweenness centrality (0.077) - this node is a cross-community bridge._
- **Are the 35 inferred relationships involving `str_contains()` (e.g. with `{closure#1}()` and `{closure#1}()`) actually correct?**
  _`str_contains()` has 35 INFERRED edges - model-reasoned connections that need verification._
- **Should `plugins.min.js` be split into smaller, more focused modules?**
  _Cohesion score 0.053411194986469165 - nodes in this community are weakly interconnected._
- **Why does `i()` connect `i` to `plugins.min.js`, `mapbox-gl.js`, `jquery-3.4.1.min.js`, `r`, `J`, `t`, `Ae`, `ne`, `me`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Are the 19 inferred relationships involving `i()` (e.g. with `A()` and `M()`) actually correct?**
  _`i()` has 19 INFERRED edges - model-reasoned connections that need verification._
- **Should `mapbox-gl.js` be split into smaller, more focused modules?**
  _Cohesion score 0.026466916354556804 - nodes in this community are weakly interconnected._
- **Why does `Z()` connect `plugins.min.js` to `jquery-3.4.1.min.js`, `i`, `J`?**
  _High betweenness centrality (0.031) - this node is a cross-community bridge._