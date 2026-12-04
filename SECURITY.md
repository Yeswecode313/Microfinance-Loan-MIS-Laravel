# Security Policy

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 0.1.x   | :white_check_mark: |
| < 0.1   | :x:                |

This is a demonstration and evaluation build of a microfinance management
system. It is not yet production-hardened: MySQL verification, branch
isolation hardening and repayment-reversal integrity work are in progress
(see `BUILD_REPORT.md` and `docs/roadmap.md`).

## Reporting a Vulnerability

If you find a security vulnerability, please report it privately — do not
open a public issue.

- Email: **tushar583258@gmail.com** with the subject
  `[SECURITY] Microfinance Loan MIS`
- Include: a description of the issue, steps to reproduce, the affected
  version/commit, and the impact you believe it has.

We will acknowledge your report within 3 business days and keep you updated
while we investigate. Please do not disclose the issue publicly until a fix
is available and we have agreed a disclosure date. Responsible disclosure
is appreciated and credited in the release notes.

## Scope of This Policy

This policy covers the code in this repository only. It does not cover any
deployment of the application, its hosting environment, or third-party
services it connects to.

## Security Expectations for Deployments

Anyone deploying this application must:

- Run it over HTTPS and behind authentication; never expose the demo login
  (`admin@mis.demo` / `password`) on a network — change or disable the
  demonstration accounts before any real use, and never seed demonstration
  data in production (the seeder refuses to run when `APP_ENV=production`).
- Use a strong `APP_KEY` and keep `.env` out of version control.
- Use MySQL 8 (or another supported database) with least-privilege
  credentials; the default SQLite setup is for local evaluation only.
- Keep PHP, Laravel and all dependencies up to date; run
  `composer audit` regularly.
- Restrict who can create users, branches and head-office reports — the
  role-based access control in this application is the primary enforcement
  point for branch isolation.

## Data Protection

Member data in this application includes names, contact details, national
ID references and KYC documents. Deployments must comply with applicable
data-protection law (in Bangladesh, the Cyber Security Act 2023 and any
MRA/PKSF data-handling requirements). KYC document uploads must be stored
outside the public web root with access control, and access must be logged.

## Secrets

No real credentials, keys or tokens are committed to this repository.
The `.env.example` file contains only placeholder values. If you believe a
secret has been committed by mistake, report it as a vulnerability above.
