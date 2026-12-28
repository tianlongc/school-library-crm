# Phase 3 specification: Staff circulation workspace redesign

This document captures the critical evaluation of the current staff circulation workspace (`/staff/loans` and shared staff shell), compares three substantially different operational design directions, and specifies the recommended **Modern Institutional SaaS** architecture for Rimbun's daily librarian workflows.

## Critical evaluation of the current `/staff/loans` screen

Audited against live render (`/staff/loans`) and source files (`WorkspaceLayout.jsx`, `StaffSidebar.jsx`, `WorkspaceHeader.jsx`, `PageHeader.jsx`, `Staff/Loans/Index.jsx`, `LoanTable.jsx`, `LoanController.php`):

1. **Dominant sidebar with conflicting colors and low-contrast utility text.** `StaffSidebar.jsx` is `272px` wide, floods the left fifth of the viewport in solid dark green (`#1e5631`), layers a conflicting dark-blue active pill (`#1d3b58`) on top of it, prints legacy `School Library` branding instead of `Rimbun`, and renders red `Log out` text directly on dark green with poor contrast.
2. **Duplicate chrome and excessive header height.** `WorkspaceHeader.jsx` already displays `Library workspace / Loans`, yet `PageHeader.jsx` repeats an uppercase `CIRCULATION` eyebrow, a decorative vertical color bar, a large serif `Loans` heading, a full-width description, and a thick bottom divider. Over 200px of vertical height is spent before the first table row appears.
3. **Urgent circulation queues are hidden inside a dropdown.** Overdue loans and pending return confirmations (`return_requested`) are the highest-priority daily librarian tasks, yet they sit buried inside a single `All loans` `<Select>` dropdown with no live counts. Librarians must guess whether return requests are waiting.
4. **Weak information hierarchy and table scanability.** Center-aligned date and status columns (`align: 'center'` on `Issued`, `Due / status`, `Return activity`, `Action`) break vertical scanning. Secondary metadata (`by Unknown staff`, `ISBN ...`, `MEM000001`) shares nearly the same visual weight as primary book titles and borrower names, while empty cells show raw em dashes across rows.
5. **Inconsistent row actions.** `Return` is a plain borderless text link while `Confirm received` jumps to a heavy dark-blue primary button inside the same column, creating jarring visual jumps down the right rail.
6. **Fragmented navigation structure.** `StaffSidebar.jsx` mixes daily circulation (`Dashboard`, `Loans`, `Members`), catalogue curation (`Books`, `Categories`), moderation (`Community reports`), and admin governance (`User management`, `Homepage CMS`, `Circulation rules`) in one flat undifferentiated list.

## Three substantially different design directions compared

### Direction A: Modern Institutional SaaS (Recommended)

- **Reference quality:** Linear, Stripe Dashboard, modern academic registries.
- **Information architecture:** Grouped, restrained `232px` light-tinted sidebar (`Circulation`: Desk overview, Loans, Overdue reports; `Catalogue`: Books, Categories, Members; `Moderation`: Community reports; `Administration`: User management, Circulation rules, Portal CMS). Compact single-row page header (`Loans` + primary `+ Issue loan` button) flowing straight into a unified filter toolbar with 1-click segmented workflow tabs (`All`, `Return requested [N]`, `Overdue [N]`, `Active [N]`, `Returned`) and inline search (`Member, book, or ISBN`).
- **Visual identity:** Warm off-white workspace canvas (`#F8F9F6`), pure crisp white table and control surfaces (`#FFFFFF`), deep forest-green brand identity (`#234D3B`) used sparingly for primary actions, active nav indicator, and Rimbun emblem, `#202823` primary text, `#66736B` secondary text, `1px` `#E2E7E3` hairline borders, `6–8px` control radius, `56–60px` structured left-aligned table rows, consistent outlined Ant Design icons.
- **Workflow efficiency across the 6 librarian tasks:**
  1. *Issue a book*: Persistent primary `+ Issue loan` CTA top-right (plus keyboard-accessible quick access from `Dashboard` and `Loans`).
  2. *Identify overdue loans*: Dedicated `Overdue` tab with live count badge and subtle row accent + red tabular due date (days overdue clearly shown).
  3. *Locate a member or book*: Always-visible search bar paired with status tabs so librarians filter and search in one glance.
  4. *Renew an existing loan*: Quiet secondary outlined/ghost `Renew` button paired consistently beside `Return`.
  5. *Process a return*: Consistent compact secondary `Return` button on active/overdue loans.
  6. *Confirm a received book*: Dedicated `Return requested` queue tab with count badge, plus clear tinted forest-green `Confirm received` action that stands out cleanly without visual clutter.

