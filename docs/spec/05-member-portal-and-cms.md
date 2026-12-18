# Rimbun Student Portal & Homepage CMS Redesign Specification

## 1. Current Audit Findings

Inspecting the live student portal (`MemberLayout`, `Member/Dashboard`, `Member/Books/Index`, `Member/Community/*`) and Homepage CMS (`StudentPortalCmsContent`, `Admin/Cms/Builder`, `CmsPageBuilder`, `Admin/Cms/Preview`) revealed structural issues across visual identity, information architecture, and component reuse:

1. **Fragmented brand identity:** `MemberLayout` still displays `School Library` and `Member desk`. Community views mix Tailwind `slate`/`teal-800` utilities with Ant Design defaults, while CMS styles introduce `#0f766e` teal and decorative hero gradients that clash with Rimbun's forest-green and warm-paper palette.
2. **Admin-centric student homepage:** `/member` opens with a generic greeting, duplicate navigation buttons, and a dark-ink digital card floating above a flat loans card without book covers, catalogue search, category browsing, or community context. Administrator-configured CMS blocks sit directly beneath with no clear boundary separating personal account tools from curated editorial content.
3. **Database-table catalogue:** `/member/books` renders horizontal admin-style cards with tiny `96x144` thumbnails, plain `No cover` boxes, three-line truncated descriptions, and ISBNs on every card. Only text search is available; students cannot filter by category, filter to available copies, sort results, or open a dedicated book details view.
4. **Generic social-feed community:** `/member/community` stretches posts across an unconstrained wide column, renders attached books as plain Ant Design `<Tag>` pills without covers, and lists trending books as plain text.
5. **Inconsistent CMS presentation and preview drift:** `StudentPortalCmsContent` renders a decorative gradient hero, a dark charcoal CTA bar, and book cards with a redundant icon box below each cover. `Admin/Cms/Preview` renders an outdated student dashboard header that does not match the live homepage.

---

## 2. Exploring Three Design Directions

The student portal shares Rimbun's brand identity with the staff workspace (Modern Institutional SaaS, deep forest `#234D3B`, clean borders, crisp typography) while adopting a warmer, reading-focused personality suited to students.

| Dimension | Option A: Modern Editorial Library (Selected) | Option B: Contemporary Book Discovery Platform | Option C: Minimal Academic Reading Workspace |
| --- | --- | --- | --- |
| **Visual character** | Warm paper canvas (`#F7F5F0`), crisp white reading surfaces (`#FFFFFF`), deep forest green (`#234D3B`) primary accent, muted sage borders (`#E2E6E1`), restrained editorial serif/display headings (`Oswald` / `Figtree`), `JetBrains Mono` for member numbers and ISBNs. | High-contrast retail/streaming shelf aesthetic with dark banners, large horizontal carousels, dense promotional badges, and visual cover walls. | Stark monochrome white/gray layout (`#FFFFFF` / `#F8F9F6`), tight typographic lists, minimal imagery, tabular metadata density matching the staff workspace. |
| **Homepage IA** | Compact editorial hero with inline catalogue search + right-hand compact Digital Library Card; clean two-tier separation: (1) Personal Library Desk (current loans with mini covers, contextual borrowing notices, return actions) and (2) Discovery & Curated Reading (category exploration, featured/CMS sections, community highlights). | Carousel-first storefront: full-bleed hero, stacked horizontal carousels for trending, new arrivals, and genres; loans tucked behind a top drawer or secondary tab. | Two-column ledger: loans table and due dates on the left, compact text list of recent additions and announcements on the right. |
| **Catalogue IA** | Cover-first 3:4 responsive book grid (`2` cols mobile, `3` cols tablet, `4` cols desktop) with cloth-bound typographic fallbacks for missing covers, clean toolbar (search, category, availability, sort), and a dedicated Book Details modal holding description, ISBN, copy counts, and borrow confirmation. | Infinite-scroll masonry/poster wall with hover previews, quick-borrow overlay buttons, and collapsible left facet sidebar. | Filterable list/table hybrid with small cover thumbnails, full metadata inline, and dense row actions. |
| **Community IA** | Book-club reading room: constrained `680px` readable feed column, refined compact composer, visually recognizable attached-book reference cards (with 3:4 mini cover), sticky `300px` sidebar for Trending Books (with mini covers) and Community Guidelines. | Card-grid discussion board with image-first tiles and prominent reaction counters. | Linear forum threads with minimal chrome and text-only book citations. |
| **Usability** | High. Balances fast daily student tasks (check due dates, request return, search a book) with calm visual browsing and high reading comfort. | Medium. Great for browsing, but buries loan status, overdue notices, and return workflows behind discovery chrome. | High for lookup tasks, weak for encouraging reading discovery or showcasing book covers. |
| **Brand originality** | High. Distinctively Rimbun: warm Malaysian school-library paper tone paired with forest canopy accents and tactile cloth-bound cover fallbacks. | Low. Feels like a commercial bookstore or streaming catalog rather than a school library. | Medium. Clean and scholarly, but feels indistinguishable from the staff backoffice. |
| **Information density** | Balanced. Cover-first grids keep catalogue scannable while moving verbose metadata to the detail modal; homepage surfaces actionable loan status without bloat. | Low-to-medium on operational clarity; visually loud. | Very high, risking visual fatigue for younger students. |
| **Implementation complexity** | Moderate and clean. Fits Ant Design 6.6.1 + Tailwind utilities + scoped `rimbun-member.css`, keeps CMS schema v1 unchanged, and reuses shared book cover/reference primitives everywhere. | High. Requires custom carousel/drawer choreography and diverges heavily from Ant Design patterns. | Low, but misses the goal of making the student portal welcoming and book-centered. |

