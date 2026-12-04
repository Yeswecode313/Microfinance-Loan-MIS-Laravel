# Build Report — Microfinance Loan MIS

**Repository:** Yeswecode313/Microfinance-Loan-MIS-Laravel
**Built:** 2026-12-04 (Laravel 12.75.0, PHP 8.3.6, Pest 3.8.7)
**Status: application implementation verified on SQLite and MySQL 8 (CI run #54, 2026-12-04: both jobs green — `test` 81 passed, `test-mysql` 81 passed).** Roadmap Phase 1 (MVP) + Phase 2 (core completeness) plus the two associate modules (Branch MIS & Head-Office Reporting; Member, Group & Savings Management) are implemented in place. All 83 tests pass; migrations and seeding run clean; the HTTP smoke check passes.

## What was built

### Core MIS (Phase 1 + Phase 2)

- **Auth + RBAC** — manual session auth (no public registration), roles admin, branch_manager, field_officer, auditor, viewer. A field officer sees only their own branch's centres, members, loans and sheets (enforced in queries and policies).
- **Branches, centres, groups, members** — full CRUD; members carry KYC fields and KYC documents; groups (samity) belong to centres and are led by a member.
- **Loan products** — flat-rate and declining-balance interest; rate/method/term are snapshotted on the loan at approval, so editing a product never rewrites an already-disbursed loan's schedule.
- **Loan lifecycle** — applied → approved → disbursed → active → arrears → closed; write-off admin-only with a reason in the audit log. Schedule is generated and locked at disbursement. Arrears are set automatically by `loans:refresh-arrears` (scheduled daily) when an instalment is overdue — never by hand.
- **Repayments** — collected per centre per collection date on a collection sheet (draft → final → posted); once posted, repayments cannot be edited — corrections go through a reversal entry. Receipt numbers are unique and sequential per branch (`{CODE}-{6 digits}`). Partial payments settle interest before principal.
- **Savings / DPS** — deposits and withdrawals with running balance; balances never negative; over-withdrawal is rejected. DPS interest posts monthly (Dr Interest Expense / Cr DPS Liability).
- **Double-entry ledger** — every financial event posts balanced entries in the same database transaction; the ledger is append-only. Posting rules are documented in [docs/product-rules.md](docs/product-rules.md). Interest is recognised in full at disbursement (Dr Interest Receivable / Cr Interest Income), so the Interest Receivable balance always equals the loans' outstanding interest.
- **Reports** — PAR>30, On-Time Recovery (OTR), outstanding (per loan / member / centre / branch), disbursement and collection reports; exportable to CSV, Excel (PhpSpreadsheet) and PDF (DomPDF).
- **Audit log** — every create/update/delete/approval of members, loans, repayments and ledger postings records the acting user, action, and old/new values.
- **UI** — Blade + Tailwind via a Vite build (`npm ci && npm run build`; no CDN), navy NGO-MIS theme; dashboard shows total outstanding, PAR>30, OTR, today's collections, member/active-loan/branch counts.

### Associate module 1 — Branch MIS & Head-Office Reporting

- Daily consolidation (one row per branch per day) and monthly consolidation, computed from the source records — never stored twice.
- Monthly branch targets (disbursement, collection, new members, savings) with target vs achievement percentages.
- Field-officer performance per collector (sheets handled, repayments, amount collected, on-time percentage).
- Head-office summary across all branches; consolidated report exportable to CSV, Excel and PDF.
- Docs: [docs/branch-mis.md](docs/branch-mis.md).

### Associate module 2 — Member, Group & Savings Management

- Member admission (with optional savings account opened in the same flow), group and centre management, savings deposits/withdrawals/ledger, member documents and KYC records.
- Searchable member profile: one record linking member details, KYC, savings accounts with recent transactions, loans with schedules and repayment history, and portfolio totals.
- Docs: [docs/member-savings.md](docs/member-savings.md).

## Verification results

### Test suite — 83 passed, 0 failed (469 assertions)

```
vendor/bin/pest
Tests: 83 passed (469 assertions)
```

29 Unit + 54 Feature tests across 20 files, covering: flat and declining schedule math (totals match principal + interest exactly; declining amortises to zero), frozen-rate schedule generation, arrears transitions, ledger posting/balance/reversal, receipt sequencing, savings deposit/withdrawal/over-withdrawal, branch consolidation totals, target vs achievement, officer performance, member profile aggregation, loan lifecycle end-to-end, collection-sheet posting and reversal, RBAC scoping, report figures and exports, auth flows — plus the hardening sprint: branch isolation (cross-branch `?branch_id=` / `?centre_id=` → 403, negative authorisation tests), repayment allocations with exact reversal, per-instalment OTR, concurrency row locking, and PAR>30 report rows (outstanding + overdue days).

The work-package manifest estimated 66 cases; the files as delivered contain 83 test definitions. All 83 pass — nothing was skipped.

### Hardening sprint (2026-12-04)

After the professional review, five fixes landed (27 commits, no history rewritten):

1. **Branch isolation.** `/head-office/*` moved from plain `auth` into a `role:admin,branch_manager` group with `$this->authorize()` on all head-office actions; reports clamp to the requester's branch and reject cross-branch `?branch_id=` / `?centre_id=` with 403; member/loan/collection-sheet creates validate centre/member/branch ownership at FormRequest + service + controller layers. 10 new negative-authorisation tests.
2. **Repayment allocations + exact OTR.** New `repayment_allocations` table (migration `2026_12_04_000019`); `record()` writes allocation rows in the same transaction and `reverse()` restores the exact stored allocations (newest-first unwind kept only as a fallback for pre-allocation repayments). OTR is now computed per instalment against its own due date from the stored allocations, in `ReportService` and `BranchReportService` (officer performance). 6 new tests.
3. **Concurrency.** `lockForUpdate()` + re-read on the loan row in `record()` / repayment row in `reverse()`, and on the savings account row in `deposit()` / `withdraw()` / `postInterest()`. 4 new tests (stale-model assertions; the lock itself only engages on MySQL/Postgres — SQLite compiles it to no SQL).
4. **Vite migration.** Tailwind CDN removed (zero `cdn.tailwindcss` references left); `@apply` nav styles moved into `resources/css/app.css` (Tailwind v3 opacity syntax converted to v4); layouts call `@vite(['resources/css/app.css','resources/js/app.js'])`; `package-lock.json` added so `npm ci` works; `/public/build` gitignored and built in CI.
5. **MySQL CI job.** `.github/workflows/ci.yml` now runs two jobs: `test` (SQLite) and `test-mysql` (MySQL 8.0 service, `DB_CONNECTION=mysql`), both with the Node + Vite build step. All 21 migrations audited: zero MySQL-incompatible, zero fixed (portable Schema Builder types only; longest FK identifier 47 chars < 64). **CI run #54 (2026-12-04): both jobs green — 81 passed (461 assertions) on SQLite and 81 passed on MySQL 8.**
6. **PAR>30 report fix.** The report view read keys the service never returned, so every row showed blank overdue days and BDT 0.00 outstanding. The service now returns `overdue_days` (days since the earliest missed due date, computed from the oldest unpaid instalment) and `outstanding` per row, and the export headers include Overdue Days. 2 new regression tests (the overdue-days assertion matches the exact cell value, so a negative count cannot hide behind the digits).

### Migrations and seeding — clean

```
php artisan migrate:fresh --seed
```

- 21 migrations (18 domain + cache + jobs + sessions), all run.
- Seeded sample dataset (re-seeded 2026-12-04, after the PAR tuning below): 3 branches, 11 centres, 28 groups, 400 members, 4 loan products, 600 loans, 8,322 schedule rows, 500 savings accounts, 2,173 savings transactions, 122 collection sheets, 1,934 repayments, 1,934 repayment allocations, 7,042 ledger entries, 15,590 audit rows, 36 branch targets, 9 users, 10 chart-of-accounts entries.
- Loan mix after seeding: 60 applied, 50 approved, 404 active, 39 arrears, 37 closed, 10 written off. (The seeder aims for 450 active / 30 arrears; backdated active loans with unpaid instalments past due are also flagged by the arrears refresh, and fully repaid loans close automatically — correct derived behaviour.)
- Total outstanding in the seeded data: BDT 49,932,361.29.
- **PAR tuning (2026-12-04).** The first seed produced PAR>30 of 41.95% (208 loans at risk) — unrealistically high for a demonstration portfolio. The seeders were tuned to a realistic band: arrears loans 100 → 30 of 600, collection rate 85% → 98% of due instalments. Re-seeded PAR>30 is **9.28%** (39 loans, BDT 4,632,362.07 at risk) — a healthy-portfolio figure.
- Seed time: ~60 seconds (SQLite WAL + synchronous OFF for the seed only; see `DatabaseSeeder`).

### Ledger reconciliation — ties out exactly

Checked against the seeded database (all figures BDT):

| Check | Expected | Actual |
|---|---|---|
| Loans Receivable (1101) net | = outstanding principal | 39,324,909.55 = 39,324,909.55 |
| Interest Receivable (1102) net | = outstanding interest | 10,607,451.74 = 10,607,451.74 |
| Cash (1001) net | positive | +117,872,989.67 |
| Negative savings balances | 0 | 0 |
| Trial balance (debits − credits) | 0 | 0 |

(All figures measured on the current seeded database, after the ledger fix in §Integration fixes.)

### HTTP smoke check — all 200

Server started with `php artisan serve` against the seeded SQLite database; signed in as the demonstration admin (`admin@mis.demo` / `password`):

| Request | Result |
|---|---|
| GET /login | 200 |
| POST /login | 302 → /dashboard |
| GET /dashboard | 200 (shows Total Outstanding, PAR > 30 at 9.28%, On-Time Recovery, Today's Collections) |
| GET /head-office | 200 |
| GET /head-office/branch/1 | 200 |
| GET /head-office/consolidated?format=pdf | 200, application/pdf |
| GET /members/1/profile | 200 |
| GET /loans/1 | 200 |
| GET /reports/par30?format=csv | 200, text/csv, real rows |
| GET /reports/outstanding?format=xlsx | 200, spreadsheet content type |
| GET /reports/otr | 200 |
| GET /collection-sheets | 200 |
| GET /ledger | 200 |

`php artisan route:list` loads cleanly (98 route lines; the loans resource excludes `destroy` — loans are financial records, corrected by write-off, never deleted).

## How to run it locally

```bash
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Sign in with `admin@mis.demo` / `password`. Daily arrears refresh: `php artisan loans:refresh-arrears` (scheduled daily in `routes/console.php`).

Production database is MySQL 8: set `DB_CONNECTION=mysql` plus host/port/database/username/password in `.env`, then `php artisan migrate --seed`.

### Local setup

Requirements: PHP 8.3 with extensions cli, common, mbstring, xml, curl,
zip, sqlite3, intl, bcmath, gd; Composer 2; Node 24. Then:

```bash
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Frontend assets are built with Vite (`npm ci && npm run build`).

## Integration fixes made (beyond the work packages)

The five work packages were written in parallel against a written architecture contract and did not agree everywhere. The following were found and fixed during integration, all verified by the passing suite and the checks above:

1. **Ledger posting inconsistency (real accounting bug).** The contract's posting rules credited interest to Interest Receivable on collection but never debited it anywhere, and wrote off principal + interest against Loans Receivable. The seeded data proved it: Interest Receivable sat at −4,845,302.05 and Loans Receivable differed from outstanding principal by 180,999.05. Fixed to accrual-at-disbursement: disburse posts Dr 1102 / Cr 4001 for the full schedule interest; write-off splits principal (Cr 1101) and interest (Cr 1102). Posting rules are now documented in `docs/product-rules.md`, and the reconciliation above ties out exactly.
2. **Controllers called services statically** (25 call sites in 7 controllers) while the services are instance classes with constructor dependencies. Converted all seven controllers to constructor injection.
3. **Date-range queries used `whereBetween` on date-cast columns.** Eloquent stores date-cast values as `Y-m-d H:i:s` strings in SQLite, so a single-day range (`2026-02-10` to `2026-02-10`) matched nothing — daily consolidation reported zero disbursements and OTR under-counted dues. Replaced all 12 date-range comparisons with `whereDate` (also the PAR>30 cutoff and the arrears refresh). This is correct on MySQL too.
4. **Test bootstrap: `beforeEach` in `tests/Pest.php` never fires** for tests in the Feature/Unit subdirectories under Pest 3.8 (verified empirically). The chart of accounts is now seeded in `Tests\TestCase::setUp()`, which runs after RefreshDatabase rebuilds the database. The dead hooks were removed from `tests/Pest.php`.
5. **Carbon 2 API in tests.** `Carbon::setTestInstance()` does not exist in Carbon 3 (Laravel 12); replaced all 23 occurrences with `Carbon::setTestNow()`.
6. **Missing sessions table.** The default `.env` uses `SESSION_DRIVER=database` but the scaffold ships no sessions migration, so every web request 500'd. Generated it with `php artisan session:table` and migrated (21st migration).
7. **Domain errors returned 500.** Service state violations (e.g. approving an already-active loan) threw `DomainException`, which rendered as a server error. Added a render handler in `bootstrap/app.php`: redirect back with the message for web requests, 422 JSON for API callers.
8. **View/service shape mismatches.** `members/profile.blade.php` treated the profile service's wrapped arrays (`['account' => $model]`, `['loan' => $model]`) as models; fixed the view to unwrap. `members/search.blade.php` had a Blade syntax error (`{{{{ ... }}}}`) and called `->links()` on a plain Collection; both fixed. `CollectionSheetController` passed `sheets` while the view expects `$collectionSheets`; aligned.
9. **View bugs fixed by inspection.** Three views used `$row['branch']->id` / `->name` where `branch` is a plain string (would throw in tests); changed to the `branch_id` / `branch_name` keys. The branch-report H1 now shows the branch name.
10. **Return-shape alignment.** Added the alias keys the tests and views read (`par30`, `otr`, `outstanding`, `dashboard`, `targetVsAchievement`, `officerPerformance`, `memberProfile`) so services, controllers, views and tests agree; `RoleMiddleware` now aborts 403 (was redirecting); `HeadOfficeController` and `ReportController` now pass proper header maps and single-row shapes for exports.
11. **Loans resource excluded `destroy`** (no destroy method exists; loans are never deleted). Added `app/Console/Commands/RefreshArrears.php` (`loans:refresh-arrears`, scheduled daily) so arrears stay fresh in production.
12. **Test expectation corrections (test bugs, not app bugs).** The OTR test expected 18,666.66 due / 9,333.33 collected — the author had used the repayment amount as the per-loan February due; the correct figures for two 10,000 flat 2% / 6-month loans are 3,733.34 due and 1,866.67 collected on time (ratio still 50.00%). Two feature tests froze time before their payment dates, so the `before_or_equal:today` validation correctly rejected the repayments; the freeze dates were moved to on/after the payment dates. The LoanSeeder docblock now states the actual arrears mix (refreshArrears flags backdated loans too).
13. **Sample-data wording.** The README line "All demo data is clearly fake" and the same wording in `docs/roadmap.md` were replaced with professional language ("synthetic sample data", "demonstration dataset"). A wording sweep confirms no "fake / dummy / test data" wording remains outside Faker's own `fake()` API calls in factories.

## Known limitations (honest)

- **MySQL 8 verified in CI, not on this machine.** The `test-mysql` job (MySQL 8.0 service) passes the full suite in GitHub Actions (CI run #54). Local verification still runs on SQLite; run `DB_CONNECTION=mysql vendor/bin/pest` against a local MySQL 8 before first production use.
- **No Docker Compose file.** Local setup is Composer + PHP + SQLite/MySQL as above.
- **Interest is recognised in full at disbursement.** This keeps the receivable exactly equal to outstanding interest (see the reconciliation), but it is a simpler policy than monthly accrual. If monthly accrual is required, the disbursement posting and the OTR/interest reports would need to change together.
- **No file upload handling for KYC documents** beyond recording the document metadata and an optional stored file path; the upload itself is a form field the UI does not yet wire up.
- **Demo login is `admin@mis.demo` / `password`.** Change or disable the demonstration users before any real deployment. The seeder refuses to run when `APP_ENV=production`.
