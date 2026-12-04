# Roadmap

## Phase 0 — Skeleton — done

- [x] Repository structure, README, data model (ER diagram), product rules
- [x] `composer.json` (PHP 8.3, Laravel 12), `.gitignore`, CI workflow
- [x] Laravel application scaffold (base layout, auth)

## Phase 1 — MVP — done

- [x] Authentication + role-based access control (admin, branch_manager, field_officer, auditor, viewer)
- [x] Branches, centres and members (CRUD + KYC fields)
- [x] Loan products (flat vs declining balance)
- [x] Loan application → approval → disbursement, with schedule generation
- [x] Repayment collection + collection sheets + receipts
- [x] Outstanding report (per loan / member / centre / branch)

## Phase 2 — Core completeness — done

- [x] Savings accounts + DPS, deposits and withdrawals
- [x] Double-entry ledger posting for every financial event
- [x] PAR>30 and OTR reports
- [x] Audit log on all financial mutations
- [x] CSV / Excel / PDF exports
- [x] Tests for schedule, interest and arrears math (Pest/PHPUnit) — 61 tests passing
- [x] Demo data seeder (3 branches, 11 centres, 400 members, 600 loans, 12 months of collections) — synthetic sample data, clearly labelled as a demonstration dataset
- [x] Branch MIS & Head-Office Reporting module (consolidation, targets, officer performance)
- [x] Member, Group & Savings Management module (admission, savings ledger, member profile)

## Phase 3 — Hardening — outstanding

- [ ] MySQL 8 integration testing (test suite against MySQL, plus a MySQL job in CI)
- [ ] Screenshots + demo login in the README
- [ ] Live demo deployment
- [ ] Backup and restore runbook
- [ ] MRA / PKSF report formats
- [ ] Performance pass on the outstanding and PAR reports
- [ ] Security assessment (KYC upload handling, rate limiting, production seeding guard review)
