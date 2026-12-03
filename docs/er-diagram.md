# Entity-Relationship Diagram

```mermaid
erDiagram
    BRANCH ||--o{ CENTRE : has
    CENTRE ||--o{ MEMBER : enrols
    MEMBER ||--o{ KYC_DOCUMENT : provides
    MEMBER ||--o{ LOAN : takes
    MEMBER ||--o{ SAVINGS_ACCOUNT : holds
    LOAN_PRODUCT ||--o{ LOAN : defines
    LOAN ||--o{ LOAN_SCHEDULE : has
    LOAN ||--o{ REPAYMENT : receives
    CENTRE ||--o{ COLLECTION_SHEET : issues
    REPAYMENT }o--|| COLLECTION_SHEET : recorded_on
    SAVINGS_ACCOUNT ||--o{ SAVINGS_TRANSACTION : records
    LOAN }o--o{ LEDGER_ENTRY : posts
    REPAYMENT }o--o{ LEDGER_ENTRY : posts
    SAVINGS_TRANSACTION }o--o{ LEDGER_ENTRY : posts
    USER ||--o{ AUDIT_LOG : creates
    ROLE ||--o{ USER : assigned_to
    USER }o--o{ BRANCH : manages

    BRANCH {
        bigint id PK
        string name
        string code UK
        string address
        string phone
    }
    CENTRE {
        bigint id PK
        bigint branch_id FK
        string name
        string code UK
        string meeting_day
        string meeting_time
    }
    MEMBER {
        bigint id PK
        bigint centre_id FK
        string member_no UK
        string full_name
        string nid_no
        string phone
        string address
        date date_of_birth
        string guardian_name
        string status
    }
    KYC_DOCUMENT {
        bigint id PK
        bigint member_id FK
        string doc_type
        string doc_ref
        string file_path
        date verified_at
    }
    LOAN_PRODUCT {
        bigint id PK
        string name
        string code UK
        decimal interest_rate
        string interest_method "flat | declining"
        int min_term_months
        int max_term_months
        decimal min_amount
        decimal max_amount
        boolean active
    }
    LOAN {
        bigint id PK
        bigint member_id FK
        bigint product_id FK
        string loan_no UK
        decimal principal
        decimal interest_rate
        string interest_method
        int term_months
        date disbursement_date
        string status "applied | approved | disbursed | active | arrears | closed | written_off"
        decimal outstanding_principal
        decimal outstanding_interest
    }
    LOAN_SCHEDULE {
        bigint id PK
        bigint loan_id FK
        int installment_no
        date due_date
        decimal principal_due
        decimal interest_due
        decimal total_due
        decimal paid_amount
        string status "pending | partial | paid | overdue"
    }
    REPAYMENT {
        bigint id PK
        bigint loan_id FK
        bigint collection_sheet_id FK
        date payment_date
        decimal amount
        decimal principal_part
        decimal interest_part
        string collected_by
        string receipt_no UK
    }
    COLLECTION_SHEET {
        bigint id PK
        bigint centre_id FK
        date collection_date
        string prepared_by
        string status "draft | final | posted"
    }
    SAVINGS_ACCOUNT {
        bigint id PK
        bigint member_id FK
        string account_no UK
        string account_type "general | dps"
        decimal balance
        string status
    }
    SAVINGS_TRANSACTION {
        bigint id PK
        bigint savings_account_id FK
        date txn_date
        string txn_type "deposit | withdrawal | interest"
        decimal amount
        decimal balance_after
    }
    LEDGER_ENTRY {
        bigint id PK
        string txn_ref
        date txn_date
        bigint debit_account_id FK
        bigint credit_account_id FK
        decimal amount
        string narration
    }
    USER {
        bigint id PK
        string name
        string email UK
        string password_hash
        bigint role_id FK
    }
    ROLE {
        bigint id PK
        string name UK "admin | branch_manager | field_officer | auditor | viewer"
    }
    AUDIT_LOG {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        datetime created_at
    }
```

## Table notes

- All money fields are `DECIMAL(15,2)` — never floats.
- `LOAN.status` is the single source of truth for lifecycle state; schedule rows are derived.
- Every financial mutation (disbursement, repayment, savings transaction) must post balanced `LEDGER_ENTRY` rows in the same database transaction.
- `AUDIT_LOG` records every create/update/delete on members, loans, repayments and ledger postings.
