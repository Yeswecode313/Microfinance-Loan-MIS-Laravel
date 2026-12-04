# Architecture

## Overview

A Laravel 12 (PHP 8.3) microfinance loan management and MIS application
for NGO operations in Bangladesh. One application holds three modules:

1. **Core MIS** — members, loan products, loans, schedules, repayments,
   savings, collections, ledger, reports.
2. **Branch MIS & Head-Office Reporting** — branch consolidation, targets
   vs achievement, consolidated exports.
3. **Member, Group & Savings Management** — admission, samity/centre
   structure, savings ledger, KYC, searchable member profiles.

## Layers

| Layer | Location | Responsibility |
| --- | --- | --- |
| Routes | `routes/web.php` | URL → controller mapping, `auth` middleware group. Head-office routes are additionally restricted by role (see Branch isolation). |
| Controllers | `app/Http/Controllers/` | HTTP only: validate input (FormRequests), call services, return views/redirects. No business rules live here. |
| FormRequests | `app/Http/Requests/` | Validation and branch-ownership checks on submitted IDs (centre, member, branch). |
| Services | `app/Services/` | Business logic: `LoanService`, `RepaymentService`, `SavingsService`, `LedgerService`, `ScheduleService`, `ReportService`, `BranchReportService`. All money maths uses BCMath decimal strings, never floats. |
| Models | `app/Models/` | Eloquent models with relationships; loan-product interest terms are snapshotted onto the loan at creation. |
| Policies | `app/Policies/` | Role-based authorisation (admin, head office, branch manager, field officer, viewer, auditor). |
| Support | `app/Support/BranchScope.php` | Branch-scoping helpers for queries and dropdowns. |
| Views | `resources/views/` | Blade templates (Tailwind). Assets are built with Vite (`resources/css/app.css`, `resources/js/app.js`). |

## Database

- 21 migrations. SQLite for local evaluation and CI; MySQL 8 for
  production deployments (CI runs the full suite against both).
- Key tables: `branches`, `centres`, `groups`, `members`, `kyc_documents`,
  `loan_products`, `loans`, `loan_schedules`, `repayments`,
  `repayment_allocations`, `savings_accounts`, `savings_transactions`,
  `collection_sheets`, `ledger_entries`, `branch_targets`, `audit_logs`,
  `users`, `roles`.
- `repayment_allocations` records exactly how each repayment was split
  across instalments (principal vs interest), so a reversal restores the
  exact original allocation instead of guessing from the newest instalment.

## Branch Isolation

- Every user belongs to one branch (head-office users are exempt).
- Queries for members, loans, savings, collections and reports are scoped
  to the user's authorised branch; head-office pages (`/head-office/*`)
  require a head-office role.
- Create endpoints validate that submitted `centre_id` / `member_id` /
  `branch_id` values belong to the user's branch — a caller cannot create
  a member or a loan in another branch by submitting a foreign ID.
- Negative authorisation tests cover every role against every
  head-office and report endpoint.

## RBAC

Roles: `admin`, `head_office`, `branch_manager`, `field_officer`,
`viewer`, `auditor`. Field officers see only their own branch's members;
viewers and auditors are read-only; only admins manage users and roles.
Policies are enforced in controllers via `$this->authorize()`.

## Ledger

Double-entry ledger (`LedgerService`):

- `post()` rejects zero/negative amounts and requires debit ≠ credit.
- Every financial event (disbursement, repayment, savings deposit/
  withdrawal, interest) posts balanced debit/credit entries.
- Corrections are reversal entries, never edits — `reverse()` creates a
  reversing entry, and the same original entry cannot be reversed twice
  (enforced by a unique constraint on the reversal reference).
- Interest is recognised in full at disbursement (Debit Interest
  Receivable / Credit Interest Income). This is a documented accounting
  choice, not an oversight; an MFI deploying this should confirm it
  against its own accrual policy.

## Repayment Lifecycle

1. A collection sheet is created for a centre and finalised.
2. Repayments are recorded against the sheet; `RepaymentService`
   allocates each payment across instalments (oldest due first) and
   stores the allocation rows.
3. The loan row and the affected schedule rows are locked
   (`lockForUpdate`) inside the transaction before balances are
   re-read, so concurrent repayments cannot double-count.
4. Reversal restores the exact stored allocations and posts a reversing
   ledger entry.

## Schedules

`ScheduleService` generates flat and declining-balance schedules with
BCMath: monthly interest, final-instalment rounding adjustment,
zero-interest handling, end-of-month safe date arithmetic
(`addMonthsNoOverflow`), and interest terms frozen at loan creation.
The declining-balance EMI formula is documented in
`docs/product-rules.md`.

## Reports

- PAR>30, on-time recovery (OTR), outstanding, disbursement and
  collection reports in `ReportService` / `BranchReportService`.
- OTR is calculated per instalment against its actual due date from the
  stored allocations.
- Exports: CSV (PAR>30), XLSX (outstanding), PDF (consolidated
  head-office report).

## Audit Logging

Significant actions (user management, loan approval/disbursement/
write-off, repayment reversal, KYC changes) write to `audit_logs` with
the acting user, the affected record and the change.

## Scheduling

`app/Console/Commands/RefreshArrears.php` refreshes arrears figures;
intended to run daily via the scheduler.

## Dependencies

- Laravel 12, Pest 3.8 / PHPUnit, PhpSpreadsheet (XLSX), DomPDF (PDF),
  Tailwind CSS (via Vite build), MySQL 8 / SQLite.
- Tests: 61 tests (unit + feature), run in CI on SQLite and on MySQL 8.
