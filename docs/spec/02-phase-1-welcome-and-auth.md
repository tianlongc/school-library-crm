# Phase 1 specification: Welcome landing and authentication

This specification covers the first overhaul slice: the public landing page, the shared authentication layout, login, registration, and the four supporting auth pages. Do not edit code until the brand name, `PRODUCT.md`, and Impeccable direction contract are locked.

## Target files

- `resources/views/app.blade.php`
- `resources/js/app.jsx`
- `resources/js/Components/ApplicationLogo.jsx`
- `resources/js/Pages/Welcome.jsx`
- `resources/js/Components/WelcomeFeatureMarquee.jsx` (candidate for removal or replacement)
- `resources/js/Layouts/GuestLayout.jsx`
- `resources/js/Pages/Auth/Login.jsx`
- `resources/js/Pages/Auth/Register.jsx`
- `resources/js/Pages/Auth/ForgotPassword.jsx`
- `resources/js/Pages/Auth/ResetPassword.jsx`
- `resources/js/Pages/Auth/VerifyEmail.jsx`
- `resources/js/Pages/Auth/ConfirmPassword.jsx`
- `resources/css/app.css` (migrate `.welcome-*` and `.guest-*` rules into clean token-driven styles)

## Behavior contracts to preserve

### Welcome page (`GET /`)

Route definition in `routes/web.php` (may extract to a dedicated `WelcomeController` during Phase 1 implementation):
- Component: `Welcome`
- Existing props to preserve: `auth.user` (shared via `HandleInertiaRequests`), `canLogin` (boolean), `canRegister` (boolean), `laravelVersion`, `phpVersion`
- Planned live catalogue props for Phase 1 implementation:
  - `featuredBooks`: bounded list of recent or available books (`id`, `title`, `author`, `category.name`, `cover_url`, `available_copies`, `total_copies`) with empty-state fallback when zero books exist
  - `catalogueStats`: real database aggregates (`total_books`, `available_books`, `total_categories`), never hardcoded in JSX
  - Local visibility: seed realistic Malaysian and general school books via database seeder so Welcome displays real catalogue data locally
- Authenticated behavior: primary CTA routes to `route('dashboard')` (which redirects to `staff.dashboard` if `workspace.access`, otherwise `member.dashboard`).
- Guest behavior: sign-in action routes to `route('login')`, and registration action routes to `route('register')` only when `canRegister` is true.
- Existing test coverage: `tests/Feature/WelcomeTest.php` (extend in Phase 1 to assert `featuredBooks` and `catalogueStats` props and empty-catalogue rendering).

### Login page (`GET /login`, `POST /login`)

Route definition in `routes/auth.php`:
- Component: `Auth/Login`
- Props: `status` (optional flash string), `canResetPassword` (boolean)
- Form fields: `email`, `password`, `remember` (boolean)
- Post behavior: resets `password` in `onFinish`, displays server validation errors per field (`errors.email`, `errors.password`).
- Existing test coverage: `tests/Feature/Auth/AuthenticationTest.php`.

### Registration page (`GET /register`, `POST /register`)

Route definition in `routes/auth.php`:
- Component: `Auth/Register`
- Form fields: `name`, `email`, `password`, `password_confirmation`
- Domain rule (`.ai/rules/member.md`): public registration creates a `User` with a `Member` borrowing profile. Staff and administrator roles are assigned separately by an administrator.
- Post behavior: resets `password` and `password_confirmation` in `onFinish`, displays server validation errors per field.
- Existing test coverage: `tests/Feature/Auth/RegistrationTest.php`.

### Supporting auth pages

All four share `Layouts/GuestLayout.jsx` and must inherit the new visual system in the same pass so no legacy split-panel styling remains on auth routes:

- `Auth/ForgotPassword.jsx`: `POST route('password.email')` with `email`, renders `status` success alert.
- `Auth/ResetPassword.jsx`: `POST route('password.store')` with `token`, `email`, `password`, `password_confirmation`.
- `Auth/VerifyEmail.jsx`: `POST route('verification.send')` resend button and `POST route('logout')` button, renders `status === 'verification-link-sent'` alert.
- `Auth/ConfirmPassword.jsx`: `POST route('password.confirm')` with `password`.

## Current UX gaps to fix in Phase 1

