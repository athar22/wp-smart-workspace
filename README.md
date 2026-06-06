# WP Smart Workspace

Enterprise-oriented workspace scaffolding for WordPress — **projects**, **tasks**, **documents**, **teams**, **custom REST**, **activity logging**, **cached dashboard analytics**, **multisite-aware activation**, and **admin UX** with a React-ready bundle hook.

> **Status:** `v0.1.0` foundation. Features ship incrementally; Composer + modular `src/` layout keep each phase reviewable.

### Interview / deep study

For a **very detailed** walkthrough of **what each part does**, **how bootstrapping works**, **REST + DB design**, **security/performance talking points**, **honest gaps**, and a **recommended file-reading order**, see:

**[`docs/STUDY_GUIDE.md`](docs/STUDY_GUIDE.md)**

---

## Features (phase tracker)

| Area | Delivered in repo now | Next iterations |
|------|-----------------------|-----------------|
| Architecture | PSR-4 Composer autoload, `Bootstrap` orchestrator, dedicated services | DI container, interface boundaries |
| CPTs | `wpsmart_project`, `wpsmart_task`, `wpsmart_document`, `wpsmart_team` | Fine-grained caps & custom roles |
| Task meta | REST-visible meta (`status`, `priority`, `assigned_user`, `due_date`, `related_project`) | Meta boxes UI + validation rules |
| REST | `/tasks`, `/projects`, `/activity`, `/dashboard/stats` | Rate limiting + audit payloads |
| Admin UI | Smart Workspace menu + vanilla REST dashboard (works without npm) | Full `@wordpress/scripts` bundle |
| Activity DB | `$wpdb->prefix wpsmart_activity_logs` + repository | Streaming exports |
| Notifications | Email hooks + admin notices + daily cron scaffold | In-app inbox + Action Scheduler |
| Blocks | Dynamic PHP renders (`task-board`, `project-list`, `team-members`) | JS editors + inspector controls |
| Performance | Dashboard transient cache + scoped admin assets | Query caching layer |
| Multisite | Network activate meta + new-site provisioning hook | Network-level policies |

---

## Requirements

- WordPress **6.4+**
- PHP **8.0+**
- Composer **2.x**
- Node **18+** *(optional, for React/admin & block builds)*

---

## Installation (development)

1. Clone/copy `wp-smart-workspace` into `wp-content/plugins/wp-smart-workspace`.
2. Run:

```bash
cd wp-smart-workspace
composer install
```

3. Activate **WP Smart Workspace** from **Plugins**.
4. Visit **Smart Workspace → Dashboard** in wp-admin.

### Optional React dashboard build

```bash
cd admin
npm install
npm run build
```

When `admin/build/index.js` exists, it automatically replaces the vanilla dashboard shell.

---

## REST API surface

Namespace: `wp-smart/v1`

| Method | Route | Purpose |
|--------|-------|---------|
| `GET` | `/tasks` | Paginated tasks (`page`, `per_page`, `status`, `priority`, `assigned`, `search`) |
| `POST` | `/tasks` | Create task |
| `GET` | `/tasks/{id}` | Read task |
| `PUT` | `/tasks/{id}` | Update task |
| `DELETE` | `/tasks/{id}` | Trash task |
| `GET` | `/projects` | Paginated projects |
| `POST` | `/projects` | Create project |
| `GET` | `/projects/{id}` | Read project |
| `PUT` | `/projects/{id}` | Update project |
| `DELETE` | `/projects/{id}` | Trash project |
| `GET` | `/activity` | Activity log table (filters + pagination) |
| `GET` | `/dashboard/stats` | Cached KPI snapshot |

> All routes require authenticated users with `edit_posts` (or tighter object caps enforced per-item).

---

## Security posture

- REST routes use `permission_callback` + `current_user_can()` on individual objects.
- Settings saved via Settings API sanitize callbacks.
- Activity repository uses **parameterized SQL** via `$wpdb->prepare`.
- Outputs leverage `esc_html`, `esc_attr`, `wp_kses_post` depending on context.
- Daily cron + email notifications respect plugin settings toggles.

---

## Performance notes

- Dashboard aggregates cached via transients (`DashboardStats`) — invalidated when tasks/projects save.
- Admin scripts/styles load **only** on Smart Workspace screens.
- Vanilla dashboard uses `wp-api-fetch` middleware + lightweight DOM rendering (no bundler required).

---

## Screenshots

Placeholders — add after UI stabilizes:

1. `assets/screenshots/dashboard.png`
2. `assets/screenshots/settings.png`
3. `assets/screenshots/blocks.png`

---

## Multisite

- Plugin declares **Network: true**.
- Activation loops sites on network enable (schema per blog prefix).
- `MultisiteService` seeds options when new blogs initialize.

---

## Roadmap / Future improvements

1. Replace vanilla dashboard with fully interactive React grid (drag/drop board).
2. Introduce custom capabilities + role wizard on activation.
3. Webhooks + outbound signing keys (**API** tab).
4. PHPUnit suite wired to core WP test harness + Playwright smoke tests.
5. Centralized logging exporter (CSV + SIEM JSON Lines).

---

## License

GPL-2.0-or-later.
