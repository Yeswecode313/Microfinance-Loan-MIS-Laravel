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
- Every repayment's split across instalments is stored in **`repayment_allocations`** — one row per instalment settled (`repayment_id`, `loan_schedule_id`, `principal_amount`, `interest_amount`), written in the same transaction as the repayment itself. A reversal restores exactly the instalments recorded there; it never guesses from the newest paid instalments.
- Every repayment issues a receipt number; receipt numbers are unique and sequential per branch.
- A collection sheet moves `draft → final → posted`. Once posted, its repayments cannot be edited — corrections go through a reversal entry.

## Savings / DPS

- Members may hold a general savings account and/or a DPS (deposit pension scheme) account.
- Deposits and withdrawals are recorded as transactions with a running balance.
- Savings balances are never negative; a withdrawal larger than the balance is rejected.

## Double-entry ledger

- Every financial event posts balanced debit/credit entries: disbursement, repayment, savings deposit, savings withdrawal, interest accrual, write-off.
- The ledger is append-only. Mistakes are fixed with reversing entries, never by editing or deleting rows.
- **Posting rules** (each entry is one balanced row: debit account / credit account, one amount):
  - Disbursement: Dr 1101 Loans Receivable / Cr 1001 Cash (principal).
  - Interest accrual at disbursement: Dr 1102 Interest Receivable / Cr 4001 Interest Income (full schedule interest). Interest is recognised in full at disbursement and carried as a receivable until collected, so 1102 always equals the loans' outstanding interest.
  - Repayment: Dr 1001 Cash / Cr 1101 Loans Receivable (principal part) and Dr 1001 Cash / Cr 1102 Interest Receivable (interest part) — two rows sharing one reference; interest is settled before principal.
  - Savings deposit: Dr 1001 Cash / Cr 2001 Member Savings Liability (2002 for DPS). Withdrawal is the reverse. DPS interest: Dr 5002 Interest Expense / Cr 2002 DPS Liability.
  - Write-off: Dr 5001 Write-off Expense / Cr 1101 (outstanding principal) and Dr 5001 / Cr 1102 (outstanding interest), two rows sharing one reference.
  - Opening balance (sample data only): Dr 1001 Cash / Cr 3001 Capital Fund.
- **Reconciliation invariants** (checked by the seed verification): Loans Receivable (1101) net = outstanding principal of active + arrears loans; Interest Receivable (1102) net = outstanding interest of active + arrears loans; no savings account ever goes negative.

## Reporting definitions

- **PAR>30 (Portfolio at Risk over 30 days):** outstanding balance of loans with any instalment overdue by more than 30 days, divided by total outstanding portfolio.
- **OTR (On-Time Recovery):** amount collected on time in a period, divided by amount due in that period. On time is measured **per instalment**: an amount allocated to an instalment (see `repayment_allocations`) counts as on time only when the repayment's payment date is on or before that instalment's own due date — a payment late against its own instalment is late even when it falls inside the period, and a payment made before the period counts when it was on time for its instalment. On-time collection for one instalment is capped at its total due. Reversed repayments and reversal entries are excluded.
- **Outstanding report:** per loan, per member, per centre, per branch — principal and interest outstanding.
- Reports are exportable to CSV, Excel and PDF.

## Access control

- Roles: `admin`, `branch_manager`, `field_officer`, `auditor`, `viewer`.
- A field officer sees only their own branch's centres and members.
- Every create, update, delete and approval writes an `AUDIT_LOG` row with the acting user, the action, and old/new values.