1. Incomplete product story on `Welcome.jsx`: the landing page mentions catalogue, loans, and returns, but omits key implemented features such as the member digital library card, student reading community, and admin homepage CMS.
2. Low-signal marquee: `WelcomeFeatureMarquee.jsx` scrolls four generic tags in an infinite loop without showing what the workspace actually looks like or does.
3. Auth cross-navigation dead ends: `Login.jsx` lacks a link to `route('register')` for new members, and `ForgotPassword.jsx` lacks a return link to `route('login')`.
4. Mobile auth identity loss: `GuestLayout.jsx` hides the entire brand context on screens below 1024px (`hidden lg:flex`), leaving mobile visitors with an ungrounded form.
5. Inconsistent action verbs: `Welcome.jsx` says `Sign in` and `Get started`, while `Login.jsx` says `Log in` and `Register.jsx` says `Create account`. Standardize on one consistent pair across landing and auth screens.
6. Fragmented brand naming: replace hardcoded `School Library CRM`, `School Library`, and `Laravel` fallbacks with one shared brand configuration module.

## Locked visual direction (Circulation Slip & Rubber-Stamp Ledger)

Approved via Impeccable direction seed `ab7f9f74` (`kind: pick`) and comp approval (`comps -> spec`).

### Approved visual references

- Welcome approved comp (layout contract): `.impeccable/mocks/welcome-option-2.png` (**Option 2: Masthead & Full-Width 4-Book Shelf Strip**)
- Auth reference comp: `.impeccable/mocks/auth-login-register.png`
- Brand name: **Rimbun** (Malay for lush, shady leafy canopy; English UI copy with Malay brand identity; no `i18n.js` in this overhaul)
- Build path: **comp-first** (`.impeccable/config.json`: `"buildPath": "comp"`)

### Palette and Ant Design 6.6.1 token direction

Replace the legacy teal-and-ink `#0f766e` / `#14242e` system in `resources/js/app.jsx` and `resources/css/app.css` with Rimbun ledger tokens:

- Archival manila ledger ground: `#f6f2e9` (with subtle horizontal ledger ruling lines `#e6dfd1` on Welcome and Auth ledger zones)
- Elevated card and slip paper: `#fcfaf5` / `#ffffff`
- Book-cloth forest green (brand accent, top binding stripe, Auth left spine panel, available stamp): `#1e5631`
- Prussian stamp blue (primary button, ledger border rules, focus ring, links): `#1d3b58`
- Vermilion due-date stamp ink (overdue / on-loan / error accent): `#c0392b`
- Deep charcoal ink (primary text): `#232323`
- Secondary muted ink: `#4f5753`
- Warm timber shelf ledge (Welcome book shelf accent): `#c79a6b` / `#9c7248`
- Root Ant Design `ConfigProvider` seed tokens: `colorPrimary: '#1d3b58'`, `colorSuccess: '#1e5631'`, `colorError: '#c0392b'`, `colorText: '#232323'`, `colorBgLayout: '#f6f2e9'`, `borderRadius: 6`, `fontFamily: 'Figtree, system-ui, sans-serif'`. Confirm exact component token names via `antd token` before editing `resources/js/app.jsx`.

### Typography direction

Exact headline face and cap height will be measured from `.impeccable/mocks/welcome-option-2.png` during the Impeccable `spec` phase (`impeccable font-match --rank`). Target roles:

- Display headings: bold condensed grotesk (for example, `Barlow Condensed` or `Oswald` class selected by `font-match`)
- Body and Ant Design UI copy: `Figtree` (`400`, `500`, `600`)
- Ledger metadata, ISBNs, live counters, member card numbers, and tilted rubber-stamp pills: tabular monospace (`JetBrains Mono` or `IBM Plex Mono` / `Courier Prime` class)

### Welcome page composition (`resources/js/Pages/Welcome.jsx`)

