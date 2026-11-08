# CLAUDE.md — Specs (Laravel Project)

## Version Control — IMPORTANT
- **NEVER commit or push.** Claude Code must never run `git commit`, `git push`, or any command that creates commits or writes to a remote. The user is the ONLY one who commits and pushes — ever.
- After making changes, leave them in the working tree (unstaged/staged is fine) for the user to review, commit, and push themselves.
- Branching, staging for inspection, reading git state (`git status`, `git diff`, `git log`) are all fine — just never commit or push.

## Project Overview
**Specs** is a Laravel 12 cocktail-recipe app with a public community feed. Users create "specs"
(cocktail recipes), save others' specs to their shelf, follow people, send specs, and share invite
links. The home feed is the public landing page (guests browse read-only). Deployed on Laravel Cloud
(PostgreSQL prod, SQLite local). Active work is on the `specs` branch.

This codebase pivoted from **Voyage**, a games platform. The games (This or That, Brackets) are
**preserved unchanged** as a demoted "Bar Games" nav item — do NOT modify the game
models/controllers/routes/views or their styling. Some legacy Voyage files remain (e.g.
`welcome.blade.php`, `ship.blade.php`, the `<x-text-input>`/`<x-primary-button>` Breeze components,
`DashboardController`).

**Locked product decisions:** home feed is the public landing page (welcome gate retired); no ABV
field; no "made" counter (trending = `saves_count`); custom ingredient/bottle entry is allowed and
remembered (see Vocabulary).

## Tech Stack
- **Backend:** Laravel 12, PHP 8.4
- **Frontend:** Blade, Alpine.js v3, Tailwind, **Hotwire Turbo** (SPA-style nav) + alpine-turbo-drive-adapter
- **Database:** PostgreSQL (Laravel Cloud), SQLite (local)
- **Auth:** Laravel Breeze + Laravel Socialite (Google; Facebook scaffolded but off)
- **Deployment:** Laravel Cloud (auto-deploy on push; migrations auto-run, seeders/commands run manually)
- **Assets:** Vite (`npm run build`)

## Specs Architecture

### Models & tables
- `Spec` — a cocktail recipe (title, slug, drink_id, category, glass, base_spirit, method, garnish,
  notes, tags JSON, is_public, saves_count). `user_id` is `cascadeOnDelete`.
- `SpecIngredient` — a row on a spec: `amount`, `unit`, `spirit_type` (generic), `bottle` (specific
  brand), `ingredient_id`/`bottle_id` (vocab FKs, nullable), `is_custom`, `position`. `display_name`
  accessor = `bottle ?: spirit_type`. Cascades from spec.
- `Ingredient` / `Bottle` — the canonical **vocabulary** (see below).
- `Drink` — canonical grouping; many specs → one drink. `DrinkMatcher` links on save.
- Pivots: `spec_saves` (shelf), `spec_sends` (inbox — "sent to you"), `follows`
  (`follower_id`/`following_id`; **mutual follow = "Friends"**).
- `User` adds: `username` (public @handle), `bio`, `avatar`, `provider_*`, `is_guest`.

### Ingredient/Bottle Vocabulary (the data-quality system)
Ingredients and bottles are canonicalized through DB vocabulary tables so names don't fragment
("aperol" / "Aperol " / "APEROL" all collapse to one record) and custom entries are remembered.
- **Tables:** `ingredients` (name, `key`, `kind`, `is_proprietary`, `verified`, `created_by_user_id`)
  and `bottles` (name, `key`, `ingredient_id`, `verified`, `created_by_user_id`). `key` =
  `Ingredient::keyFor()` / `Bottle::keyFor()` = trimmed + whitespace-collapsed + lowercased.
- **Save path** (`SpecController`): `cleanIngredients()` (trim/collapse) → `resolveVocabulary()`
  (`firstOrCreate` by key; snaps to canonical casing; **title-cases new customs**; sets FKs; creates
  unknowns as `verified=false`, attributed to the user) → `syncIngredients()`.
- **Form** (`resources/views/specs/create.blade.php`): `SpecController@create`/`@edit` pass
  `vocabularyPayload()` — **verified names only**, grouped by `kind` + `bottlesByIngredient` — as
  `$vocab`; the JS reads `VOCAB` (no hardcoded lists). `PROPRIETARY` comes from
  `config('specs.proprietary_ingredients')`. Client `canon()`/`titleCase()` mirror the server. A
  `UNIT_KINDS` map drives unit-aware suggestions (dash→bitters, bsp→syrups, top→sodas, whole→counts).
