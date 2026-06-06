# WP Smart Workspace — Deep Study Guide (Interview Prep)

This document explains **what the plugin does**, **how it is constructed**, **why key decisions were made**, and **how to talk about it in interviews**. Read it top‑to‑bottom once, then use **§19 File Reading Order** before deep dives.

---

## 1. One‑sentence product summary

**WP Smart Workspace** turns WordPress into a lightweight **workspace layer**: structured content types for **projects**, **tasks**, **documents**, and **teams**, plus **REST endpoints**, an **admin dashboard shell**, **audit‑style activity logging** in a **custom table**, **notifications/cron hooks**, **dynamic blocks**, and **multisite‑aware activation**.

---

## 2. Elevator pitch (30 seconds)

> “I built a modular WordPress plugin that registers four custom post types with REST‑visible task metadata, exposes a versioned REST namespace for CRUD and analytics, persists workflow events to a custom `$wpdb` table with prepared statements, and ships an admin experience that loads assets only on plugin screens. Activation provisions schema per site (including multisite loops), deactivation clears cron safely, and uninstall tears down options/tables. The codebase uses PHP 8 namespaces, PSR‑4 layout, and a central bootstrap class so each concern stays testable.”

---

## 3. What runs first (boot sequence)

Understanding **load order** answers many “how does WordPress find your code?” questions.

### 3.1 Entry file: `wp-smart-workspace.php`

1. **Defines constants** (`WPSMART_WORKSPACE_VERSION`, paths, basename).
2. **Loads autoloading**:
  - If `vendor/autoload.php` exists → **Composer** (preferred for PHPUnit & tooling).
  - Else → `includes/psr4-autoload.php` maps `WPSmartWorkspace\`* → `src/` (mirrors PSR‑4).
3. **Loads** `includes/helpers.php` (global helper `wpsmart_workspace_get_settings()`).
4. **Registers activation/deactivation hooks**:
  - `Activator::activate` creates DB table, seeds options if missing, schedules cron, flushes rewrite rules.
  - `Deactivator::deactivate` unschedules cron, flushes rewrite rules (does **not** drop user data).
5. Hooks `**plugins_loaded` priority 5** → instantiates `Core\Bootstrap` and calls `run()`.

```mermaid
flowchart TD
  A[wp-smart-workspace.php] --> B{vendor/autoload.php exists?}
  B -- yes --> C[Composer autoload]
  B -- no --> D[includes/psr4-autoload.php]
  C --> E[includes/helpers.php]
  D --> E
  E --> F[register_activation_hook -> Activator]
  E --> G[register_deactivation_hook -> Deactivator]
  E --> H[plugins_loaded -> Bootstrap::run]
