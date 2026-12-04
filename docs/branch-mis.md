# Branch MIS & Head-Office Reporting System

A first-class module of the Microfinance Loan MIS — same application, same
database, same authentication. It turns each branch's daily activity into a
consolidated head-office view: what was disbursed, what was collected, how
savings moved, how many members joined, and how each branch is performing
against its monthly targets.

## What it answers

- **Daily consolidation** — for any date, one row per branch: loans disbursed
  (count + amount), repayments collected (count + amount), savings deposits
  and withdrawals, new members admitted, active loans, total outstanding.
- **Monthly consolidation** — the same figures for a whole `YYYY-MM` period
  for one branch.
- **Target vs achievement** — monthly targets per branch (disbursement,
  collection, new members, savings) compared with actuals, with an
  achievement percentage per metric. A missing target reports 0% achievement.
- **Field-officer performance** — per collector (`collected_by`) for a branch
  and period: collection sheets handled, repayments recorded, amount
  collected, on-time percentage.
- **Head-office summary** — totals across all branches for a period, plus one
  row per branch.

## Data model

- `branch_targets` — one row per branch per `YYYY-MM` period:
  `target_disbursement`, `target_collection`, `target_new_members`,
  `target_savings`, `created_by`. Unique on `(branch_id, period)`.
- All other figures are **computed from the source records** (loans,
  repayments, savings transactions, members) — never stored twice — so a
  consolidation can never disagree with the underlying records.

## Key flows

1. **Set a target** — Admin or branch manager: Head Office → Branch Targets
   → New target. Pick the branch, the period (`YYYY-MM`) and the four
   target figures.
2. **Daily review** — Head Office dashboard: pick a date to see that day's
   consolidation for every branch; pick a period to see target vs
   achievement and officer performance.
3. **Branch report** — Head Office → a branch: monthly detail for the period
   plus the target table for that branch.
4. **Consolidated report** — Head Office → Consolidated Report: all-branch
   summary for a period, exportable to **CSV, Excel and PDF** for management
   review and programme reporting.

## Implementation notes

- `App\Services\BranchReportService` — `dailyConsolidation()`,
  `monthlyConsolidation()`, `targetVsAchievement()`,
  `officerPerformance()`, `headOfficeSummary()`. All money is decimal
  strings handled with bcmath (scale 2).
- `App\Http\Controllers\HeadOfficeController` — dashboard, branch report,
  consolidated report (+ exports via `ReportService` exporters).
- `App\Http\Controllers\BranchTargetController` — target CRUD (admin and
  branch manager only; branch managers are scoped to their own branch).
- Routes: `GET /head-office`, `GET /head-office/branch/{branch}`,
  `GET /head-office/consolidated` (+ `?format=csv|xlsx|pdf`),
  `resource branch-targets`.
- On-time rule (shared with `ReportService::otr`): repayment-to-instalment
  attribution is not stored, so a repayment counts as on time when its
  payment date is on or before the latest instalment due date for that loan
  in the period.
- Active loans and outstanding are point-in-time figures (as of now); the
  other consolidation figures are movements inside the selected range.
- Covered by tests: `tests/Unit/BranchReportServiceTest.php` (consolidation
  totals, target vs achievement percentages, officer performance) and
  `tests/Feature/HeadOfficeTest.php` (dashboard, consolidated export, branch
  report page).
