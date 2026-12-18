# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **School readers (Members).** Students and school borrowers in Malaysian schools who browse the catalogue, borrow available copies, track due dates on their digital library card, request returns, and post or discuss books in the reading community.
- **Librarians (Staff).** School library staff who run the circulation desk, catalogue books and categories, issue and renew loans, confirm physical returns, monitor overdue books, send reminders, and moderate reported community posts.
- **Administrators (Admin).** School administrators who manage user roles, configure circulation rules (loan period, renewal limits, maximum outstanding loans), and edit and publish the member portal homepage via the CMS builder.

## Product Purpose

Rimbun is a shared school library catalogue, circulation, and reading community web application built with Laravel 13, Inertia React 2, Ant Design 6.6.1, and Tailwind CSS 3. It replaces fragmented spreadsheets and paper slips with one workspace where students discover books and track loans while librarians run daily circulation and administrators manage policies and portal content.

Success means a first-time visitor understands Rimbun and browses live books within seconds, signs in or registers a member account without confusion, and completes everyday borrowing or desk tasks reliably across desktop and mobile.

## Positioning

Unlike generic enterprise library software or dry administrative CRMs, Rimbun pairs a calm, Malaysian campus-rooted reading identity with a unified circulation workflow across four connected surfaces in one app: public catalogue discovery, self-service member borrowing and digital library card, a moderated student reading community, and a staff circulation desk with configurable rules and CMS publishing.

## Operating Context

- **School day rhythm.** Used on shared school desktops, librarian desk monitors, and student phones or tablets during recess, library periods, and after school.
- **Physical handoff rule.** Members may request a return online, but the loan remains active and overdue blocking stays enforced until staff physically receives the book and confirms the return.
- **Account separation.** `User` represents login identity, while `Member` represents the borrowing profile (`active`, `suspended`, `inactive`). Public registration creates a Member account; `librarian` and `admin` roles are assigned separately by an administrator.
- **Locale and formatting.** Malaysian school context using `en-MY` date formatting (`Intl.DateTimeFormat('en-MY')`).

## Capabilities and Constraints

- **Implemented domains.** `Book` (with Spatie Media Library cover images), `Category`, `Loan` (issue, self-borrow, return request, staff return confirmation, renewals, overdue email reminders, configurable circulation settings), `Member`, `User` (Spatie Permission roles), `Community` (posts, comments, likes, shares, trending books, member reporting, staff moderation), and `Cms` (block builder, draft autosave, revisions, publishing).
- **Live Welcome catalogue.** The public Welcome page (`GET /`) pulls real catalogue data from the backend (featured/recent books and real catalogue counts, backed by seeded data locally) with graceful empty-state fallback when the catalogue is empty.
- **UI copy language.** English UI copy with the Rimbun Malay brand identity. Adding `i18n.js` or bilingual BM/EN translation infrastructure is intentionally deferred until after the UI overhaul so backend validation, mail, and UI copy stay consistent.
- **Technical contract.** Single root Ant Design 6.6.1 `ConfigProvider` and `App` context in `resources/js/app.jsx`; Ant Design owns interactive controls, forms, tables, menus, and feedback; Tailwind CSS 3 owns layout and spacing. Do not add new npm or Composer dependencies without approval.
- **Spec-only gate.** Stay in spec-only mode until Phase 1 visual direction and comp approval are locked and the user is ready to create the overhaul branch.

## Brand Commitments

- **Name.** Rimbun (Malay for lush, shady leafy canopy, evoking a Malaysian school reading sanctuary where books and readers gather).
- **Cultural root.** Malaysian-inspired leaf and book identity. Avoid generic Western enterprise SaaS or bland corporate CRM framing.

## Evidence on Hand

- Live database models and seeders in `database/seeders/` (`Book`, `Category`, `CommunityPost`, `CmsPage`, `RolesAndPermissionsSeeder`).
- Book cover media collection (`cover`) via Spatie Media Library on `App\Domain\Book\Models\Book`.
- **Absences not to fabricate.** No real school testimonials, no paid pricing plans, no third-party press logos, and no invented circulation metrics. Any catalogue counts or featured titles shown on Welcome must come from live database props (seeded locally for demonstration) and fall back cleanly when empty.

## Product Principles

1. **One library, clear roles.** Students, librarians, and administrators share one entry point without exposing administrative jargon to readers.
2. **Real catalogue first.** Show actual books, availability, and circulation workflows rather than abstract marketing claims.
3. **Physical truth over UI shortcuts.** Interface states must reflect real shelf and return rules accurately, including pending staff confirmation and borrowing blocks.
4. **Accessible across school devices.** Every flow must work cleanly with keyboard navigation, readable contrast, and both desk monitors and narrow mobile screens.

## Accessibility & Inclusion

- Keyboard navigation with skip links (`#main-content`, `#guest-content`), visible focus indicators, semantic labels, and accessible names.
- Status indicators must pair color with text labels (never color-only).
- Respect `prefers-reduced-motion` across all transitions and motion effects.
