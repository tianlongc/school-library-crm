# Codebase UI and architecture audit

This reference records the implemented frontend stack, routes, layouts, brand strings, CSS architecture, and UI defects in this repository. Use it as the factual baseline for the UI overhaul.

Verified against `HEAD` (`bbd10b4` on `feat/overdue-loan-reminder-scheduler`) and dirty working-tree files on 2026-12-18.

## Stack and dependencies

Confirmed from `composer.json` and `package.json`.

- Backend: PHP 8.3 or newer (running PHP 8.4), Laravel 13 (`^13.17`), Inertia Laravel 2 (`^2.0`), Spatie Permission 8 (`^8.3`), Spatie Media Library 11 (`^11.23`), Maatwebsite Excel 4 (`^4.0`), Ziggy 2 (`^2.0`).
- Frontend: React 19 (`^19.2.8`), Inertia React 2 (`^2.0.0`), Ant Design 6 (`^6.6.1`), Ant Design Icons (`^6.3.2`), Tailwind CSS 3 (`^3.2.1`) with `@tailwindcss/forms`, Vite 8 (`^8.0.0`).
- Specialized UI packages: Tiptap 3 (`@tiptap/react` `^3.31.3`), dnd-kit (`@dnd-kit/react` `^0.5.0`), `react-fast-marquee` (`^1.6.5`).
- Fonts: Figtree 400, 500, and 600 loaded from Bunny Fonts in `resources/views/app.blade.php`. Serif headings currently fall back to system `ui-serif, Georgia, Cambria, "Times New Roman", serif`.

## Domain modules and roles

The backend organizes business logic under seven domain directories in `app/Domain/`:

- `Book` (catalogue records, cover media, copy counts, search queries)
- `Category` (book categories)
- `Cms` (student portal page document, draft autosave, media cleanup, revisions, publication)
- `Community` (member posts, comments, likes, shares, trending books, content reporting, staff moderation)
- `Loan` (member self-borrowing, staff loan issuance, return requests, staff return confirmation, renewals, overdue reminders, configurable circulation settings in the uncommitted working tree)
- `Member` (borrowing profiles with `active`, `suspended`, and `inactive` states)
- `User` (identity, authentication, Spatie role assignment)

Role boundaries established in `routes/web.php` and `.ai/rules/member.md`:

- Public registration (`POST /register`) creates a `User` with a `Member` borrowing profile.
- `User` handles authentication while `Member` handles borrowing eligibility.
- `librarian` and `admin` are Spatie roles that grant `workspace.access` to `/staff/*` and, for `admin`, `admin.dashboard.view` to `/admin/*`.

## Page and layout inventory

Every page renders through the single root Ant Design `ConfigProvider` and `App` context in `resources/js/app.jsx`.

| Area | Layout | Pages |
| --- | --- | --- |
| Public landing | Standalone shell in `Welcome.jsx` | `Pages/Welcome.jsx` |
| Authentication | `Layouts/GuestLayout.jsx` | `Auth/Login.jsx`, `Auth/Register.jsx`, `Auth/ForgotPassword.jsx`, `Auth/ResetPassword.jsx`, `Auth/VerifyEmail.jsx`, `Auth/ConfirmPassword.jsx` |
| Member portal | `Layouts/MemberLayout.jsx` | `Member/Dashboard.jsx`, `Member/Books/Index.jsx`, `Member/Community/Index.jsx`, `Profile/Edit.jsx` |
| Staff workspace | `Layouts/StaffLayout.jsx` -> `Layouts/WorkspaceLayout.jsx` + `StaffSidebar.jsx` | `Staff/Dashboard.jsx`, `Staff/Books/{Index,Create,Edit,Show}.jsx`, `Staff/Categories/{Index,Create,Edit}.jsx`, `Staff/Loans/{Index,Create}.jsx`, `Staff/Members/Index.jsx`, `Staff/Reports/Overdue.jsx`, `Staff/Community/Reports.jsx` |
| Admin workspace | `Layouts/AdminLayout.jsx` or `StaffLayout.jsx` | `Admin/Dashboard.jsx`, `Admin/Cms/{Builder,Preview}.jsx`, `Admin/Circulation/Settings.jsx` |

