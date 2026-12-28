# Rimbun UI & UX Overhaul Specifications

This directory holds the architecture specs, design direction comparisons, and component contracts used to redesign Rimbun across its public, student, staff, and CMS surfaces.

## Specification index

| File | Scope | Status |
| --- | --- | --- |
| [00-codebase-ui-audit.md](00-codebase-ui-audit.md) | Baseline UI/UX audit across Welcome, Auth, Member, Staff, and Admin surfaces | Reference |
| [01-overhaul-roadmap.md](01-overhaul-roadmap.md) | Phased delivery sequence, Ant Design 6 / Tailwind contract, and locked brand decisions | Active |
| [02-phase-1-welcome-and-auth.md](02-phase-1-welcome-and-auth.md) | Phase 1: Rimbun branding, public Welcome landing page, live book shelf, and Auth flows | Implemented |
| [03-phase-3-staff-circulation.md](03-phase-3-staff-circulation.md) | Phase 3A: Modern Institutional SaaS staff workspace shell and `/staff/loans` workflow table | Implemented |
| [04-staff-dashboard-command-centre.md](04-staff-dashboard-command-centre.md) | Phase 3B: `/staff` Circulation Command Centre with inline attention queues and activity ledger | Implemented |
| [05-member-portal-and-cms.md](05-member-portal-and-cms.md) | Phase 2 & CMS: Modern Editorial Library student homepage, catalogue, community, and CMS renderer/builder | Implemented |

## Visual reference captures

### Welcome landing page (`/`)

![Rimbun public welcome landing page](../images/welcome-landing.png)

### Authentication screens (`/login` and `/register`)

| Sign in | Member registration |
| --- | --- |
| ![Rimbun sign-in page](../images/auth-sign-in.png) | ![Rimbun registration page](../images/auth-register.png) |

## Related root documents

- [PRODUCT.md](../../PRODUCT.md) for product purpose, role boundaries, and domain constraints
- [DESIGN.md](../../DESIGN.md) for shared Rimbun tokens, typography, and component do's and don'ts