### Direction B: Split-Pane Circulation Desk Console

- **Reference quality:** Helpdesk triage consoles (Zendesk / Intercom / Front).
- **Information architecture:** Narrow `64px` icon rail on the left, scrollable list of loans in the center pane, and a persistent `380px` right-hand inspection and action drawer showing the selected loan's full timeline, member eligibility, renewal history, and 1-click `Renew` / `Confirm received` / `Issue loan` controls.
- **Visual identity:** Cool slate-neutral split panes with zero page navigation for routine desk actions.
- **Tradeoff:** Fast for single-loan triage, but sacrifices multi-column comparison across 10+ loans at once on 1280px–1440px school laptop screens and requires substantial new drawer state not present in `ServerDataTable`.

### Direction C: Archival Ledger Extension

- **Reference quality:** Direct continuation of Rimbun's Welcome page (`#f6f2e9` ruled manila paper, `Oswald` condensed headers, Prussian borders, tilted stamps).
- **Information architecture:** Keeps a single-surface ledger layout with warm manila rows and stamped badges.
- **Visual identity:** High brand continuity with Welcome and Auth, using warm paper throughout.
- **Tradeoff:** Ruled manila grounds, condensed display fonts, and tilted stamps excel in Persuade mode (Welcome) and brief Operate screens (Auth), but reduce scan speed and increase eye fatigue during 6-hour repetitive librarian table operations compared to neutral `#FFFFFF` tables on `#F8F9F6`.

### Comparison matrix

| Criterion | A: Modern Institutional SaaS | B: Split-Pane Desk Console | C: Archival Ledger Extension |
| --- | --- | --- | --- |
| Laptop 1280px–1440px table density | High (full table visible, 56–60px rows) | Medium (right pane squeezes columns) | Medium (warmer chrome eats density) |
| Overdue & return-request priority | Immediate (1-click tabs + live counts) | High (queue list + right inspector) | Low–Medium unless restructured |
| All-day librarian readability | Highest (`#FFFFFF` on `#F8F9F6`, `#202823` ink) | High | Lower (tinted paper & tilted stamps fatigue) |
| Fit with existing Ant Design 6 + `ServerDataTable` | Direct fit with minimal structural risk | Requires rebuilding table interaction model | Direct fit |
| Brand continuity with Rimbun | Preserves Rimbun forest green `#234D3B` & emblem cleanly in Operate mode | Weak (generic helpdesk chrome) | Strongest visual match, weaker ergonomics |

**Selected direction:** **Direction A — Modern Institutional SaaS**, pairing Rimbun's forest-green identity (`#234D3B`) sparingly with Linear/Stripe-level operational clarity while keeping Rimbun's Welcome and Auth pages in their approved Circulation Slip ledger world.

## Design tokens for the Staff & Admin operational workspace

Scoped cleanly to `.workspace-layout` (leaving Welcome and Auth untouched) and aligned with the root Ant Design 6.6.1 `ConfigProvider`:

| Token | Value | Usage |
| --- | --- | --- |
| Primary accent | `#234D3B` (hover `#1B3C2E`) | Primary buttons (`+ Issue loan`, `Confirm received`), active nav pill text/accent, focus rings, Rimbun emblem |
| Workspace canvas | `#F8F9F6` | Main content area background and subtle sidebar ground |
| Elevated surface | `#FFFFFF` | Tables, toolbar container, cards, dropdowns, modals |
| Primary text | `#202823` | Headings, book titles, member names, primary dates |
| Secondary text | `#66736B` | Member numbers, ISBNs, staff actor metadata, table headers |
| Subtle borders | `#E2E7E3` | 1px sidebar edge, header divider, card frames, table row dividers |
| Semantic overdue | `#B42318` text / `#FEF3F2` bg / `#FECDCA` border | Overdue due dates and overdue status pills |
| Semantic return requested | `#B54708` text / `#FFFAEB` bg / `#FEDF89` border | Return-requested status pills and queue count badges |
| Semantic active | `#175CD3` or `#234D3B` soft tint (`#ECFDF3` / `#1D6F42`) | Active loan status pills |
| Typography | `Inter` (or `Figtree` fallback) + `JetBrains Mono` (`tabular-nums`) | Clean UI sans for scannable rows; monospace for ISBNs, member numbers, and counts |
| Radius | `6px` controls, `8px` cards/tables | Consistent crisp operational geometry |
| Sidebar width | `232px` (desktop fixed), collapsible drawer on `< 1024px` | Restrained, grouped navigation without dominating the screen |
| Table row height | `56px–64px` | High scan density with clear 2-line primary/secondary hierarchy |