- **Proprietary products** (Campari, Cynar, Bénédictine…): the Bottle field is disabled when one is
  the ingredient, and a proprietary typed into Bottle is promoted to Ingredient.
- **Gating:** unverified customs are saved + remembered but **never suggested** until verified.
- **Moderation:** CLI — `vocab:pending` (review queue by usage), `vocab:verify "Name"`
  (`--bottle`), `vocab:merge "Typo" "Canonical"` (`--bottle`, `--dry-run` — repoints specs, rewrites
  strings, deletes variant). No blind auto-verify (it would enshrine popular typos). There's also an
  **admin web UI** (see Admin tools) for the same actions. All three operations (verify/merge/reject)
  live in **`app/Services/VocabularyModerator.php`** — the single source of truth the CLI and the web
  UI both delegate to. **Reject** deletes the vocab row: the spec_ingredients FK is nullOnDelete and
  the stored string stays, so a recipe keeps its typed text (now unlinked) — nothing is removed.
- Tests: `tests/Feature/VocabularyTest.php`, `VocabModerationTest.php`.

### Social layer (gated by `config('specs.social')`)
- Public profiles at `/@handle` (`UserController`), clickable `<x-user-link>`, follow/unfollow,
  followers/following lists, Discover (`DiscoverController`, find people + invite card).
- Send-a-spec modal (`partials/_send-modal.blade.php`) + recipient picker; inbox via `spec_sends`. The
  picker is **bounded, never the whole follow graph** (`UserController@recipients`): no `q` → a ranked
  "Suggested" bootstrap (recent send-recipients, then recent follows, capped at 3); `?q=` → server-side
  `lower(...) like` search across your follows (capped 20). Selected people pin to the top of Suggested
  and search opens in a floating dropdown so the modal never resizes. `SpecController@send` re-validates
  recipients against the follow list. Tests: `SendRecipientsTest.php`.
- **Notifications** (Laravel database notifications, store IDs only, resolved fresh in
  `NotificationController`): `NewFollower`, `SpecSent`, `InviteJoined`, `SpecSaved`, `SpecPosted`.
  Rendered in the bell dropdown + `notifications/_list.blade.php`.
- **Post-auth hook — `app/Http/Controllers/Concerns/CompletesAuthFlow.php`** (trait): called from
  **all four** auth-completion points (login, register, OAuth, **guest**) because guest-conversion
  branches don't fire the `Login` event. Consumes `session('invited_by')` (→ mutual follow + notify
  inviter) and `session('auth_intent')` (gated follow/save performed, then return).
- **Intent flow:** `IntentController` + `GET /continue` — a logged-out visitor who taps Follow/Save
  is sent to login with the action stashed; completed after auth. Contextual banner on the auth pages
  (`partials/_auth-context.blade.php`).
- **Invite flow:** `InviteController` + `GET /join/{username}` — branded landing for logged-out
  visitors (guest layout has OG tags); on signup you become mutual Friends. Logged-in visitors: home
  if already connected, else the inviter's profile.
- **`ForgetStaleAuthContext` middleware** (web group, `bootstrap/app.php`): clears a stale
  `auth_intent` once a guest leaves the auth funnel; `invited_by` stays **sticky until signup**.

### Admin tools
- **`is_admin` flag** on users (migration adds the column; **not fillable** — never settable by user
  input). Granted only by **`AdminSeeder`**, which flips the flag for the emails in
  `config('specs.admin_emails')` (env `SPECS_ADMIN_EMAILS`, defaults to the owner). Run once per env:
  `php artisan db:seed --class=AdminSeeder --force`.
- **`admin` middleware** (`EnsureUserIsAdmin`, aliased in `bootstrap/app.php`) returns **404** (not 403)
  so the admin area isn't advertised. Routes: `admin/*` group (`auth`,`verified`,`admin`).
- **Ingredient review** — `/admin/ingredients` (`Admin\IngredientReviewController`): the web version of
  the vocab moderation queue (pending customs with usage stats + a typo-match hint), with Verify / Merge
  into… / Reject, each behind a confirm modal. "Merge into…" autocompletes verified names and can
  **create a new verified name** on the fly. Delegates to `VocabularyModerator`. Nav link ("Admin") shows
  in the account dropdown only when `is_admin`. Tests: `AdminIngredientReviewTest.php`.

### Spec sharing (public link + generated card image)
Login-free sharing of a spec outside the app, with a rich link-preview card that unfurls in Messages etc.
- **`share_token`** (24-char, unique, on `specs`): new specs get one on `creating`; older specs get one
  lazily via `Spec::ensureShareToken()`. **Not fillable.** It's the authorization — holding it lets anyone
  view, so share links work for **private specs too**.
