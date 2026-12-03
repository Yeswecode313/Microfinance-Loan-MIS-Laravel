# Microfinance Loan Management / MIS System

> 🚧 **WORK IN PROGRESS — SKELETON ONLY**
>
> This repository is an early skeleton. The application is **not finished and not runnable yet** — no working loan flow exists in this commit. The README, data model, product rules and roadmap below describe what is being built. Nothing here should be read as a completed product.

A loan management and Management Information System (MIS) for microfinance NGOs — designed around the way Bangladeshi MFIs actually work: branches, centres, members, loans, savings, collections, and MRA / PKSF-style reporting.

## 🎯 Vision

Give a small or mid-size NGO a single, auditable system of record for its microfinance operation:

- **Members & KYC** — member registration with KYC details, one member across centres
- **Loan products** — configurable products, flat-rate and declining-balance interest
- **Loan lifecycle** — application → approval → disbursement → repayment schedule → collections → arrears → closure
- **Savings / DPS** — member savings accounts and deposit pension schemes
- **Collections** — field collection with printable collection sheets
- **Double-entry ledger** — every financial event posts balanced ledger entries
- **Reports** — Portfolio at Risk (PAR>30), On-Time Recovery (OTR), outstanding, disbursement and collection reports, exportable to CSV / Excel / PDF
- **Admin, RBAC & audit log** — role-based access control and a full audit trail of who did what

## 🛠️ Tech Stack

- **PHP 8.3** + **Laravel 12**
- **MySQL 8** (or MariaDB)
- **Blade + Tailwind CSS**
- **Eloquent ORM** — migrations and seeders for everything
- **Pest / PHPUnit** — tests for schedule, interest and arrears math
- **Docker Compose** — one-command local environment
- **GitHub Actions** — CI on every push

## 🗺️ Data Model

See [docs/er-diagram.md](docs/er-diagram.md) for the entity-relationship diagram (Mermaid) and the table list.

## 📋 Product Rules

See [docs/product-rules.md](docs/product-rules.md) — loan products, lifecycle states, interest methods, savings rules, ledger rules, reporting definitions.

## 🗓️ Roadmap

See [docs/roadmap.md](docs/roadmap.md) — phased plan from skeleton → MVP → full system.

## 🧪 Demo Data

- All demo data is **clearly fake** — synthetic names, NIDs and phone numbers, labelled as demo data.
- Never use real member data in this repository.
- Seed plan: 3 branches, 10–12 centres, 300–500 members, 500–800 loans, 12 months of collections.

## 📄 License

MIT — see `LICENSE` when added.