### Selected Direction: Option A (Modern Editorial Library)

Option A gives Rimbun a cohesive two-surface product family:
- **Staff backoffice (`/staff`, `/admin`):** Cool institutional off-white (`#F8F9F6`), crisp light sidebar, operational tables and circulation queues.
- **Student portal (`/member`, `/member/books`, `/member/community`):** Warm editorial paper (`#F7F5F0`), calm top navigation bar, book-cover-first discovery, tactile cloth-bound typographic cover fallbacks, and a constrained reading-room community feed, anchored by the same `#234D3B` forest green and `Rimbun` mark.

---

## 3. Shared Design Tokens & Reusable Primitives

All student portal styles live in a dedicated, scoped stylesheet `resources/css/rimbun-member.css` (imported in `resources/js/app.jsx`) anchored on `.member-layout` and `.cms-portal-stack`:

- **Canvas & Surfaces:** `--rm-bg: #F7F5F0` (warm paper), `--rm-surface: #FFFFFF`, `--rm-surface-muted: #F1EFE9`, `--rm-surface-tint: #EEF4F0` (soft forest tint).
- **Ink & Borders:** `--rm-ink: #1F2622`, `--rm-ink-secondary: #5B6660`, `--rm-ink-muted: #7B857F`, `--rm-border: #E2E5DF`, `--rm-border-strong: #CDD4CC`.
- **Accents & Semantics:** `--rm-accent: #234D3B` (forest green), `--rm-accent-hover: #1B3D2E`, `--rm-amber: #A66321` (return requested / notice), `--rm-danger: #B43A2F` (overdue / restricted).
- **Typography:** Body `Figtree, Inter, system-ui, sans-serif`; editorial display titles `Oswald, Figtree, sans-serif` (used sparingly for page mastheads and cloth cover titles); metadata/codes `JetBrains Mono, ui-monospace, monospace`.
- **Radii & Elevation:** `6px` for controls and book covers, `8px` for panels and cards, `1px solid var(--rm-border)` hairlines instead of heavy drop shadows.

### Shared Components (Built Before Page Rewrites)

1. **`resources/js/Components/Books/BookCover.jsx`**
   - Strictly `3:4` aspect ratio across homepage loans, catalogue grid, book details modal, community book references, trending sidebar, and CMS book collections.
   - Graceful `onError` fallback so broken image URLs automatically render the editorial fallback instead of a broken icon.
   - **Intentional cloth-bound typographic fallback:** Deterministically picks one of four restrained library cloth tones (deep forest `#234D3B`, heritage slate `#2C3E4C`, warm ochre `#7A5329`, muted burgundy `#633131`) based on book title/id, showing a subtle spine rule, category micro-label (on larger sizes), book title, and author name in crisp light ink. No giant placeholder icons.
2. **`resources/js/Components/Books/BookReferenceCard.jsx`**
   - Compact, reusable horizontal book reference used inside Community posts, Community highlights on the homepage, and Trending Books sidebar.
   - Displays a `3:4` mini `BookCover`, book title, author, optional category or discussion count, and optional catalogue search link so students can jump directly from a discussion to borrowing the book.
3. **`resources/js/Components/Books/BookDetailModal.jsx`**
   - Dedicated Ant Design `Modal` displaying full `3:4` cover, title, author, category tag, copy availability (`X of Y copies available`), full description, ISBN in monospace, personal loan status (`Currently borrowed by you`), borrowing eligibility notice when restricted, and primary `Borrow book` action.
   - Keeps catalogue grid cards uncluttered and cover-led.

---

## 4. Backend Data Extensions (Contract-Safe)

All existing Inertia props and JSON endpoints remain intact so existing tests and policies stay green:

