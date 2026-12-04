# Roadmap

## Phase 0 — Skeleton (this commit)

- [x] Repository structure, README, data model (ER diagram), product rules
- [x] `composer.json` skeleton (PHP 8.3, Laravel 12), `.gitignore`, CI skeleton
- [ ] Laravel application scaffold (`laravel new`, base layout, auth)

## Phase 1 — MVP (days 1–7)

- Authentication + role-based access control (admin, branch_manager, field_officer, auditor, viewer)
- Branches, centres and members (CRUD + KYC fields)
- Loan products (flat vs declining balance)
- Loan application → approval → disbursement, with schedule generation
- Repayment collection + collection sheets + receipts
- Outstanding report (per loan / member / centre / branch)

## Phase 2 — Core completeness (days 8–14)

- Savings accounts + DPS, deposits and withdrawals
- Double-entry ledger posting for every financial event
- PAR>30 and OTR reports
- Audit log on all financial mutations
- CSV / Excel / PDF exports
- Tests for schedule, interest and arrears math (Pest/PHPUnit)
- Demo data seeder (3 branches, 10–12 centres, 300–500 members, 500–800 loans, 12 months of collections) — synthetic sample data, clearly labelled as a demonstration dataset
- Screenshots + demo login in the README

## Phase 3 — Hardening (after Phase 2)

- Live demo deployment
- Backup and restore runbook
- MRA / PKSF report formats
- Performance pass on the outstanding and PAR reports
