# Build Report — Microfinance Loan MIS

**Repository:** Yeswecode313/microfinance-loan-mis-laravel
**Built:** 2026-12-04 (Laravel 12.75.0, PHP 8.3.6, Pest 3.8.7)
**Status: complete and verified.** Roadmap Phase 1 (MVP) + Phase 2 (core completeness) plus the two associate modules (Branch MIS & Head-Office Reporting; Member, Group & Savings Management) are implemented in place. All 61 tests pass; migrations and seeding run clean; the HTTP smoke check passes.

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
- **UI** — Blade + Tailwind (CDN, no Vite build), navy NGO-MIS theme; dashboard shows total outstanding, PAR>30, OTR, today's collections, member/active-loan/branch counts.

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

### Test suite — 61 passed, 0 failed (351 assertions)

```
vendor/bin/pest
Tests: 61 passed (351 assertions)
```

29 Unit + 32 Feature tests across 16 files, covering: flat and declining schedule math (totals match principal + interest exactly; declining amortises to zero), frozen-rate schedule generation, arrears transitions, ledger posting/balance/reversal, receipt sequencing, savings deposit/withdrawal/over-withdrawal, branch consolidation totals, target vs achievement, officer performance, member profile aggregation, loan lifecycle end-to-end, collection-sheet posting and reversal, RBAC scoping, report figures and exports, auth flows.

Note: the work-package manifest estimated 66 cases; the files as delivered contain 61 test definitions. All 61 pass — nothing was skipped.

### Migrations and seeding — clean

```
php artisan migrate:fresh --seed
```

- 21 migrations (18 domain + cache + jobs + sessions), all run.
- Seeded sample dataset (second seed run, after the ledger fix): 3 branches, 11 centres, 28 groups, 400 members, 4 loan products, 600 loans, 8,506 schedule rows, 500 savings accounts, 2,189 savings transactions, 124 collection sheets, 1,901 repayments, 6,992 ledger entries, 15,535 audit rows, 36 branch targets, 9 users, 10 chart-of-accounts entries.
- Loan mix after seeding: 60 applied, 50 approved, 257 active, 208 arrears, 15 closed, 10 written off. (Arrears is higher than the 100 the seeder aimed for because backdated active loans with unpaid instalments past due are also flagged by the arrears refresh — correct derived behaviour. Fully repaid loans close automatically.)
- Total outstanding in the seeded data: BDT 57,967,948.35.
- Seed time: ~60 seconds (SQLite WAL + synchronous OFF for the seed only; see `DatabaseSeeder`).

### Ledger reconciliation — ties out exactly

Checked against the seeded database (all figures BDT):

| Check | Expected | Actual |
|---|---|---|
| Loans Receivable (1101) net | = outstanding principal | 45,595,022.94 = 45,595,022.94 |
| Interest Receivable (1102) net | = outstanding interest | 12,372,925.41 = 12,372,925.41 |
| Cash (1001) net | positive | +112,464,767.75 |
| Negative savings balances | 0 | 0 |
| Trial balance (debits − credits) | 0 | 0 |

(All figures measured on the current seeded database, after the ledger fix in §Integration fixes.)

### HTTP smoke check — all 200

Server started with `php artisan serve` against the seeded SQLite database; signed in as the demonstration admin (`admin@mis.demo` / `password`):

| Request | Result |
|---|---|
| GET /login | 200 |
| POST /login | 302 → /dashboard |
| GET /dashboard | 200 (shows Total Outstanding, PAR > 30 at 41.95%, On-Time Recovery, Today's Collections) |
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
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Sign in with `admin@mis.demo` / `password`. Daily arrears refresh: `php artisan loans:refresh-arrears` (scheduled daily in `routes/console.php`).

Production database is MySQL 8: set `DB_CONNECTION=mysql` plus host/port/database/username/password in `.env`, then `php artisan migrate --seed`.

### Environment setup on this VM

The VM had no PHP or Composer. They were installed from the Ubuntu 24.04 archive (PHP 8.3.6 + extensions cli, common, mbstring, xml, curl, zip, sqlite3, intl, bcmath, gd; Composer 2.11.3). The VM restores wipe system-installed packages while the home directory survives, so after a restart the reinstall is needed again. The reliable path used here (the apt mirror is very slow, ~50 kB/s, and a system apt process holds the lock at boot — do not kill it):

```bash
# .deb files for php8.3-* are already in /var/cache/apt/archives from the first install.
# Download the small missing library .debs directly (fast) and install everything with dpkg:
cd /tmp
curl -sSL -O http://archive.ubuntu.com/ubuntu/pool/main/libo/libonig/libonig5_6.9.9-1build1_amd64.deb
curl -sSL -O http://archive.ubuntu.com/ubuntu/pool/main/i/icu/libicu74_74.2-1ubuntu3_amd64.deb
curl -sSL -O http://archive.ubuntu.com/ubuntu/pool/main/c/curl/libcurl4t64_8.5.0-2ubuntu10_amd64.deb
curl -sSL -O http://archive.ubuntu.com/ubuntu/pool/main/r/readline/libreadline8t64_8.2-4build1_amd64.deb
curl -sSL -O http://archive.ubuntu.com/ubuntu/pool/main/libs/libsodium/libsodium23_1.0.18-1build2_amd64.deb
curl -sSL -O "http://archive.ubuntu.com/ubuntu/pool/main/a/argon2/libargon2-1_0~20190702+dfsg-4build1_amd64.deb"
curl -sSL -O "http://archive.ubuntu.com/ubuntu/pool/main/n/ncurses/libtinfo6_6.4+20240113-1ubuntu2_amd64.deb"
sudo dpkg -i /tmp/lib*.deb /var/cache/apt/archives/php-common_*.deb \
  /var/cache/apt/archives/libgd3_*.deb /var/cache/apt/archives/libzip4t64_*.deb \
  /var/cache/apt/archives/php8.3-*.deb
php -v   # PHP 8.3.6
# Composer (official installer):
curl -sSL https://getcomposer.org/installer -o /tmp/composer-setup.php
php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
composer --version   # Composer 2.11.3
```

`vendor/` (90 MB) survives a VM restore, so `composer install` is not needed again after reinstalling the binaries. The app's own dependencies (Pest 3.8.7, PhpSpreadsheet 3, DomPDF 3, Faker) are already in `vendor/` and `composer.lock`.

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

- **MySQL 8 not exercised here.** All verification ran on SQLite. The migrations, DECIMAL(15,2) money columns and bcmath arithmetic are MySQL-compatible by design, but run the test suite against MySQL before first production use.
- **No Docker Compose file.** Local setup is Composer + PHP + SQLite/MySQL as above.
- **Interest is recognised in full at disbursement.** This keeps the receivable exactly equal to outstanding interest (see the reconciliation), but it is a simpler policy than monthly accrual. If monthly accrual is required, the disbursement posting and the OTR/interest reports would need to change together.
- **OTR uses an approximation.** Repayment-to-instalment attribution is not stored, so a repayment counts as on time when its payment date is on or before the latest instalment due date for that loan in the period (documented in the services and in `docs/product-rules.md`).
- **No file upload handling for KYC documents** beyond recording the document metadata and an optional stored file path; the upload itself is a form field the UI does not yet wire up.
- **Demo login is `admin@mis.demo` / `password`.** Change or disable the demonstration users before any real deployment. The seeder refuses to run when `APP_ENV=production`.