1. **`MemberDashboardController::__invoke` + `BookQuery`:**
   - Preserves `member`, `currentLoans`, `cmsContent`, `homepageBooks`.
   - Enriches `currentLoans` by eager-loading `book.media` and `book.category` (and adding optional `author`, `cover_url`, `category_name` on `LoanResource`'s `book` payload without altering `id`, `title`, `isbn`).
   - Enriches `BookQuery::getCmsBooks()` to also eager-load `category:id,name` and `active_loans_count` so CMS book collections display accurate availability and category metadata.
   - Adds real, non-fabricated props for the student homepage:
     - `borrowingEligibility`: shared logic from a dedicated `App\Domain\Member\Queries\MemberBorrowingEligibilityQuery` (reused by both `MemberDashboardController` and `MemberBookController`).
     - `categories`: top categories with `books_count` (`Category::query()->withCount('books')->orderByDesc('books_count')->orderBy('name')->limit(8)->get()`).
     - `featuredBooks`: fallback curated shelf (up to 4 books via `BookQuery::getWelcomeShowcase(4)`) displayed when no visible CMS `book_collection` block is published.
     - `communityHighlights`: 3 latest published `CommunityPost` entries (`CommunityPostResource`), plus `trendingBooks` (top 3 via `TrendingCommunityBooksQuery`).
2. **`MemberBookController::index` + `BookQuery::getMemberCatalog()`:**
   - Extends optional query parameters: `category_id` (`?int`), `availability` (`all` | `available`), and `sort` (`newest` | `title` | `author`).
   - Preserves `books`, `filters.search`, `borrowingEligibility`, `circulationSettings`, and adds `filters.category_id`, `filters.availability`, `filters.sort`, and `categoryOptions`.
3. **Community cover enrichment:**
   - `CommunityFeedQuery` eager-loads `book.media` and `book.category:id,name`; `CommunityPostResource` includes `cover_url` and `category` on `book` when loaded (also fixes the duplicate `updated_at` key).
   - `TrendingCommunityBooksQuery` eager-loads `media` and `category:id,name`, and `CommunityPostController` includes `cover_url` and `category` in `trendingBooks`.

---

## 5. Page & CMS Architecture

1. **Shell (`MemberLayout.jsx`):** Rimbun brand mark + wordmark (`Rimbun` / `Student library`), clean horizontal navigation (`Home`, `Catalogue`, `Community`, `Account`), compact `AccountMenu`, sticky light surface with hairline bottom border, and responsive mobile header.
2. **Student Homepage (`/member`):**
   - **Editorial Hero + Compact Digital Library Card:** Calm paper-toned header with student name, direct catalogue search input (submits to `/member/books?search=...`, disabled with clear notice if membership is `inactive`), and a compact forest-green digital library card showing member number in monospace, status badge, and active loan count.
   - **Personal Library Section (App-owned):** Clearly titled section showing contextual borrowing restriction notice (inactive, suspended, overdue, or loan limit) and compact loan rows with mini `3:4` `BookCover`, title, author, due date, status badge, and `Request return` confirmation action.
   - **Administrator-Configured Editorial Sections (CMS-owned):** Visually separated section band rendering `StudentPortalCmsContent` (`hero`, `announcement`, `book_collection`, `rich_text`, `call_to_action`, `image`). When no CMS `book_collection` block is visible, renders a live `On the shelves` discovery row backed by real catalogue data.
   - **Browse by Subject & Reading Community:** Category exploration chips linking directly to `/member/books?category_id=...` alongside recent Reading Community highlights linking to `/member/community`.
3. **Catalogue (`/member/books`):**
   - Clean editorial header + unified filter bar (debounced search, category select, availability segmented control `All` / `Available now`, sort select `Newest` / `Title A-Z` / `Author A-Z`).
   - Clear separation between book availability (copy count badge) and student borrowing eligibility (contextual notice banner explaining why borrowing is paused while browsing remains open).
   - Cover-first responsive grid (`grid-cols-2 md:grid-cols-3 lg:grid-cols-4`): each card features full-bleed `3:4` `BookCover`, availability pill, title, author, category, and clean `Details` / `Borrow` footer. Clicking the cover or title opens `BookDetailModal`.
4. **Community (`/member/community`):**
   - Centered reading-room layout: `minmax(0, 680px)` primary feed column paired with a `300px` sticky sidebar (`Trending this week` with mini `BookCover`s + concise `Community guidelines`).
   - Horizontal category filter strip, cleaner collapsible `CreatePostCard`, streamlined `CommunityPostCard` using `BookReferenceCard`, restrained `1px` borders, compact action bar (Like, Comment, Share), and helpful empty states.
5. **Homepage CMS Renderer & Staff Editor (`StudentPortalCmsContent.jsx`, `Admin/Cms/*`):**
   - Preserves `schema_version: 1`, autosave, optimistic concurrency, revision history, and publish workflow with zero breaking schema changes.
   - Refactors all 6 CMS block renderers (`hero`, `announcement`, `book_collection`, `rich_text`, `call_to_action`, `image`) so React owns typography, spacing, responsive layout, and book covers (reusing `BookCover`, removing decorative gradients and redundant icon marks).
   - Refines `Admin/Cms/Builder.jsx`, `CmsPageBuilder.jsx`, and `LayersPanel.jsx` to align with Rimbun's `#234D3B` staff workspace tokens, adds quick `Move up` / `Move down` controls directly on canvas block toolbars alongside drag-and-drop and Layers reordering, improves contextual block guidance in the inspector, and updates `Admin/Cms/Preview.jsx` to faithfully mirror the redesigned Student Homepage.
