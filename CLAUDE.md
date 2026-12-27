## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

Rules:
- When graphify-out/graph.json exists, run `graphify query "<question>"` before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.

## Article images

Every image in `assets/images/news/` must follow one style: the site theme and the images that already belong to the articles. Before you make or replace an article image, look at the existing ones (for example `claude-api-vs-subscription-*.jpg`, `wordpress-website-design-*.jpg`, `wordpress-vs-laravel-*.jpg`) and copy their look.

- Colours: the site theme (`app/theme.php`). Background `#0a0a0a` with a warm centre glow around `#443221`; dark cards `#1e1d22`; gold accent `#ffdb6e` to `#ffbc5e`; coral `#ff8064` for a second path or a warning; greys `#56565d` and `#a7a7ad` for placeholder bars.
- Elements: dark rounded cards with a glowing outline, line icons with round caps, glowing paths, four-point sparkles in gold or coral, a faint grid (about 3.5% white), dashed orbit rings, and a dark vignette at the edges.
- Sizes: cover 900x600, header 1600x1067, inline figures 1200x700. Save as progressive JPEG, quality 92.
- Spacing: keep about 5% of the width free at the edges, and use the same gaps between cards as the existing images.
- No text, letters or digits in any image. The one exception is the WordPress mark, which is a logo and not typed text. The caption and the alt text carry the explanation.
- Logos keep their shape. The WordPress mark is a gold disc with the W cut out.
- When an image is replaced, keep its file name so the article references still work.

## Article code blocks

- Code in article bodies must be readable on the dark article background. Use light text (`#f5f5f5`) and a dark box (`#1e1d22`) on every `<pre><code>` block, for example `<pre style="color:#f5f5f5;background:#1e1d22;direction:ltr;text-align:left;"><code style="color:#f5f5f5;background:none;">`.
- Never leave a code block with the default dark text colour. Check the rendered page, not only the HTML.
- Changing an article already in the database needs a new dated migration (the article migration runs only once per slug).
- Colour code like VS Code, not in one colour: keywords and functions in gold `#ffdb6e`, constants and booleans (`true`, `false`) in coral `#ff8064`, strings in cream `#f2e3c6`, punctuation and comments in grey `#a7a7ad`. Wrap each token in `<span style="color:...;">`, and keep the light base colour on the `<code>` element.
- When an article already stored in the database needs a changed code block, add a new dated migration that replaces the exact old block (see `2026_11_29_003_wordpress_security_code_colours.php`).

## Git: commit and push yourself

After every change in this repo, commit and push without asking Mahan. He has given full permission for this; the site's cron `deploy/autopull.sh` pulls from GitHub, so a pushed commit is what goes live.

- Stage and commit only the paths changed for the task (`bash deploy/git-commit.sh -m "..." -- <paths>`, which runs `git commit --only`), so unrelated local edits and manual uploads (images Mahan uploads through the admin panel) never get swept in.
- Author as `mahan rezaei` (the script passes `-c user.name=... -c user.email=...`; add the same if you ever call `git commit` directly).
- Commit on top of other people's commits (e.g. GitHub web edits): pull/rebase first, never force-push.
- Push to `origin main` (`git push origin main`). Never paste a GitHub token or the remote URL with credentials into a command; use the credentials already stored on the machine (helper/credential store, SSH key).
- Sandbox push over SSH. Mahan created a sandbox-only deploy key `claude-sandbox-mahan` on GitHub (Settings → SSH and GPG keys, account `RmahanDev`). Its public part is:
  `ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIKLZiMht24YyUbZ5Xdd2xX3SGGMnqQCDV36sQSUk+tal claude-sandbox-mahan`
  - The private key lives only in the sandbox (`~/.ssh/id_ed25519`). Never write it, a token or a passphrase into the repo, a commit, a migration, a memory file or the chat.
  - Use it by setting the remote to SSH for the push only: `git push git@github.com:RmahanDev/mahan-Portofilo-resume.git main` (the remote in `.git/config` stays HTTPS, so no credentials are stored). Check first with `ssh -T git@github.com`, which should answer "successfully authenticated".
  - The sandbox home can be reset between sessions, so the key may be missing. If `ssh -T` says `Permission denied (publickey)`, say so plainly, leave the commit ready and ask Mahan to push from his Mac. Do not look for keys in other sessions' folders.
  - Mahan wants Claude to push after every change with this key. If a safety check blocks the push, report it and leave the commit ready; do not work around the check.
