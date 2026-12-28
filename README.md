# Rimbun

Rimbun is a school library catalogue, circulation desk, and reading community platform built with Laravel 13, Inertia.js 2, React 19, Ant Design 6, and Tailwind CSS 3.

Students discover books, track loans on their digital library card, request returns, and discuss titles in a moderated reading community. Librarians run daily circulation from an operational command centre, while administrators configure loan policies, manage roles, and publish student homepage sections through a visual CMS.

![Rimbun public welcome page showing live catalogue counts, announcement bar, and featured book shelf](docs/images/welcome-landing.png)

## Authentication previews

| Unified Sign-in | Member Registration |
| --- | --- |
| ![Rimbun Sign-in Page](docs/images/auth-sign-in.png) | ![Rimbun Registration Page](docs/images/auth-register.png) |

## Capabilities by role

### Students (Members)

- **Student homepage (`/member`)** Inline catalogue search, compact digital library card, current loans with due dates and return requests, contextual borrowing notices, subject exploration, and reading community highlights.
- **Book catalogue (`/member/books`)** Cover-first responsive grid with typographic cloth fallbacks, debounced search (title, author, ISBN), subject filtering, availability filtering, sorting, and a book detail modal with borrow confirmation.
- **Reading community (`/member/community`)** Constrained reading-room discussion feed with attached book reference cards, image uploads, likes, comments, link sharing, subject filters, trending books, and post/comment reporting.

### Librarians (Staff)

- **Circulation command centre (`/staff`)** Actionable overview strip (`Active loans`, `Due today`, `Overdue`, `Return requests`), inline queues to confirm received returns or queue overdue reminders, quick shortcuts, recent circulation ledger, and library totals.
- **Loans workspace (`/staff/loans`)** Workflow tabs with live counts, search, issuing new loans, renewing eligible loans, and confirming physical returns.
- **Catalogue & members (`/staff/books`, `/staff/categories`, `/staff/members`)** Manage titles with cover images, copy counts, categories, member statuses, and overdue reports with spreadsheet export.
- **Community moderation (`/staff/community/reports`)** Review and act on student-submitted post and comment reports.

### Administrators

- **User management (`/admin`)** Manage staff and member roles via Spatie Permission.
- **Circulation rules (`/admin/circulation/settings`)** Configure default loan period, maximum renewals, maximum outstanding loans, and overdue reminder cooldowns.
- **Homepage CMS (`/admin/cms`)** Visual section builder with drag-and-drop ordering, visibility toggles, rich-text editing, autosave, optimistic version checks, revision history, private draft preview, and one-click publishing.

## Membership and circulation rules

Authentication (`User`) and borrowing eligibility (`Member`) are separate models. Restricting a membership never locks a user out of signing in or returning books they already hold.

| Member status | Sign in | View current loans | Browse catalogue | Borrow | Request return |
| --- | --- | --- | --- | --- | --- |
| Active | Yes | Yes | Yes | Yes | Yes |
| Suspended | Yes | Yes | Yes | No | Yes |
| Inactive | Yes | Yes | No | No | Yes |

Key circulation invariants:

- Available copies equal `total_copies` minus active unreturned loans (`returned_at IS NULL`).
- Requesting a return marks `return_requested_at` but keeps the loan active until staff confirms physical receipt.
- Members with overdue loans or who have reached the maximum outstanding loan limit can still browse the catalogue, while borrowing stays blocked until cleared.
- Overdue email reminders run on demand or via the scheduler with configurable per-loan cooldowns.

## Tech stack

- **Backend:** PHP 8.4, Laravel 13, MySQL (SQLite in-memory for Pest tests)
- **Frontend:** Inertia.js 2, React 19, Ant Design 6.6, Tailwind CSS 3, Vite 8
- **Packages:** Spatie Laravel Permission, Spatie Media Library, Tiptap 3, dnd-kit, Maatwebsite Excel
- **Testing & formatting:** Pest 5, Laravel Pint

## Local setup

1. Clone the repository and install dependencies.

   ```bash
   git clone https://github.com/tianlongc/school-library-crm.git
   cd school-library-crm
   composer install
   npm install
   ```

2. Create `.env` and generate the application key.

   Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

   macOS / Linux:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Create a MySQL database named `school_library_crm` (or update `DB_*` in `.env`) and link storage for book covers and CMS uploads.

   ```bash
   php artisan storage:link
   php artisan migrate --seed
   ```

4. Optional: seed rich demo circulation activity, community discussions, and published CMS blocks for both dashboards.

   ```bash
   php artisan db:seed --class=RimbunDashboardSeeder
   ```

   Demo student accounts created by the seeder (password `password`):
   - `nur.aisyah@rimbun.edu.my` (`RMB0001`, active member with current loans and a pending return request)
   - `chloe.chong@rimbun.edu.my` (`RMB0006`, suspended member with an overdue loan to test restricted browsing)

5. Build frontend assets (or run `npm run dev` for hot reloading).

   ```bash
   npm run build
   ```

Laravel Herd serves the app locally at `http://school-library-crm.test`.

## Quality checks

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
node --test resources/js/Utils/cmsPageDocument.test.js
```

## Documentation

| Document | Purpose |
| --- | --- |
| [PRODUCT.md](PRODUCT.md) | Product scope, user roles, operating rules, and brand commitments |
| [DESIGN.md](DESIGN.md) | Rimbun visual tokens, typography, component standards, and accessibility rules |
| [docs/spec/README.md](docs/spec/README.md) | Index of UI/UX overhaul audits, design comparisons, and phase specifications |

## License

This project is open-sourced under the [MIT License](https://opensource.org/licenses/MIT).
