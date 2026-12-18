---
name: Rimbun
description: Circulation Slip & Rubber-Stamp Ledger design system for the Rimbun Malaysian school library web application.
colors:
  prussian-ink: "#1d3b58"
  book-cloth-forest: "#1e5631"
  book-cloth-forest-hover: "#276a3e"
  vermilion-stamp: "#c0392b"
  ochre-warning: "#b7742d"
  archival-manila: "#f6f2e9"
  slip-paper: "#fcfaf5"
  ledger-rule: "#e6dfd1"
  charcoal-ink: "#232323"
  muted-ink: "#4f5753"
  timber-shelf: "#b78e68"
typography:
  display:
    fontFamily: "Oswald, Figtree, sans-serif"
    fontSize: "clamp(2.15rem, 3.35vw, 3rem)"
    fontWeight: 700
    lineHeight: 1.06
    letterSpacing: "-0.02em"
  headline:
    fontFamily: "Oswald, Figtree, sans-serif"
    fontSize: "clamp(1.85rem, 2.8vw, 2.25rem)"
    fontWeight: 700
    lineHeight: 1.12
    letterSpacing: "-0.015em"
  title:
    fontFamily: "Oswald, Figtree, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "0.02em"
  body:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.55
    letterSpacing: "normal"
  label:
    fontFamily: "JetBrains Mono, ui-monospace, monospace"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: 1.4
    letterSpacing: "0.04em"
rounded:
  sharp: "2px"
  control: "6px"
  sheet: "8px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "32px"
  rule-step: "24px"
components:
  button-primary:
    backgroundColor: "{colors.prussian-ink}"
    textColor: "{colors.slip-paper}"
    rounded: "{rounded.control}"
    padding: "10px 20px"
    height: "44px"
  button-secondary:
    backgroundColor: "{colors.slip-paper}"
    textColor: "{colors.prussian-ink}"
    rounded: "{rounded.control}"
    padding: "10px 20px"
    height: "44px"
  ledger-sheet:
    backgroundColor: "{colors.slip-paper}"
    textColor: "{colors.charcoal-ink}"
    rounded: "{rounded.sheet}"
    padding: "30px 36px"
  stamp-available:
    backgroundColor: "{colors.slip-paper}"
    textColor: "{colors.book-cloth-forest}"
    rounded: "{rounded.sharp}"
    padding: "4px 10px"
  stamp-overdue:
    backgroundColor: "{colors.slip-paper}"
    textColor: "{colors.vermilion-stamp}"
    rounded: "{rounded.sharp}"
    padding: "4px 10px"
---

# Design System: Rimbun

## Overview

**Creative North Star: "The School Circulation Ledger"**

Rimbun draws its visual language from the physical materials inside a Malaysian school library book: warm ruled archival manila due-date slips, book-cloth forest-green cloth bindings, crisp Prussian-blue ledger ink, and tilted green or vermilion rubber stamps. Rather than imitating a generic SaaS dashboard or dark academia stereotype, every screen reads like a bright, well-kept school circulation desk built for daytime readability on both shared library PCs and student phones.

Interactive controls, forms, validation, menus, overlays, and data tables are owned by Ant Design 6.6.1 through the single root `ConfigProvider` in `resources/js/app.jsx`. Tailwind CSS 3 and dedicated Rimbun semantic stylesheets (`resources/css/rimbun.css`, `resources/css/rimbun-auth.css`) own page grids, ledger ruling lines, book shelves, and slip framing.

**Key Characteristics:**
- Daylight archival manila ground (`#f6f2e9`) with subtle 24px horizontal ledger rules on landing and authentication zones.
- Book-cloth forest-green (`#1e5631`) structural anchors (top binding stripe, auth spine panel, staff navigation sidebar, and available stamps).
- Crisp Prussian-blue (`#1d3b58`) hairline dividers, form sheet borders, focus rings, and primary actions.
- High-contrast condensed display headings (`Oswald`) paired with `Figtree` body copy and tabular `JetBrains Mono` for ISBNs, counts, dates, and stamps.

## Colors

The palette pairs warm paper neutrals with three physical ink roles borrowed from library stationery and cloth bindings.

