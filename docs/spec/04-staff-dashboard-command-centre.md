# Staff circulation command centre specification

This document records the three-composition evaluation and implemented architecture for the Rimbun Staff Dashboard (`/staff`).

## Competing compositions evaluated

### 1. Task-first circulation command centre (Selected)

- **Structure:** Full-width 4-cell clickable Circulation Overview strip (`Active loans`, `Due today`, `Overdue`, `Return requests`) above an asymmetric 62/38 desktop grid (`minmax(0, 1.65fr) minmax(300px, 1fr)`).
- **Primary 62% left panel:** `Needs attention` actionable queue with segmented tabs (`Return requests` and `Overdue loans`) displaying up to 8 real records with inline `Confirm received`, `Return`, and `Remind` actions directly on `/staff`.
- **Secondary 38% right rail:** Non-redundant `Quick actions` (2x2 shortcuts complementing the single `Issue book` button in the header), chronological `Recent circulation activity` (last 8 `Issued`, `Returned`, and `Renewed` events), and a subordinate 3-row `Library overview` (`Catalogue`, `Available on shelf`, `Registered members`).
- **Why it wins:** Uses the full desktop width cleanly, resolves the empty-space and single-card imbalance, eliminates unnecessary clicks to `/staff/loans` for routine confirmations, and collapses cleanly below `1200px` and `900px`.

### 2. Split-panel operational workspace

- **Structure:** Equal 50/50 split with `Needs attention` on the left and a live `Activity ledger` on the right.
- **Rejected because:** Passive chronological history receives equal visual weight to urgent return requests and overdue loans, and equal 50% columns crowd book titles and row actions on 1280px laptop screens.

### 3. Compact institutional dashboard with an activity ledger

- **Structure:** Single-column vertical stack: KPI strip -> summary attention rows -> full-width activity table -> bottom overview strip.
- **Rejected because:** Pushes quick actions and library overview below the fold on desktop and recreates the sparse vertical feel when urgent queues are empty.

## Backend data contract (`StaffDashboardQuery`)

Implemented in `app/Domain/Loan/Queries/StaffDashboardQuery.php` and served by `App\Http\Controllers\Staff\StaffDashboardController`:

- `attention`: `{ overdue, return_requested }` (preserved for backward compatibility)
- `overview`: `{ active, due_today, overdue, return_requested }`
- `actionableLoans`: `{ return_requested: LoanSummary[], overdue: LoanSummary[] }` (up to 8 per queue, oldest urgent records first)
- `recentActivity`: top 8 merged chronological events from `loans` (`issued`, `returned`) and `loan_renewals` (`renewed`)
- `libraryOverview`: `{ total_titles, total_copies, available_copies, total_members, active_members, restricted_members }`

All inline actions reuse existing authorized endpoints (`POST staff.loans.return`, `POST staff.reports.overdue.reminder`) followed by Inertia partial reloads so counts, queues, activity, and shelf availability update together.
