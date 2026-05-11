# Hardware ERP Starter (Laravel)

Production-oriented starter skeleton for the PRD modules in this workspace, with an MVVC-friendly structure (implemented as Laravel MVC + modular domains + service contracts).

## Quick Start

1. From `hardware-starter/`, copy env and install frontend dependencies if needed:
   - `copy .env.example .env`
   - `composer install`
   - `npm install`
   - For deployment templates, use `.env.staging.example` and `.env.production.example` as baseline references.
2. Generate app key and migrate:
   - `php artisan key:generate`
   - `php artisan migrate`
3. Run app:
   - `php artisan serve`
   - `npm run dev`

## Architecture Map

- `app/Domain/Kernel/Contracts`: service interfaces for core business rules.
- `app/Domain/Kernel/Services`: concrete baseline service stubs.
- `app/Http/Controllers`: thin controllers grouped by domain module purpose.
- `app/Http/Requests`: request validation for key flows.
- `routes/modules`: module route files loaded from `routes/web.php`.
- `resources/views/layouts` + `resources/views/components`: reusable UI shell.
- `resources/views/dashboard.blade.php`: dashboard placeholders.
- `resources/views/pos/index.blade.php`: POS scaffold.
- `database/migrations`: initial safe table shapes.

## Environment Templates

- `.env.example`: local development baseline.
- `.env.staging.example`: staging defaults with secure session cookies and PostgreSQL.
- `.env.production.example`: production-safe baseline (debug off, daily logging, PostgreSQL, SMTP placeholder).

## Quality Tooling

- `composer format`: format PHP with Laravel Pint.
- `composer format:check`: verify PHP formatting without changing files.
- `composer analyse`: run Larastan/PHPStan static analysis.
- `composer pre-commit`: run formatting checks, static analysis, and Vite build.
- `composer quality`: run pre-commit checks plus the Laravel test suite.
- `npm run build`: verify the frontend asset pipeline.

To enable the repository hook after initializing Git, run `git config core.hooksPath .githooks`. On Windows, `scripts/pre-commit.ps1` runs the same checks manually.

## Modules Included

- Products
- Conversions
- Inventory
- Bundles
- Sales/POS
- Purchases
- Reports
- Users/Roles/Audit
- Offline Sync contracts (push/pull placeholder endpoints)

## MVP Scope Boundary

MeasurePOS v1.0 is scoped to the operational core needed for a pilot hardware store:

- Product management: products, categories, SKUs/barcodes, units, conversions, bundles, active/inactive status, and reorder metadata.
- POS cash sales: searchable catalog, measured quantities, unit conversions, bundles, cash checkout, receipts, and invoice numbering.
- Inventory control: base-unit stock ledger, purchases, adjustments, damage/return movements, no-negative-stock enforcement, and movement history.
- Purchase management: supplier capture, purchase entry, base-unit conversion, cost tracking, and paid/pending status.
- Reports: daily sales, inventory/stock value, low/out-of-stock, and price override audit reports with filters and print/export-ready templates.
- Auth/RBAC: admin, manager, and cashier roles with route-level permission checks and sensitive-action audit logging.
- Offline POS queue/sync: cached POS shell/catalog, queued offline cash sales, reconnect sync, conflict detection, and admin resolution queue.

The following items are explicitly out of scope for v1.0 and should not block pilot readiness:

- E-commerce storefront or online ordering.
- External accounting integration.
- Payroll, attendance, commissions, or staff scheduling.
- Loyalty, CRM marketing, SMS campaigns, or customer segmentation.
- Multi-currency pricing or exchange-rate handling.
- Full multi-language product/UI support beyond copy that can be localized later.
- Advanced branch operations, inter-branch stock transfers, and consolidated branch analytics.

MVP is considered done when these gates pass:

- Inventory accuracy gate: every sale, purchase, adjustment, void, bundle deduction, and sync resolution writes an auditable inventory movement in base units, and critical inventory tests pass.
- Override audit gate: every price or quantity override stores original value, final value, actor, role, timestamp, reason where required, and appears in the override audit report.
- Offline sync gate: offline sales can be queued and synced idempotently, oversell/conflict cases are surfaced to admins, and all conflict resolutions are audit logged.
- Pilot readiness gate: admin/manager/cashier demo users can complete core flows on staging, daily backup/logging basics are configured, and a pilot shop can run a parallel-day trial.

## MVVC Mapping

- **Model**: Eloquent models + migration schema.
- **View**: Blade pages/components with Tailwind.
- **ViewController** (practical interpretation of "VC"): HTTP controllers and form requests.
- **Core/Domain**: kernel service contracts and implementations for business logic.

## Next Steps (linked to workspace docs)

Use the root-level docs as your source of truth and implement iteratively:

- `../implementation-todo.md` for sequence and acceptance tasks.
- `../prd.md` for domain rules and workflows.
- `../tech-stack.md` for stack alignment decisions.

Recommended immediate next work:

1. Replace placeholder service methods with transactional use-cases.
2. Split `payload/meta` JSON fields into normalized line-item tables.
3. Add policies/permissions for roles and audit actor attribution.
4. Implement offline sync conflict handling and versioning.
5. Add feature tests per module routes and validation contracts.