### Primary
- **Prussian Ink** (`#1d3b58`): Ant Design `colorPrimary`, primary action buttons, 1px ledger structural dividers, form sheet borders, links, and keyboard focus outlines.

### Secondary
- **Book-Cloth Forest** (`#1e5631`): Ant Design `colorSuccess`, top binding stripe, authentication spine panel, staff sidebar background, brand emblem, and available-copy rubber stamps. Hover state steps to **Book-Cloth Forest Hover** (`#276a3e`).

### Tertiary
- **Vermilion Stamp** (`#c0392b`): Ant Design `colorError`, on-loan and overdue due-date stamps, and destructive states.
- **Ochre Warning** (`#b7742d`): Ant Design `colorWarning` and pending return-request indicators.
- **Timber Shelf** (`#b78e68`): Warm meranti wood accent used exclusively for the live Welcome shelf plate (`/images/rimbun/plates/shelf-ledge.png`).

### Neutral
- **Archival Manila** (`#f6f2e9`): Root layout ground (`colorBgLayout`) and ruled ledger bands.
- **Slip Paper** (`#fcfaf5`): Elevated form sheets, borrower cards, and due-date slips.
- **Ledger Rule** (`#e6dfd1`): Subtle horizontal 24px paper ruling lines and secondary dividers.
- **Charcoal Ink** (`#232323`): Primary body and display typography (`colorText`).
- **Muted Ink** (`#4f5753`): Secondary descriptions, ISBN labels, and metadata.

### Named Rules
- **The Text-Paired Stamp Rule.** Every colored status badge (available, on loan, overdue, return requested) pairs its ink hue with explicit uppercase status text so meaning never depends on color alone.
- **The Single Root Provider Rule.** All Ant Design theme tokens live in `resources/js/app.jsx`. Never add page-level `ConfigProvider` wrappers or duplicate global themes.

## Typography

**Display Font:** `Oswald` (with `Figtree, sans-serif` fallback)
**Body Font:** `Figtree` (with `system-ui, sans-serif` fallback)
**Label/Mono Font:** `JetBrains Mono` (with `ui-monospace, monospace` fallback)

**Character:** Bold condensed `Oswald` gives headlines the authority of a stamped library register without borrowing vintage serif clichés, while `Figtree` keeps forms and tables calm and scannable and `JetBrains Mono` enforces tabular alignment on live counts, ISBNs, call numbers, and dates.

### Hierarchy
- **Display** (700, `clamp(2.15rem, 3.35vw, 3rem)`, 1.06 line-height, `-0.02em` tracking): Landing masthead hero headline (`<h1>`).
- **Headline** (700, `clamp(1.85rem, 2.8vw, 2.25rem)`, 1.12 line-height, `-0.015em` tracking): Authentication sheet titles and primary page headers.
- **Title** (600, `1.125rem`, 1.3 line-height, `0.02em` tracking): Section headings (`STUDENT READING COMMUNITY`, `STAFF CIRCULATION DESK`) and role headings.
- **Body** (400, `1rem`, 1.55 line-height, max measure `58ch` to `68ch`): Descriptions, form helpers, and paragraph copy.
- **Label** (500, `0.75rem`, 1.4 line-height, `0.04em` tracking, uppercase, `tabular-nums`): Live catalogue counters, ISBNs, categories, and rubber-stamp badges.

### Named Rules
- **The No-Eyebrow Rule.** Headings carry their own weight without decorative uppercase kickers above them.

## Layout

- **Max container width:** `1440px` for ruled full-width ledger bands (`Welcome`), `1200px` for the 4-book live shelf stage, and `27.5rem` for centered authentication form sheets.
- **Spacing rhythm:** 8px base unit (`4px`, `8px`, `16px`, `24px`, `32px`), synchronized with the `24px` horizontal paper ruling line cadence.
- **Responsive breakpoints:**
  - Desktop (`>= 1024px`): 64/36 masthead ledger split and 4-column book shelf on Welcome; 42/58 book-cloth spine and ruled form split on Auth.
  - Mobile (`< 1024px` / `390px`): Stacked single-column masthead, 2-column or 1-column book-and-slip cards with zero horizontal overflow, and a compact `#1e5631` Rimbun mobile header bar above Auth form sheets so brand identity stays visible.

