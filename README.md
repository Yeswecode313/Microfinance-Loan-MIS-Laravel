# Microfinance Loan Management / MIS System

[![CI](https://github.com/Yeswecode313/Microfinance-Loan-MIS-Laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/Yeswecode313/Microfinance-Loan-MIS-Laravel/actions/workflows/ci.yml) [![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

A loan management and Management Information System (MIS) for microfinance NGOs — designed around the way Bangladeshi MFIs actually work: branches, centres, members, loans, savings, collections, and MRA / PKSF-style reporting.

**Status: working application.** Roadmap Phase 1 (MVP) and Phase 2 (core completeness) are built and verified, including the two associate modules — Branch MIS & Head-Office Reporting and Member, Group & Savings Management. See [BUILD_REPORT.md](BUILD_REPORT.md) for the verification evidence (test suite, seeded data, smoke check). MySQL 8 is the production target; the test suite is verified on both SQLite and MySQL 8 in CI (run #54, both jobs green — 81 passed each).

## What it does

- **Members & KYC** — member admission with KYC records (document file upload not yet wired), groups (samity) and centres, one searchable member profile linking savings, loans and repayment history
- **Loan products** — configurable products, flat-rate and declining-balance interest; product rules are versioned, so editing a product never rewrites an already-disbursed loan's schedule
- **Loan lifecycle** — application → approval → disbursement → active → arrears (set automatically when an instalment is overdue, never by hand) → closed; write-off by admin only, with a reason in the audit log
- **Savings / DPS** — member savings accounts and deposit pension schemes; balances never go negative
- **Collections** — collection sheets per centre per date (draft → final → posted); once posted, corrections go through reversal entries; receipt numbers sequential per branch
- **Double-entry ledger** — every financial event posts balanced debit/credit entries in the same database transaction; the ledger is append-only
- **Reports** — Portfolio at Risk (PAR>30), On-Time Recovery (OTR), outstanding, disbursement and collection reports, exportable to CSV, Excel and PDF
- **Branch MIS & head-office reporting** — daily and monthly branch consolidation, target vs achievement, field-officer performance, consolidated reports for management review — see [docs/branch-mis.md](docs/branch-mis.md)
- **Member, Group & Savings Management** — admission, samity/centre management, savings ledger, KYC records, searchable member profile — see [docs/member-savings.md](docs/member-savings.md)
- **Admin, RBAC & audit log** — roles admin, branch manager, field officer, auditor, viewer; a field officer sees only their own branch; every create/update/delete/approval writes an audit log row

## Tech stack

- **PHP 8.3** + **Laravel 12**
- **SQLite** for local development and verification; **MySQL 8** is the production target (set `DB_CONNECTION=mysql` in `.env` — see below)
- **Blade + Tailwind CSS** via a Vite build (`npm ci && npm run build`)
- **Eloquent ORM** — 22 migrations, 12 seeders, 11 factories
- **Pest / PHPUnit** — 83 tests, all passing (schedule, interest and arrears math; ledger balance; RBAC and branch isolation; repayment allocations and exact reversal; per-instalment OTR; concurrency; reports; branch consolidation; member profile)
- **GitHub Actions** — CI on every push (PHP 8.3, Composer install, Node + Vite build, Pest) — two jobs: SQLite and MySQL 8

## Getting started

```bash
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000 and sign in with the demonstration account:

- **Email:** `admin@mis.demo`
- **Password:** `password`

The seeder creates 3 branches, 11 centres, 28 groups, 400 members, 600 loans, 500 savings accounts and 12 months of collections, plus 9 demonstration users (one per role). Daily arrears refresh runs via `php artisan loans:refresh-arrears` (scheduled daily).

> **Security note:** the demonstration users exist only for local evaluation. Change or disable them before any real deployment — and the seeder refuses to run when `APP_ENV=production`, so `php artisan migrate --seed` can never create demo users on a production system.

### Production database (MySQL 8)

Set in `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mis
DB_USERNAME=mis
DB_PASSWORD=...
```

Then run `php artisan migrate --seed`. Money is stored as `DECIMAL(15,2)` and computed with bcmath (scale 2), never floats; the same migrations run on MySQL 8. The MySQL path is verified in CI (`test-mysql` job, MySQL 8.0 service, full suite green). Locally, run `DB_CONNECTION=mysql vendor/bin/pest` against a local MySQL 8 before first production use.

## Screenshots

The application running locally with the seeded sample dataset (PAR>30 at 9.28%):

![Login](docs/screenshots/01-login.png)
![Dashboard](docs/screenshots/02-dashboard.png)
![Members](docs/screenshots/03-members.png)
![Member profile](docs/screenshots/04-member-profile.png)
![Loans](docs/screenshots/05-loans.png)
![Head office](docs/screenshots/06-head-office.png)
![PAR > 30 report](docs/screenshots/07-par30-report.png)

## Documentation

- [docs/er-diagram.md](docs/er-diagram.md) — entity-relationship diagram (Mermaid) and table list
- [docs/product-rules.md](docs/product-rules.md) — loan products, lifecycle states, interest methods, savings rules, ledger posting rules, reporting definitions
- [docs/roadmap.md](docs/roadmap.md) — phased plan
- [docs/branch-mis.md](docs/branch-mis.md) — Branch MIS & Head-Office Reporting System
- [docs/member-savings.md](docs/member-savings.md) — Member, Group & Savings Management System
- [BUILD_REPORT.md](BUILD_REPORT.md) — what was built, verification results, how to run it, known limitations

## Sample data

All seeded data is a synthetic **sample dataset for demonstration and evaluation** — generated names, NIDs and phone numbers, clearly labelled as sample data in the seeders. Never use real member data in this repository.

## License

Licensed under the MIT License. See `LICENSE` for details.
