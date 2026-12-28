# UI and UX overhaul roadmap

This document tracks the phased Rimbun UI/UX overhaul sequence, shared technical constraints, and locked product decisions.

## Current status (`feat/rimbun-ui-overhaul`)

| Phase | Surface | Status | Spec |
| --- | --- | --- | --- |
| Phase 1 | Welcome landing page, Auth flows, brand system, live catalogue shelf | Implemented | [02-phase-1-welcome-and-auth.md](02-phase-1-welcome-and-auth.md) |
| Phase 2 | Student shell, homepage, cover-first catalogue, reading community, and Homepage CMS | Implemented | [05-member-portal-and-cms.md](05-member-portal-and-cms.md) |
| Phase 3 | Staff workspace shell, `/staff/loans` workflow ledger, and `/staff` Circulation Command Centre | Implemented | [03-phase-3-staff-circulation.md](03-phase-3-staff-circulation.md), [04-staff-dashboard-command-centre.md](04-staff-dashboard-command-centre.md) |
| Phase 4 | Remaining admin governance pages (`Admin/Dashboard`, `Circulation/Settings`, mail polish) | Planned | — |

## Non-negotiable technical constraints

Every phase must preserve the project contract in `.ai/rules/frontend-ui.md`:

- Keep the single root Ant Design `ConfigProvider` and `App` feedback context in `resources/js/app.jsx`. Do not add page-level theme providers or static `message`/`modal` imports.
- Keep Ant Design 6.6.1 in charge of interactive controls, forms, feedback, tables, menus, overlays, and states. Keep Tailwind CSS 3 and narrow semantic classes in charge of page layout, grids, and visual composition.
- Query `antd info <Component> --version 6.6.1 --format json` before changing Ant Design components, and run `antd lint <changed-path> --format json` after edits.
- Preserve all backend routes, Inertia prop contracts, form field names, validation error mappings, role permissions, and member borrowing rules.
- Replace the 2,625-line monolithic `resources/css/app.css` incrementally by migrating each phase to root CSS variables, Ant Design tokens, and scoped CSS partials rather than stacking new overrides onto legacy `.ant-*` selectors.

## Impeccable workflow sequence

This repository has no `PRODUCT.md` and no `DESIGN.md` yet. Follow the Impeccable sequence without skipping gates:

1. Resolve pending decisions below with the user (brand name, language register, target audience framing, branch strategy, and build path preference).
2. Run `impeccable init` to record durable product truth in `PRODUCT.md`.
3. For Phase 1, run `impeccable concept-seed --scope direction --mode persuade` to commit the replacement visual world and record the direction contract in the Welcome surface brief.
4. Read `.agents/skills/impeccable/reference/craft-floor.md` before any UI edit.
5. Implement Phase 1 on the approved overhaul branch, verify with focused Pest tests, `npm run build`, `antd lint`, `git diff --check`, and desktop plus mobile browser checks.
6. Generate `DESIGN.md` from the built Phase 1 world so Phases 2 through 4 inherit one verified token and component authority.

## Phased delivery plan

### Phase 1: Public landing and authentication (first priority)

Scope:
- Shared brand module and emblem (`ApplicationLogo.jsx`, shared brand constants, `config/app.php`, `app.blade.php`, `resources/js/app.jsx` theme tokens)
- `Pages/Welcome.jsx` and removal or replacement of `WelcomeFeatureMarquee.jsx`
- `Layouts/GuestLayout.jsx`
- `Pages/Auth/Login.jsx` and `Pages/Auth/Register.jsx`
- Sibling auth screens sharing `GuestLayout`: `ForgotPassword.jsx`, `ResetPassword.jsx`, `VerifyEmail.jsx`, `ConfirmPassword.jsx`

Detailed specification lives in `docs/spec/02-phase-1-welcome-and-auth.md`.

### Phase 2: Member portal