## Elevation & Depth

Rimbun is flat and border-led by default. Structural hierarchy comes from crisp `1px` and `1.5px` Prussian ink ledger rules and warm tonal contrast between Archival Manila (`#f6f2e9`) and Slip Paper (`#fcfaf5`). Soft directional shadows appear only on physical book objects resting on the wooden shelf and the decorative Borrower Card specimen inside the dark green Auth spine panel.

### Named Rules
- **The Border-First Ledger Rule.** Never combine a `1px` border with a wide floating SaaS drop shadow on UI containers or form cards.

## Shapes

- **Interactive controls (buttons, inputs):** Moderately crisp `6px` border radius (matching Ant Design `borderRadius: 6`).
- **Form sheets and specimen cards:** Clean `8px` radius (`1.5px solid #1d3b58` on Auth sheets).
- **Ledger boxes and due-date slips:** Sharp archival stationery corners (`2px` radius).
- **Rubber-stamp pills:** Crisp `2px` corners, double/dashed ink frame, tilted `-4deg` on live book slips (and `-10deg` on the Borrower Card specimen).

## Components

### Buttons
- **Shape:** `6px` radius, minimum `44px` touch target height on primary and mobile actions.
- **Primary:** Prussian Ink (`#1d3b58`) fill with Slip Paper (`#fcfaf5`) bold text via Ant Design `Button` / `InertiaButton`.
- **Secondary:** Slip Paper (`#fcfaf5`) fill with `1px` Prussian Ink border and text.
- **Focus:** `2px` solid Prussian Ink outline with `3px` offset (`:focus-visible`).

### Due-Date Slips & Rubber-Stamp Badges (Signature Component)
- **Container:** Ruled Slip Paper (`#fcfaf5`) card bordered in `1px` Prussian Ink, hanging beneath each featured book cover on the Welcome shelf.
- **Content:** Uppercase monospace category, ISBN, book title, author, and one tilted rubber-stamp badge (`AVAILABLE · N COPIES` in `#1e5631` or `ON LOAN · DUE DD MMM` in `#c0392b`).
- **Empty state:** When the catalogue has zero books, renders a clean ruled empty-shelf card with no fabricated titles.

### Inputs & Auth Form Sheets
- **Style:** Ant Design vertical `Form` controls inside a `1.5px` Prussian-bordered `#fcfaf5` sheet on ruled `#f6f2e9` paper.
- **States:** Prussian focus border, inline Laravel validation errors via `validateStatus="error"` and `help`, and full-width submit actions with `loading={processing}`.

### Navigation
- **Welcome top bar:** `8px` `#1e5631` top binding stripe over `#f6f2e9` bar with `1px` `#1d3b58` bottom border, `ApplicationLogo` open-book-and-leaf emblem, `Rimbun` display wordmark, anchor links (`Catalogue`, `Community`, `For Schools`), and `Sign in` / `Create account` (or `Open dashboard`).
- **Auth navigation:** Direct cross-links between Sign in (`/login`), Create a member account (`/register`), and Forgot password (`/forgot-password`), plus `Back to Rimbun home` (`/`).

## Do's and Don'ts

### Do:
- **Do** use shared constants from `resources/js/Utils/brand.js` and `ApplicationLogo` across every portal so the Rimbun identity never fragments.
- **Do** source all Welcome counts and featured books from live database props (`featuredBooks`, `catalogueStats`) with clean empty states.
- **Do** respect `prefers-reduced-motion` across every transition and stamp settle animation.
- **Do** maintain Ant Design 6.6.1 ownership of controls, forms, feedback, tables, and overlays.

### Don't:
- **Don't** add decorative eyebrows/kickers above headings, infinite ticker marquees, or unimplemented feature claims (monetary fines, barcode scanners, reading analytics).
- **Don't** hide brand context completely on mobile authentication screens (`< 1024px`).
- **Don't** introduce broad `.ant-*` CSS overrides or duplicate `ConfigProvider` instances.
- **Don't** add `i18n.js` or mixed-language UI chrome during the visual overhaul phases.