- **Public routes (no auth):** `GET /s/{token}` (`share.show`) renders the normal `specs.show` view by
  token; `GET /s/{token}/card.png` (`share.card`) serves the card. Both in `SpecShareController`.
- **The card = the `og:image`.** `app/Services/SpecShareImage` renders a 1200×630 PNG with **GD + the
  bundled `resources/fonts/EBGaramond-*.ttf`** (no Chrome/SVG delegate → works on any host). Drawn at 2×
  then downsampled (crisp text). Shows title (size steps down when it wraps), full pour **with amounts**
  (shrinks font / up to 3 lines before ever using "…"), the author's avatar (read from the disk for
  uploads, fetched by URL for OAuth) clipped to a circle, a method tag, and a velvet glow **varied
  deterministically per spec** (seeded by token). **Bump `SpecShareImage::VERSION` whenever the design
  changes** — it's in the cache-key so all cards regenerate.
- **Caching:** generated once to `config('specs.avatar_disk')` (R2 in prod) at
  `share-cards/{id}-{updated_at}-v{VERSION}.png`; re-cut automatically on spec edit. Served by streaming
  through the controller (so disk visibility doesn't matter). Cost is negligible (one ~150KB PNG/spec).
  **Pre-warmed** via `SpecShareImage::cache($spec)` so link scrapers never hit a cold generation (a cold
  render can time out → iMessage drops the preview to a plain link needing a tap): warmed (1) on spec
  create/update (`SpecController::warmShareCard`, synchronous, skipped under tests), and (2) when the share
  page renders (`SpecShareController@show`, before returning HTML, so the follow-up `card.png` fetch is a
  cache hit). Both are try/caught so a card failure never breaks a save or the page. The Share **sheet**
  also shows a shimmer skeleton (`.sp-sharecard`) until its preview `<img>` loads (no `loading="lazy"`);
  Copy/Share never block on it.
- **OG meta:** both `SpecController@show` and `SpecShareController@show` pass `$ogImageUrl`; the app layout
  takes a per-page `og-image-url` override (else falls back to `public/images/og.png`). So canonical spec
  pages unfurl richly too, not just share links.
- **Entry point:** the spec page's **Share** button (consolidated row = **Save · Share · ⋯**). The ⋯ shows
  only for the **owner** (Start from this / Edit / Delete); a non-owner's single "Start from this" is its own
  button. The ⋯ menu (`.sp-amenu`) is **teleported to `<body>`** (so it's never clipped) — a popover that
  flips up near the viewport bottom on desktop, a **bottom sheet on phones** (slide-up like the scrubber).
  The Share sheet offers *Send in Specs* (fires the existing `send-spec` event) then *Share link* (card
  thumbnail + copy + `navigator.share`). Guests skip straight to the link. Tests: `SpecShareTest.php`.
- **Local testing caveat:** link scrapers can't reach `127.0.0.1`, so unfurls only work on a public host —
  tunnel (cloudflared/ngrok) + set `APP_URL` to the tunnel so og URLs are absolute; iMessage caches hard
  per-URL (test with a fresh token).

### Spec & drink images
Low-friction photos with a graceful fallback so the UI never looks empty, built to **scale via user
uploads** (not admin curation — a community catalog can't be hand-photographed).
- **Columns:** `specs.image_path` + `drinks.image_path` (both nullable). A value may be a **disk path**
  (hosted on `config('specs.avatar_disk')` — R2 in prod) **or an absolute URL** (e.g. a hot-linked drink
  image). The **`app/Models/Concerns/HasStoredImage`** trait resolves either to a URL via `imageUrl()`.
- **Fallback chain:** `Spec::displayImageUrl()` = own photo → canonical **drink** image → `null`
  (callers then show a branded placeholder, or on the spec page, nothing). Eager-load `drink` in lists
  (home/profile/library queries already do) to avoid N+1.
- **Uploads** (`SpecController::syncSpecImage`, called from `store`/`update`): optional `image` field on
  the create/edit form (after Notes), validated `jpeg,png,webp ≤4MB`, stored to `spec-images/{id}`;
  `remove_image=1` clears it. Mirrors the avatar pipeline.
- **Per-surface treatment (deliberate):** **individual spec cards** (home feed, profile `_spec-card`)
  use a **small 56px thumbnail** left of the title — photo or a glass-icon placeholder (`.sp-thumb` /
  `.sp-thumb-ph`, tinted by `--sp-img-accent`); card size is unchanged. **The Library** (drink grid)
  uses the **big 3:2 image** on top with a **big branded placeholder** when no image (`.sp-card-img` /
  `.sp-card-ph`). **The spec page** shows a 3:2 hero **only if** an image exists (no placeholder) — and
  for the **owner** of a photo-less spec, an **"Add a photo" nudge** (`.sp-addphoto`, taps to edit;
  hidden from guests/other users). Don't put the big band in mixed feed grids — it reads as empty.
- **Loading:** shimmer skeleton behind a photo until it loads, then fade in (`:has(img:not(.is-loaded))`
  in CSS + a Turbo-safe `markImages()` in `app.js`); placeholders never shimmer; respects reduced-motion.
- **Harmonize, don't enforce:** a gentle `saturate(.97)` on all photos + a light-mode lift (brightness/
  contrast + faint inset border) so dark shots sit on the light theme. **No** theme-forcing filter or
  moderation — like Pinterest/IG, consistency comes from the frame (fixed crops + card chrome), not
  recoloring user photos.
- **Share card:** `SpecShareImage` renders the **split photo+text** layout **only when the spec/drink has
  an image** (photo right, recipe left, feathered seam); no image → the original velvet card, unchanged.
  Bump `VERSION` on design change (currently 7).
- **Curating drink images (admin):** `php artisan drinks:image "<slug>" <file|url> [--hotlink] [--clear]`
  (downloads+hosts, or stores a URL), and **`DrinkImageSeeder`** (a `slug => url` map, run per env). CC0
  stock only realistically covers famous classics; originals rely on uploads + the placeholder.

### Dev: local data & Postgres parity
- Local can run **Postgres** (Postgres.app) instead of SQLite for engine parity with prod (catches
  PG-only bugs like the JSON-cast gotcha). Flip `.env` `DB_CONNECTION=pgsql` → a local `specs_local` db.
- **`data:export`** (read-only; run on prod Commands tab) dumps all tables to a JSON file on the storage
  disk with **PII anonymized** (emails → `user{id}@local.test`, passwords → shared hash for "password").
  **`data:import <url|file>`** (local only, refuses prod) wipes + reloads + fixes sequences. Delete the
  export file after (the command prints the one-liner). Re-importing re-anonymizes, so re-apply any local
  email remap afterward.

### Config flags — `config/specs.php`
`grouped_library`, `suggest_drink_link`, `auto_tags`, `show_category` (default off), `beta`,
`social` (kill-switch for the whole social UI), `proprietary_ingredients` (single source of truth for
the form, the promote logic, and `specs:normalize-bottles`), `avatar_disk` (upload disk; `r2` in prod —
also stores generated share cards), `admin_emails` (who `AdminSeeder` grants `is_admin`).

## Design System (Specs)
- **Tokens:** `--sp-*` custom properties in `resources/css/app.css`. Light is the base; dark via
  `@media (prefers-color-scheme: dark)` on `:root:not([data-theme])` **and** explicit
  `:root[data-theme="dark"|"light"]` (the viewer's toggle stamps `data-theme`, which must win).
- **Palette:** deep crimson = **velvet** (`--sp-velvet`), botanical **green**, **brass**, on a
  warm-cool dark or paper ground. `<x-fireplace>` ambient accent.
- **Type:** serif display stack (`--sp-font-display`: Hoefler Text/Baskerville/Georgia), system body.
- **Components:** `.sp-*` classes (`.sp-card`, `.sp-panelbox`, `.sp-btn`, `.sp-input`, `.velvet` …),
  `rounded` via `--sp-radius`/`--sp-radius-sm`. `<x-avatar>` (image or initial), `<x-glass-icon>`,
  `<x-loader-martini>`, `<x-toast>`. My Shelf rows use `.sp-shelf-*` (serif title + `<x-glass-icon>` +
  Public chip + fill-on-saves heart; whole row clickable via a `.sp-shelf-stretch` overlay).
- **Focus / no blue:** focus styling is **global** (not scoped to `.sp-body`) so modal/overlay fields are
  covered too — links/buttons/selects get a velvet `outline` on `:focus-visible`; text inputs/textareas
  get a velvet border + glow (no ring). The browser's default blue ring must never appear. Tap-highlight
  is transparent on all controls. Autofill is re-themed globally. When adding a new field, don't set your
  own blue/default outline — the global rule handles it (borderless wrapper inputs opt out of the glow).
- The **Bar Games keep their own legacy Voyage theme** — don't restyle them.

## Auth & Users
- **Password policy:** `Password::defaults()` in `AppServiceProvider` = min 8 + a letter + a number.
  Applies only when a password is set/changed; existing accounts are unaffected.
- **Register throttle:** `throttle:10,1` on the register POST.
- Redirects after auth go to `route('home')` (not a dashboard). Login/register routes sit OUTSIDE the
  `guest` middleware so guest users can reach them.
- **Email verification is OFF** (`MustVerifyEmail` not implemented → `verified` middleware passes).
  Mail is `MAIL_MAILER=log` — **password reset won't send on prod until a mailer is configured**.
- **Guests:** `GuestController@store` creates `is_guest=true` users (`guest_*@guest.local`). Deleted
  after 24h by `guests:cleanup` (scheduled daily); their specs cascade away. Can convert to real
  accounts. Tell new real users to **create an account, not "Continue as Guest"**, to keep data.
- **AdSense** is wired but inert until `ADSENSE_CLIENT` + `ADSENSE_SLOT` env vars are set
  (`config/services.php`, `components/ad-slot.blade.php`).

## Database, Seeders & Commands
- Migrations in `database/migrations/` — structural changes only; never data (use seeders).
- Seeders: `GameSeeder` (game types), `VocabularySeeder` (canonical ingredients/bottles, all
  verified), `AdminSeeder` (grants `is_admin` to `config('specs.admin_emails')`), `DrinkImageSeeder`
  (canonical drink images: `slug => url` map), plus demo seeders.
- **Custom artisan commands:** `guests:cleanup`, `specs:normalize-bottles` (move proprietary products
  out of the bottle field), `specs:backfill-vocabulary` (link existing specs to vocab; `--dry-run`),
  `vocab:pending` / `vocab:verify` / `vocab:merge`, `drinks:image` (set a drink's canonical image),
  `data:export` / `data:import` (prod→local data copy for dev; see Dev section).

## Deployment (Laravel Cloud)
- Run artisan via dashboard → **Commands tab**, **one command per run** (chaining two `php artisan …`
  on one line fails). Migrations auto-run on deploy; seeders/data commands are manual.
- **Vocabulary rollout order** (one at a time): `php artisan db:seed --class=VocabularySeeder --force`
  → `php artisan specs:normalize-bottles` → `php artisan specs:backfill-vocabulary`. (`--force` is
  needed for `db:seed` in production.)
- **Admin grant** (once, after the owner account exists on the env): `php artisan db:seed
  --class=AdminSeeder --force`. Re-runnable; no-ops for emails without an account yet.
- **Images rollout** (one at a time): `php artisan db:seed --class=ClassicsSeeder --force` (house
  `@specs` account + 12 classic specs, idempotent) → `php artisan db:seed --class=DrinkImageSeeder
  --force` (attach curated images to drinks; fill its `slug => url` map first) → `php artisan
  specs:resize-images` (backfill: downscale photos uploaded before resize-on-upload existed).
- **Scheduler:** enable the Scheduler toggle for the environment so `guests:cleanup`
  (`Schedule::command('guests:cleanup')->daily()` in `routes/console.php`) runs.

## Common Gotchas
- **Hotwire Turbo:** nav is SPA-style — init JS on `turbo:load`, tear down on `turbo:before-cache`;
  use `data-turbo="false"` to opt a link/form out; redirects use 303.
- **iOS input zoom:** `@media (pointer:coarse){ input,textarea,select{ font-size:16px !important } }`
  (the `!important` beats class-scoped sizes).
- **CSS cascade:** a same-specificity hide rule must come AFTER the default to win (bit us on
  `.sp-bell` mobile-hide).
- `@json` is fine inside a `<script>` block; it breaks only inside `x-data`/HTML attributes with
  quotes.
- **Alpine `@error`/`@` shorthand vs Blade:** `@error="…"` on an element collides with Blade's `@error`
  validation directive (compiles to an unclosed `if` → ParseError). Use the `x-on:error` long form. (Other
  `@click`/`@load` shorthands are safe — only names that are also Blade directives clash.) `view:cache`
  won't catch it (it writes the compiled PHP without linting it); the error only surfaces on render.
- Cross-DB (SQLite/PG): filter JSON columns via `lower(cast(tags as text))`, not `lower(tags)`.
- `fixed` positioning breaks inside flex — `<x-toast>`/loader go as direct children of `<body>`.
- `x-cloak` needs `[x-cloak]{display:none!important}` BEFORE `@tailwind` in `app.css`.
- Run `php artisan view:clear` after Blade changes if behavior seems stale.
- **Known test baseline:** `php artisan test` has **3 pre-existing failures** unrelated to current
  work (ExampleTest's `specs` smoke test + 2 ProfileTest username cases). Everything else should pass.