## Circulation workflow and backend/frontend contract

### Small backend enhancement (read-only counts)

In `app/Domain/Loan/Queries/LoanQuery.php` and `app/Http/Controllers/Staff/LoanController.php`:
- Add `getStatusCounts(): array` returning live counts `['all' => int, 'return_requested' => int, 'overdue' => int, 'active' => int, 'returned' => int]` so the segmented workflow tabs on `/staff/loans` always show accurate live counts (and update on `staff.loans.query` refreshes).
- Preserve all existing routes (`staff.loans.index`, `staff.loans.attention`, `staff.loans.query`, `staff.loans.create`, `staff.loans.store`, `staff.loans.preview`, `staff.loans.renew`, `staff.loans.return`), policies, and `LoanResource` fields.

### Target files for Phase 3 execution

1. **Shared workspace shell:**
   - `resources/js/Layouts/WorkspaceLayout.jsx` (`232px` light-tinted sidebar, clean `56px` sticky header, zero redundant chrome)
   - `resources/js/Components/Staff/StaffSidebar.jsx` (Rimbun brand mark + wordmark from `brand.js`, grouped navigation sections, readable high-contrast `Settings` and `Log out` utility footer)
   - `resources/js/Components/WorkspaceHeader.jsx` and `resources/js/Components/PageHeader.jsx` (compact operational header: remove eyebrow, remove vertical decorative bar, tighten height to ~64px total)
   - `resources/css/rimbun-workspace.css` (scoped Modern Institutional SaaS rules for sidebar, compact header, segmented filter bar, and crisp left-aligned 56–64px tables)
2. **Circulation ledger (`/staff/loans`):**
   - `resources/js/Pages/Staff/Loans/Index.jsx`: Replace dropdown-only filtering with segmented status tabs (`All`, `Return requested`, `Overdue`, `Active`, `Returned`) carrying live count badges, inline search input, and quiet live-sync error banner.
   - `resources/js/Pages/Staff/Loans/Components/LoanTable.jsx`: Left-align all data columns (right-align `Action`), render crisp 2-line `Member` (`name` + mono `member_number`) and `Book` (`title` + mono `ISBN`), clear `Status` + `Due date` (with relative overdue callout like `85d overdue` in muted vermilion when overdue), calm `Activity` column (`Issued` / `Return requested` / `Returned`), and consistent compact button hierarchy (`Confirm received` primary forest-green for `return_requested`; `Renew` and `Return` as uniform crisp small default/subtle buttons).
3. **Adjacent staff operational screens (consistency pass):**
   - `resources/js/Pages/Staff/Dashboard.jsx`, `Staff/Loans/Create.jsx`, `Staff/Books/*`, `Staff/Categories/*`, `Staff/Members/*`, `Staff/Reports/Overdue.jsx`, `Staff/Community/Reports.jsx`, and `Admin/*` inherit the new restrained `WorkspaceLayout`, `StaffSidebar`, and `PageHeader` automatically.

## Verification gates before shipping Phase 3

1. Focused Pest suite: `php artisan test --compact tests/Feature/LoanControllerTest.php tests/Feature/LoanQueryTest.php tests/Feature/LoanActionsTest.php tests/Feature/DashboardAccessTest.php`
2. `vendor/bin/pint --dirty --format agent`
3. `antd lint <changed-path> --format json` (0 issues)
4. `npm run build` and `git diff --check`
5. Authenticated desktop (`1440px`, `1280px`) and mobile (`390px`) browser verification on `/staff`, `/staff/loans`, `/staff/loans/create`, and `/staff/books`.
