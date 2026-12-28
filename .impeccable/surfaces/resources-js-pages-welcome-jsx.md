---
version: 1
slug: "resources-js-pages-welcome-jsx"
primary_target: "resources/js/Pages/Welcome.jsx"
related_targets: ["resources/js/Layouts/GuestLayout.jsx","resources/js/Pages/Auth/Login.jsx","resources/js/Pages/Auth/Register.jsx"]
---

# Welcome and Authentication Surface Brief

## Scope and visitor mode

- Primary target: `resources/js/Pages/Welcome.jsx` (**Persuade** mode)
- Related targets: `resources/js/Layouts/GuestLayout.jsx`, `resources/js/Pages/Auth/Login.jsx`, `resources/js/Pages/Auth/Register.jsx` (**Operate** mode inside the same visual world)

## Audience, job, and constraints

- Visitors are Malaysian school students, librarians, and administrators visiting Rimbun on school desktops or mobile phones.
- Visitors must see real books from the school catalogue with live copy availability, understand student and staff roles immediately, and reach Sign in or Create account cleanly.
- Preserve all routes, Inertia props, Ant Design 6.6.1 controls, and keyboard accessibility. Never fabricate fines, analytics, testimonials, or hardcoded metrics.

## Approved comp

- Approved Welcome comp: `.impeccable/mocks/welcome-option-2.png` (Option 2: Masthead & Full-Width 4-Book Shelf Strip)
- Auth reference comp: `.impeccable/mocks/auth-login-register.png`
- Do not literalize: any unimplemented copy in exploratory comps (such as barcode checkout hardware claims); keep all visible capability copy strictly bound to implemented Rimbun features (live catalogue borrowing, digital member card, return requests and staff return confirmation, student reading community, circulation rules, and portal CMS).

## Direction contract

THESIS: Rimbun treats the school library landing and sign-in experience like a real Malaysian book due-date slip and circulation ledger, refusing generic white-and-teal SaaS landing pages and floating UI mockups.

OWN-WORLD: Warm ruled archival manila paper (`#f6f2e9`), a thin book-cloth forest-green (`#1e5631`) binding stripe, crisp 1px Prussian stamp-blue (`#1d3b58`) ledger borders and primary actions, vermilion (`#c0392b`) due-date ink accents, charcoal (`#232323`) ink, condensed grotesk display type (Barlow Condensed / Oswald class) paired with Figtree UI copy and monospace rubber-stamp badges.

STORY: A first-time visitor sees real school books sitting on a shelf with stamped copy availability, understands how students and librarians share one circulation workflow, and signs in or creates a member account in one click.

FIRST VIEWPORT: Book-cloth forest-green top stripe over a Prussian-ruled nav bar (`Rimbun`, links, `Sign in`, `Create account`), a full-width ledger masthead pairing the condensed headline on the left with a boxed live-count borrower entry card (`Sign in` and `Create member account`) on the right, and a full-width 4-book wooden library shelf strip immediately above the fold with hanging ruled due-date slips and tilted green/vermilion rubber-stamp status pills, above a two-column Community and Staff Desk ledger band.

FORM: Circulation Slip & Rubber-Stamp Ledger (position 1 on the grounded list; seed key `ab7f9f74`, `kind: pick`; comp-led build with approved Option 2 `.impeccable/mocks/welcome-option-2.png`).

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance.