Scope:
- `Layouts/MemberLayout.jsx` and `Components/AccountMenu.jsx`
- `Pages/Member/Dashboard.jsx` (digital library card, active loans, return requests, published CMS blocks)
- `Pages/Member/Books/Index.jsx` (catalogue search, cover cards, eligibility messaging, borrow confirmation)
- `Pages/Member/Community/Index.jsx` and `Pages/Member/Community/Components/*` (feed, composer, category filters, trending books, report flow)
- `Pages/Profile/Edit.jsx` and partials

### Phase 3: Staff circulation workspace

Scope:
- `Layouts/WorkspaceLayout.jsx`, `Layouts/StaffLayout.jsx`, `Components/Staff/StaffSidebar.jsx`, `Components/WorkspaceHeader.jsx`, `Components/PageHeader.jsx`
- `Components/Tables/*` (`ServerDataTable.jsx`, `MobileRecord.jsx`, `TableSearchInput.jsx`)
- `Pages/Staff/Dashboard.jsx`
- `Pages/Staff/Books/*`, `Pages/Staff/Categories/*`, `Pages/Staff/Loans/*`, `Pages/Staff/Members/*`, `Pages/Staff/Reports/Overdue.jsx`, `Pages/Staff/Community/Reports.jsx`

### Phase 4: Admin governance workspace

Scope:
- Unify `AdminLayout.jsx` and `StaffLayout.jsx` naming and chrome
- `Pages/Admin/Dashboard.jsx` and `UserTable.jsx`
- `Pages/Admin/Circulation/Settings.jsx` (remove inline layout styles, align with shared form and history cards)
- `Pages/Admin/Cms/Builder.jsx`, `Preview.jsx`, and `Pages/Admin/Cms/Components/*`
- `resources/views/mail/loans/overdue-reminder.blade.php` (align email copy and brand name)

## Confirmed decisions

Locked on 2026-12-18 and recorded in `PRODUCT.md`, `.impeccable/config.json`, and the Impeccable surface brief for `resources/js/Pages/Welcome.jsx`:

1. Brand name and language: **Rimbun** (Malay for lush, shady leafy canopy). UI copy stays English with the Rimbun Malay brand identity and `en-MY` formatting. Do not add `i18n.js` during the UI overhaul because Laravel validation errors, mail templates, and role labels are English-only; bilingual BM and English support can be added later as a dedicated Laravel plus Inertia translation slice.
2. Git branch strategy: stay in spec-only mode on the current branch while locking `PRODUCT.md`, the Impeccable visual direction, and Phase 1 comp approval. Create the overhaul branch when ready to implement code.
3. Build path: `comp` (comp-first) saved in `.impeccable/config.json`. Comps gate passed (`comps -> spec`).
4. Public Welcome catalogue data: pull live catalogue records (featured or recent books with covers, authors, categories, and availability plus real counts) from the backend (`routes/web.php` or a dedicated `WelcomeController`), populated via local seed data for visibility, with graceful empty-state fallback.
5. Visual world locked (seed `ab7f9f74`, `kind: pick`): **Circulation Slip & Rubber-Stamp Ledger**. Approved Welcome comp: `.impeccable/mocks/welcome-option-2.png` (**Option 2: Masthead & Full-Width 4-Book Shelf Strip**). Auth reference comp: `.impeccable/mocks/auth-login-register.png`.

## Next step when opening the implementation branch

1. Commit or stash the current Circulation Settings changes on `feat/overdue-loan-reminder-scheduler` and open the new UI overhaul branch.
2. Continue the Impeccable comp-led build state machine from the open `spec` phase (`impeccable comp-spec --comp .impeccable/mocks/welcome-option-2.png --grid`, then `font-match`, `plates`, `hero`, `sections`, `motion`, `responsive`, and finish review).
3. Read `.agents/skills/impeccable/reference/craft-floor.md` before editing any UI file.
4. Generate `DESIGN.md` from the finished Phase 1 build so Phases 2 through 4 inherit the verified Rimbun design system.
