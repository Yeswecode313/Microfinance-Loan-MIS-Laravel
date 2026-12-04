# Member, Group & Savings Management System

A first-class module of the Microfinance Loan MIS — same application, same
database, same authentication. It manages the people side of a microfinance
operation: groups (samity), member admission, member documents and KYC, and
savings accounts — with a single member profile that links everything about
a member in one record for branch staff.

## Structure

- **Branch → Centre → Group (samity) → Member.** A centre belongs to a
  branch and meets on a set day/time. A group belongs to a centre and is led
  by a member (the group leader). A member belongs to a centre and,
  optionally, to a group within that centre.
- **Member admission** — create a member (member number, full name, NID
  number, phone, address, date of birth, guardian), attach KYC documents,
  and optionally open a general savings account in the same flow.
- **KYC documents** — document type (NID, photo, utility bill, …),
  reference, verification date. Documents are recorded as metadata; an
  optional file upload is stored under `storage/app/kyc/` when provided.
- **Savings accounts** — a member may hold a general savings account and/or
  a DPS (deposit pension scheme) account. Deposits and withdrawals are
  recorded as transactions with a running balance; balances are never
  negative — a withdrawal larger than the balance is rejected. Every
  savings movement posts balanced double-entry ledger entries.

## The member profile (one record)

`Members → a member → Profile` shows everything about that member in one
place:

- Member details, group, centre and branch
- KYC documents and verification status
- Savings accounts with recent transactions, total savings balance and DPS
  balance
- Loans with their repayment schedules and repayment history
- Totals: total borrowed, total repaid, total outstanding

## Search

`Members → Search` matches member number, full name, phone or NID number.
A field officer's search is restricted to members of their own branch;
other roles search across all branches.

## Data model

- `groups` — `centre_id`, `name`, `code` (unique), `leader_member_id`
  (nullable), `meeting_day`, `meeting_time`, `status`.
- `members` — `centre_id`, `group_id` (nullable), `member_no` (unique),
  `full_name`, `nid_no`, `phone`, `address`, `date_of_birth`,
  `guardian_name`, `status`.
- `kyc_documents` — `member_id`, `doc_type`, `doc_ref`, `file_path`
  (nullable), `verified_at` (nullable).
- `savings_accounts` / `savings_transactions` — see the core MIS
  (double-entry ledger posting is covered in `docs/product-rules.md`).

## Implementation notes

- `App\Services\MemberProfileService` — `profile()` (aggregation) and
  `search()` (matching + branch scoping).
- `App\Http\Controllers\MemberController` — member CRUD plus `search` and
  `profile`; `GroupController` — group CRUD;
  `App\Http\Controllers\KycDocumentController` — KYC documents nested under
  members; `SavingsAccountController` — deposit / withdraw.
- Routes: `resource members` (+ `GET members/search`,
  `GET members/{member}/profile`), `resource groups`,
  `POST members/{member}/kyc-documents`,
  `POST savings-accounts/{account}/deposit|withdraw`.
- Covered by tests: `tests/Unit/MemberProfileServiceTest.php` (aggregation
  totals, search matching, branch scoping) and
  `tests/Feature/MemberProfileTest.php` (search page, profile page).
- All seeded member data is synthetic sample data for demonstration.