```



### 3.2 Orchestrator: `src/Core/Bootstrap.php`

`Bootstrap::run()` is intentionally boring: **compose objects, call `register()`**. That pattern mimics a **service provider** without pulling in a DI container yet.

**Registration order (conceptual dependencies):**


| Step        | Class                                              | Responsibility                                                    |
| ----------- | -------------------------------------------------- | ----------------------------------------------------------------- |
| —           | `ActivityLogRepository` + `ActivityLogger`         | Built early; logger `register()` runs after CPT/meta              |
| 1           | `MultisiteService`                                 | Hooks multisite lifecycle helpers                                 |
| 2           | `PostTypeRegistrar`                                | Registers four CPTs on `init`                                     |
| 3           | `ProjectMeta`, `DocumentMeta`, `TaskMeta`          | Registers structured post meta (`show_in_rest` where set)         |
| 4           | `ProjectMetaBox`, `DocumentMetaBox`, `TaskMetaBox` | Classic editor metaboxes for team/project/documents/task workflow |
| 5           | `ActivityLogger`                                   | Hooks writes into activity DB                                     |
| 6           | `RestRegistrar`                                    | Hooks `rest_api_init` → controllers                               |
| 7           | `AdminMenu`                                        | Adds Smart Workspace menu                                         |
| 8           | `SettingsPage`                                     | Tabbed settings UI                                                |
| 9           | `ScriptRegistrar`                                  | Enqueues admin JS/CSS only on plugin pages                        |
| 10          | `BlocksRegistrar`                                  | Registers dynamic blocks                                          |
| 11          | `CronRegistrar`                                    | Maps cron hook names → handlers                                   |
| 12          | `NotificationService`                              | Email/admin notice hooks                                          |
| **Finally** | inline closures                                    | Calls `DashboardStats::bust()` on task/project/**document** saves |


**Why this matters in interviews:** you can say you avoided “god objects” by isolating **registration** from **behavior**, and you kept WordPress hooks discoverable.

---

## 4. Domain model (what data exists)

### 4.1 Custom Post Types (CPT)

Implemented via `AbstractPostType` + concrete classes under `src/PostTypes/`.


| CPT slug           | Purpose                                | Key supports                                 |
| ------------------ | -------------------------------------- | -------------------------------------------- |
| `wpsmart_project`  | Container / anchor for workstreams     | title, editor, thumbnail, excerpt, revisions |
| `wpsmart_task`     | Action item with workflow meta         | same                                         |
| `wpsmart_document` | Reference/spec style content           | same                                         |
| `wpsmart_team`     | Team roster entries surfaced by blocks | same                                         |


**REST visibility:** each CPT sets `'show_in_rest' => true` and a REST base derived from the slug (hyphenated). WordPress **also** exposes default CPT REST controllers — this plugin **additionally** implements **custom routes** under `wp-smart/v1` for tightly controlled payloads and pagination conventions.

**Capability model (current phase):** CPTs use `'capability_type' => 'post'` with `'map_meta_cap' => true`. That trades **enterprise granularity** for **compatibility**. Your interview story can acknowledge this as an intentional MVP and describe upgrading to custom caps mapped to roles.

### 4.2 Task meta (`src/Meta/TaskMeta.php`)

Stored as **post meta** with `**show_in_rest`** so block editor / REST clients can read/write subject to auth callbacks.


| Meta key                          | Meaning                            | Sanitization highlights                         |
| --------------------------------- | ---------------------------------- | ----------------------------------------------- |
| `_wpsmart_task_status`            | Workflow lane                      | Enum: `todo`, `in_progress`, `review`, `done`   |
| `_wpsmart_task_priority`          | Urgency                            | Enum: `low`, `medium`, `high`, `urgent`         |
| `_wpsmart_task_assigned_user`     | Assignee user ID                   | Cast to `int >= 0`                              |
| `_wpsmart_task_due_date`          | Due date                           | Strict `Y-m-d` via `DateTimeImmutable`          |
| `_wpsmart_task_related_project`   | Linked project post ID             | Cast to `int >= 0`                              |
| `_wpsmart_task_related_documents` | Linked workspace document post IDs | Array of ints; sanitized to unique positive IDs |


**Project meta (`ProjectMeta.php`):** `_wpsmart_project_team` — links a project to a `wpsmart_team` post (`int >= 0`).

**Document meta (`DocumentMeta.php`):** `_wpsmart_document_attachment_id` (Media Library attachment), `_wpsmart_document_related_project` (optional project anchor).

**Interview angle:** explain difference between **Core CPT REST** vs **custom REST**: Core gives generic post endpoints; custom routes allow **aggregations**, **workflow‑specific validation**, and **stable mobile/app contracts**.

---

## 5. Custom database table (activity logs)

### 5.1 Why not post meta or a CPT?

**Pros of custom table:**

- Predictable schema for **audit rows** (append‑mostly).
- Efficient filtering/pagination for dashboards without polluting `wp_postmeta`.
- Clear separation between **content** (posts) and **telemetry** (events).

### 5.2 Creation path

- `Activator::activate_site()` calls `Database\Schema::create_activity_table()` which uses `**dbDelta`** (WordPress‑recommended migration primitive).

### 5.3 Columns (conceptual)

See `src/Database/Schema.php` — includes:

- `blog_id` (multisite‑friendly attribution even though tables are per‑site prefix),
- `user_id`,
- `action` (machine key),
- `object_type`, `object_id`, optional `secondary_object_id`,
- JSON `**payload`** (`LONGTEXT`),
- `created_at`.

### 5.4 Repository pattern

`Database\ActivityLogRepository`:

- `**insert()`** uses `$wpdb->insert()` with typed placeholders.
- `**query_page()` / `count_all()**` build dynamic `WHERE` clauses but always bind parameters via `**$wpdb->prepare()**`.

**Interview talking point:** never interpolate user input into SQL; interpolating **known table names** is acceptable when derived from `$wpdb->prefix` constants.

---

## 6. REST API surface (`wp-smart/v1`)

Registered in `Rest\RestRegistrar` → controllers in `src/Rest/Controllers/`.

### 6.1 Tasks (`TasksController`)


| Method    | Route         | Behavior                                                                                                                                                                          |
| --------- | ------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| GET       | `/tasks`      | Paginates tasks; filters: `status`, `priority`, `assigned`, `search`                                                                                                              |
| POST      | `/tasks`      | Creates task + persists meta                                                                                                                                                      |
| GET       | `/tasks/{id}` | Single task                                                                                                                                                                       |
| PUT/PATCH | `/tasks/{id}` | Updates fields + meta; **partial updates**: omit a field to leave it unchanged (fixes accidental meta resets). Includes `**related_documents`** (array of `wpsmart_document` IDs) |
| DELETE    | `/tasks/{id}` | **Trashes** post (`wp_trash_post`) — safer than hard delete                                                                                                                       |


**Permissions:** collection routes check `**edit_posts`**; item routes validate post type + `**edit_post`/`read_post`** as appropriate.

**Headers:** list endpoints set `X-WP-Total` and `X-WP-TotalPages` mirroring Core conventions.

### 6.2 Projects (`ProjectsController`)

CRUD on `/projects` with payload **title**, **content**, and `**team`** (validated `wpsmart_team` post ID, `0` = none). Updates support changing **only** `team` without posting title/content (skips empty `wp_update_post`).

### 6.3 Activity feed (`ActivityController`)

Read‑only list backed by `ActivityLogRepository` with filters.

### 6.4 Dashboard stats (`DashboardController`)

Returns aggregated counters via `Cache\DashboardStats::get_stats()` with TTL sourced from settings.

---

## 7. Admin UX

### 7.1 Menu (`Admin\AdminMenu.php`)

Registers top‑level **Smart Workspace** page rendering `<div id="wpsmart-admin-dashboard">…`.

### 7.2 Scripts (`Admin\ScriptRegistrar.php`)

**Performance requirement:** assets load **only** when `$hook_suffix` matches Smart Workspace screens.

Two modes:

1. **Production‑friendly default:** `assets/js/dashboard-shell.js` + `wp-api-fetch` middleware using localized `wpsmartWorkspace.nonce` (`wp_rest`).
2. **Optional React bundle:** if `admin/build/index.js` exists (from `@wordpress/scripts`), enqueue compiled assets + dependencies discovered via `index.asset.php`.

### 7.3 Settings (`Admin\SettingsPage.php`)

Tab navigation via query arg `tab=` + separate `do_settings_sections()` calls per tab.

Sanitizer merges with stored settings so saving one tab doesn’t wipe others.

---

## 8. Activity logging vs notifications

### 8.1 ActivityLogger (`Services\ActivityLogger.php`)

Writes human‑meaningful rows when tasks/projects change:

- Task created/updated (`save_post_wpsmart_task`)
- Project created (`save_post_wpsmart_project` first save)
- Uses `update_post_metadata` filter for **status transitions** and **assignment changes** so previous values are meaningful.

### 8.2 NotificationService (`Notifications\NotificationService.php`)

User‑visible signals:

- Assignment emails + queued notices (transients)
- Status admin notices (short‑lived transient)
- Daily cron digest scaffold (`handle_daily_digest`)

### 8.3 Cron (`Cron\CronRegistrar.php`)

Maps `wpsmart_workspace_daily_notifications` event to `NotificationService::handle_daily_digest`.

**Activation** schedules daily event; **deactivation** unschedules.

---

## 9. Caching strategy (`Cache\DashboardStats.php`)

**Problem:** counting posts/meta repeatedly is expensive on busy dashboards.

**Approach:**

- Compute aggregates (`projects`, `tasks`, counts per task status using grouped SQL).
- Store as **transient** keyed per blog.
- **Bust cache** on task/project saves via closures registered at end of `Bootstrap::run()`.

**Interview framing:** transients are appropriate for **eventually consistent analytics**; financial‑grade realtime would move to queue/worker.

---

## 10. Gutenberg blocks (`Blocks\BlocksRegistrar.php`)

Registers:

- `wpsmart/task-board`
- `wpsmart/project-list`
- `wpsmart/team-members`

They are **dynamic** (`render_callback`) → server renders final HTML.

**Honest limitation:** polished editor previews/inspector controls typically require compiled block editor scripts (`block.json` + `@wordpress/scripts`). Mention this as planned Phase 2 polish rather than pretending parity with Core blocks.

---

## 11. Multisite & uninstall

### 11.1 Multisite (`Multisite\MultisiteService.php`)

- Plugin header sets **Network: true** (network‑activatable).
- `Activator::activate($network_wide)` switches blogs to provision schema/options per site.
- `wp_initialize_site` hook seeds default options for newly created blogs.

### 11.2 Uninstall (`uninstall.php`)

Deletes per‑site options and **drops** activity table using `$wpdb->prefix`.

**Interview caution:** uninstall is destructive — production plugins sometimes offer “export before uninstall”.

---

## 12. Security model (map claims → code)

Use this as a checklist you can defend verbally:


| Claim                     | Where                                                             |
| ------------------------- | ----------------------------------------------------------------- |
| REST permission callbacks | Each controller method (`permission_callback`)                    |
| Object‑level caps         | `edit_post`, `read_post` checks per ID                            |
| Prepared SQL              | `ActivityLogRepository`                                           |
| Settings sanitization     | `SettingsPage::sanitize()`                                        |
| Meta sanitization         | `TaskMeta` callbacks                                              |
| Output escaping           | Block renderers (`esc_html`, `esc_url`, `wp_kses_post`)           |
| REST nonce for admin JS   | localized `wp_create_nonce('wp_rest')` consumed by `wp-api-fetch` |


Also mention **what’s not done yet** credibly: capability taxonomy per CPT, rate limiting, mutual TLS for partner APIs, CSRF outside REST (not applicable here).

---

## 13. Performance model


| Technique             | Implementation                                |
| --------------------- | --------------------------------------------- |
| Scoped asset loading  | `ScriptRegistrar` whitelist of `$hook_suffix` |
| Avoid N+1 where cheap | Aggregated SQL for status histogram           |
| Cache hot aggregates  | Transients in `DashboardStats`                |
| Trash vs delete       | Safer default for user data retention         |


---

## 14. Testing scaffold (`tests/`)

- `phpunit.xml.dist` — PHPUnit config.
- `tests/bootstrap.php` — prefers Composer autoload, falls back to PSR‑4 loader.
- `SanityTest.php` — proves autoload resolves `Core\Bootstrap`.

**Interview honesty:** full integration tests require bootstrapping WordPress core’s test library — describe as roadmap.

---

## 15. Honest gaps (say these proactively)

Interviewers like **self‑awareness**:

1. **Capabilities** still mapped like generic posts — enterprise deployments want explicit caps & roles.
2. **Blocks** need compiled editor scripts for premium UX.
3. **Rate limiting / API keys** are stubbed via settings fields but not enforced centrally yet.
4. **Assignment emails** may need deduping/throttling at scale.
5. **Timezone correctness** for due reminders — currently simplified (document timezone strategy as improvement).

---

## 16. Mock Q&A (rapid fire)

**Q: Why both CPT REST and custom REST?**  
A: CPT REST is great for CRUD parity with WP; custom routes give stable contracts for dashboards/mobile and allow composite endpoints.

**Q: Why `dbDelta`?**  
A: It’s the WordPress‑native way to create/update tables idempotently across versions.

**Q: Why trash instead of delete?**  
A: Safer lifecycle — aligns with WP editorial conventions and avoids accidental data loss.

**Q: How do you avoid loading JS everywhere?**  
A: Guard enqueues by admin hook suffix for plugin screens only.

**Q: How does multisite avoid corrupt options?**  
A: Activation loops sites; provisioning hooks seed defaults per blog; uninstall iterates sites.

---

## 17. File reading order (study curriculum)

**Day 1 — skeleton**

1. `wp-smart-workspace.php`
2. `includes/psr4-autoload.php`
3. `src/Core/Bootstrap.php`
4. `src/Core/Activator.php` / `Deactivator.php`

**Day 2 — domain**

1. `src/PostTypes/AbstractPostType.php` + each CPT file
2. `src/Meta/TaskMeta.php`

**Day 3 — REST & persistence**

1. `src/Rest/RestRegistrar.php`
2. `src/Rest/Controllers/TasksController.php` (most complex)
3. `src/Database/Schema.php` + `ActivityLogRepository.php`

**Day 4 — product UX**

1. `src/Admin/AdminMenu.php` + `ScriptRegistrar.php` + `SettingsPage.php`
2. `assets/js/dashboard-shell.js`

**Day 5 — observability & automation**

1. `src/Services/ActivityLogger.php`
2. `src/Notifications/NotificationService.php` + `src/Cron/CronRegistrar.php`
3. `src/Cache/DashboardStats.php`

---

## 18. One‑paragraph “architecture thesis”

WP Smart Workspace demonstrates **modular WordPress plugin engineering**: **activation‑time provisioning**, **namespaced PHP services**, **explicit REST governance**, **telemetry separated into its own schema**, **performance‑conscious admin asset loading**, and **progressive enhancement** (vanilla dashboard now, React bundle later). It’s structured so each subsystem can evolve independently without rewriting unrelated code — the hallmark of maintainable enterprise plugins.

---

### Maintain this doc

When you change behavior, update:

- §6 REST table  
- §4 meta enums  
- §11 uninstall/schema notes

Good luck in the interview — lead with **constraints → decisions → tradeoffs**.