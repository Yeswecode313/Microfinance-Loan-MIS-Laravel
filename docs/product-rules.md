# Product Rules

## Loan products

- Each loan product defines: interest rate, interest method (**flat** or **declining balance**), minimum and maximum term (months), minimum and maximum amount, and an active/inactive flag.
- **Flat method:** total interest = principal × rate × term; instalment = (principal + total interest) / term.
- **Declining-balance method:** interest is charged on the outstanding principal each period; instalment is computed so the loan amortises to zero by the final due date.
- A product's rules are versioned: changing a product must never rewrite the schedule of an already-disbursed loan.

## Loan lifecycle

```
applied → approved → disbursed → active → (arrears) → closed
                                              ↘ written_off (with approval)
```

- **applied:** member applies; application data is editable.
- **approved:** a supervisor approves; principal and terms are frozen at approval.
- **disbursed:** money is released; the repayment schedule is generated and locked.
- **active:** repayments are being collected on schedule.
- **arrears:** any instalment is past its due date and unpaid — set automatically, never by hand.
- **closed:** outstanding principal and interest are both zero.
- **written_off:** only by an admin, with a reason recorded in the audit log. Written-off loans stay visible in reports.

## Repayments and collections

- Repayments are collected per centre, per collection date, on a **collection sheet**.
- A repayment splits into principal part and interest part; interest is settled before principal on a partial payment.
- Every repayment issues a receipt number; receipt numbers are unique and sequential per branch.
- A collection sheet moves `draft → final → posted`. Once posted, its repayments cannot be edited — corrections go through a reversal entry.

## Savings / DPS

- Members may hold a general savings account and/or a DPS (deposit pension scheme) account.
- Deposits and withdrawals are recorded as transactions with a running balance.
- Savings balances are never negative; a withdrawal larger than the balance is rejected.

## Double-entry ledger

- Every financial event posts balanced debit/credit entries: disbursement, repayment, savings deposit, savings withdrawal, interest accrual, write-off.
- The ledger is append-only. Mistakes are fixed with reversing entries, never by editing or deleting rows.

## Reporting definitions

- **PAR>30 (Portfolio at Risk over 30 days):** outstanding balance of loans with any instalment overdue by more than 30 days, divided by total outstanding portfolio.
- **OTR (On-Time Recovery):** amount collected on or before due date in a period, divided by amount due in that period.
- **Outstanding report:** per loan, per member, per centre, per branch — principal and interest outstanding.
- Reports are exportable to CSV, Excel and PDF.

## Access control

- Roles: `admin`, `branch_manager`, `field_officer`, `auditor`, `viewer`.
- A field officer sees only their own branch's centres and members.
- Every create, update, delete and approval writes an `AUDIT_LOG` row with the acting user, the action, and old/new values.