- Mac auto-push (works when the sandbox push is blocked or has no key): a LaunchAgent on Mahan's Mac (`com.mahan.autopush`) runs `deploy/autopush.sh` whenever `.git/refs/heads/main` changes and every 5 minutes, and pushes `main` with the Mac's stored GitHub credentials. So a commit made from the sandbox or a scheduled task reaches origin/main within ~5 minutes even if the sandbox push fails. Log: `/tmp/mahan-autopush.log`. Install once: `cp ~/Documents/GitHub/mahan-Portofilo-resume/deploy/com.mahan.autopush.plist ~/Library/LaunchAgents/ && launchctl load ~/Library/LaunchAgents/com.mahan.autopush.plist`.
- If push fails from the sandbox (no credentials or blocked), say so plainly, leave the commit on local `main` — the Mac auto-push sends it — and do not force-push or rewrite history.
- Mahan has allowed deleting the stale `.git/HEAD.lock` (and `index.lock` / `next-index-*.lock`) left after a commit from the sandbox without asking. Use `bash deploy/git-commit.sh` instead of plain `git commit`: it clears stale locks first with `rm -f`, and if the sandbox refuses the delete it renames them into `.git/stale-locks/` instead. Never stop to ask for delete permission for these lock files.
- Do not commit scratch files (`.write-test` and the like) or the `فایل تقویم سی روزه` folder.

## Blog categories

Every blog article belongs to exactly one category from the `post_categories` table (8 rows today: `seo`, `wordpress`, `laravel`, `web-development`, `career`, `ai`, `hosting-security`, `comparison`). Categories exist for SEO: each has `name`, `slug`, `description`, `meta_title`, `meta_desc` (all 110–160 char meta descriptions) and lives at `/Blogs/category/<slug>` with its own CollectionPage + BreadcrumbList JSON-LD, is listed in the sitemap, and is linked from the article card and the post page breadcrumb.

- Source of truth: `app/blog.php`. `blog_category_catalog()` holds the categories, `blog_post_categories()` maps article slug → category slug (all published and calendar articles), `blog_legacy_categories()` maps old free-text `posts.category` values. `blog_ensure_categories()` upserts the catalog; `blog_sync_post_categories()` fills `posts.category_id` from `posts.category` (name), then the slug map, then legacy names, then `BLOG_DEFAULT_CATEGORY`.
- `posts.category_id` is authoritative once set; `posts.category` still holds the category name (kept in sync on save). Migration `2026_12_26_002_blog_categories.php` created the table and backfilled; `run_migrations()` calls `blog_sync_post_categories()` after every run, so an article written by a migration is linked automatically.
- New article migrations (including the 30-day calendar ones): in the INSERT set `category` to the exact Persian category name from the `دسته` column of the calendar workbook (`content-calendar-dey-bahman-1405.xlsx`, «تقویم ۳۰ روزه» sheet; the prompts carry `دسته: <name> (slug: <slug>)`). Optionally also add the slug to `blog_post_categories()`.
- New category: add it to `blog_category_catalog()` (name, slug, description, meta_title, meta_desc, sort) and the next migration run upserts it. Renaming a category means removing the old slug from `posts.category` sync only if `category_id` still points at the same row (it does).
- Admin: «مدیریت دستهبندیها» (`admin/list.php?r=post_categories`) creates/edits categories; the article editor's «دستهبندی» select (`category_id`) is mandatory, and a category that still has articles cannot be deleted.
- Blog list: `/blog` shows 10 articles per page (`BLOG_PER_PAGE`), pages at `/blog/page/<n>`; live search filters the cached `blog-search` JSON index in `assets/js/blog.js` as the user types, with a server-rendered `?q=` fallback (`noindex, follow`).