## Current visual system and CSS findings

Current tokens live in two places:

- `resources/js/app.jsx`: `colorPrimary: '#0f766e'`, `colorText: '#14242e'`, `borderRadius: 6`, `fontFamily: 'Figtree, system-ui, sans-serif'`, `Layout.bodyBg: '#f5f5f5'`, `Layout.siderBg: '#14242e'`.
- `resources/css/app.css`: 2,625 lines in a single stylesheet declaring `--library-ink: #14242e`, `--library-ink-soft: #213741`, `--library-paper: #f4f6f3`, `--library-line: #dce3df`, `--library-teal: #0f766e`, and `--library-amber: #d19a36`.

Key technical and visual defects found during review:

1. Hardcoded brand strings are fragmented across files. `.env.example` and `config/app.php` still default to `Laravel`, `Welcome.jsx` prints `School Library CRM`, and `GuestLayout.jsx`, `MemberLayout.jsx`, and `StaffSidebar.jsx` print `School Library`. None read a shared brand config or Inertia prop.
2. `resources/css/app.css` is 2,625 lines long and mixes layout rules, component overrides, broad `.ant-*` overrides, duplicated `.welcome-brand-mark` and `.welcome-brand-label` blocks (lines 2031 to 2072), and `!important` overrides.
3. Visual identity is generic across all areas. `Welcome.jsx` uses a standard split hero, a generic 3-step text card, a 4-pill `react-fast-marquee` ticker that repeats the same 4 phrases, and a 3-row audience list. It shows no real product capability, no community or CMS presence, and no Malaysian school character.
4. `GuestLayout.jsx` uses a dark split panel with decorative concentric CSS circles (`::after`) and stock marketing copy. On mobile (`< 1024px`), the brand panel disappears completely (`hidden lg:flex`), leaving only a plain form.
5. `Login.jsx` and `Register.jsx` have inconsistent navigation. `Login.jsx` has no link to `route('register')`, even when public registration is enabled, and `ForgotPassword.jsx` has no link back to `route('login')`.
6. Typography has no intentional display face. Display headings fall back to system `ui-serif` (Georgia or Times New Roman), creating a sharp mismatch with Figtree UI copy and varying across operating systems.
7. Admin layouts split inconsistently. `Admin/Dashboard.jsx` uses `AdminLayout`, while `Admin/Cms/Builder.jsx` and `Admin/Circulation/Settings.jsx` use `StaffLayout`.
8. `Admin/Circulation/Settings.jsx` (uncommitted) uses inline `style` objects (`maxWidth: 760`, `marginBottom: 24`) instead of shared layout classes or design tokens.

## Brand string locations to replace during rebrand

Regenerate this inventory with `Select-String` against `resources/js`, `resources/views`, `config`, and `.env.example`.

- `.env.example` line 1 (`APP_NAME=Laravel`)
- `config/app.php` line 16 (`'name' => env('APP_NAME', 'Laravel')`)
- `resources/views/app.blade.php` line 7 (`config('app.name', 'Laravel')`)
- `resources/js/app.jsx` line 8 (`import.meta.env.VITE_APP_NAME || 'Laravel'`)
- `resources/js/Components/ApplicationLogo.jsx` (current open-book stroke SVG)
- `resources/js/Pages/Welcome.jsx` lines 44, 51, 52, 71, 104, 107, 160, 248, 249
- `resources/js/Layouts/GuestLayout.jsx` lines 6, 20, 28, 31, 38, 64, 68, 70
- `resources/js/Layouts/MemberLayout.jsx` lines 67, 75, 78
- `resources/js/Components/Staff/StaffSidebar.jsx` lines 112, 115
- `resources/js/Utils/cmsPageDocument.js` lines 17, 28, 36
- `resources/js/Pages/Staff/Books/Create.jsx` line 15 and `Index.jsx` line 79
- `resources/views/mail/loans/overdue-reminder.blade.php` line 15 (`config('app.name')`)