- **Top chrome:** thin `#1e5631` forest-green book-cloth binding stripe at the top edge above a `#f6f2e9` nav bar bordered by a 1px `#1d3b58` rule. Left: geometric dark-green leaf-and-open-book `ApplicationLogo` + `Rimbun`. Center: anchor links `Catalogue`, `Community`, `For Schools`. Right: `Sign in` and solid Prussian blue `Create account` (or `Open dashboard` when authenticated).
- **Masthead ledger band:** full-width ruled band split cleanly into left headline (`Every shelf in view, from borrow to return.`) plus concise subcopy, and right Prussian-bordered borrower entry box holding real live tabular counters (`{total_books} TITLES · {available_books} ON SHELF · {total_categories} CATEGORIES`) above `Sign in` and `Create member account` buttons.
- **Full-width 4-book live shelf strip:** immediately visible above the fold. Renders up to 4 live `featuredBooks` sitting on a warm wooden shelf ledge, each hanging a ruled manila due-date slip showing category, ISBN, and a crisp tilted rubber-stamp status badge (`AVAILABLE · {n} COPIES` in `#1e5631` or `ON LOAN` in `#c0392b`). If `featuredBooks` is empty, render a clean ruled empty-shelf card with no fake books. On narrow mobile screens (`< 768px`), collapse cleanly into a 2-column or vertically stacked slip grid without horizontal overflow.
- **Below-the-fold ledger bands:** two-column Prussian-ruled capability band covering `01 / STUDENT READING COMMUNITY` (book recommendations, posts, comments, likes, trending books) and `02 / STAFF CIRCULATION DESK` (loan issuance, renewals, physical return confirmation, overdue reminders, circulation rules, and student portal CMS), followed by a 3-column role breakdown (`Students`, `Librarians`, `Administrators`) and clean Rimbun footer. Do not include unimplemented features such as barcode scanners, monetary fines, or reading analytics.
- **Remove legacy marquee:** retire `WelcomeFeatureMarquee.jsx` and its `react-fast-marquee` usage on Welcome.

### Authentication composition (`GuestLayout.jsx` and `Auth/*`)

- **Consistent vocabulary:** standardize action copy across Welcome and Auth to `Sign in` and `Create account` (or `Create member account`).
- **Desktop split (`>= 1024px`):** thin `#1e5631` top binding stripe over a 42/58 split. Left column uses deep book-cloth forest green (`#1e5631`) with a stitched binding edge rule, white `Rimbun` emblem and wordmark, concise shared-entry explanation, a tactile borrower-card visual specimen, and a `Back to Rimbun home` link. Right column sits on ruled `#f6f2e9` manila paper with a crisp centered `#fcfaf5` Ant Design form sheet bordered in 1px `#1d3b58`.
- **Mobile (`< 1024px`):** keep a compact `#1e5631` book-cloth header strip with the `Rimbun` emblem, wordmark, and home link above the form sheet so brand context never disappears on phones.
- **Cross-navigation fixes:** add a `Create a member account` link (`route('register')`, when registration is enabled) to `Login.jsx`, and add a `Back to sign in` link (`route('login')`) to `ForgotPassword.jsx`. Keep all 6 auth pages (`Login`, `Register`, `ForgotPassword`, `ResetPassword`, `VerifyEmail`, `ConfirmPassword`) on the new `GuestLayout`.

### Motion and accessibility grammar

- Keep motion restrained and tactile: crisp stamp settle and focus transitions under 180ms, zero infinite marquees, and full `prefers-reduced-motion` bypass.
- Every tilted rubber-stamp badge pairs color with uppercase text (`AVAILABLE · 3 COPIES`, `ON LOAN`) so status is never color-only.
- Maintain skip links (`#main-content`, `#guest-content`), 44px touch targets on mobile, visible Prussian focus rings, and zero horizontal overflow at 390px and 1440px.

## Impeccable implementation handoff (when branch is ready)

The Impeccable build state machine is currently open at the `spec` phase (`comps` passed with `.impeccable/mocks/welcome-option-2.png` approved). When starting implementation on the new branch:

1. Run `impeccable comp-spec --comp .impeccable/mocks/welcome-option-2.png --grid` and generate `regions.json` + `font-match` measurements.
2. Read `.agents/skills/impeccable/reference/craft-floor.md` before editing any UI file.
3. Produce any required raster plates (such as the wooden shelf ledge texture or illustrative book covers for local seeding) with `impeccable embed-prompt` provenance.
4. Build `Welcome.jsx`, `GuestLayout.jsx`, and all six `Auth/*` pages through the `hero`, `sections`, `motion`, and `responsive` gates, then run the finish review and generate `DESIGN.md`.

## Phase 1 verification gates

Before marking Phase 1 complete, run and pass every gate:

1. Focused Pest suite: `php artisan test --compact tests/Feature/WelcomeTest.php tests/Feature/Auth/`
2. Production bundle: `npm run build`
3. Ant Design lint on every modified JSX file: `antd lint <path> --format json`
4. Diff hygiene: `git diff --check`
5. Browser verification at desktop (1440px) and mobile (390px) for guest `/`, authenticated `/`, `/login`, `/register`, and `/forgot-password`, checking skip links, keyboard focus, contrast, zero horizontal overflow, and real navigation.
