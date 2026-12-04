<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Single-record member view and member search.
 *
 * A field officer sees only members of their own branch; other roles
 * see all branches. Search matches member number, full name, phone
 * and NID number.
 */
class MemberProfileService
{
    /**
     * Full member record: member + group + centre + branch, KYC
     * documents, savings accounts with recent transactions, loans
     * with schedules and repayments, and portfolio totals.
     */
    public function profile(Member $member): array
    {
        $member->loadMissing([
            'group',
            'centre.branch',
            'kycDocuments',
            'savingsAccounts.transactions',
            'loans.schedules',
            'loans.repayments',
        ]);

        $totalBorrowed = '0.00';
        $totalRepaid = '0.00';
        $totalOutstanding = '0.00';

        foreach ($member->loans as $loan) {
            if (in_array($loan->status, ['disbursed', 'active', 'arrears', 'closed', 'written_off'], true)) {
                $totalBorrowed = bcadd($totalBorrowed, (string) $loan->principal, 2);
            }

            $totalOutstanding = bcadd(
                $totalOutstanding,
                bcadd((string) $loan->outstanding_principal, (string) $loan->outstanding_interest, 2),
                2
            );

            foreach ($loan->repayments as $repayment) {
                if ($repayment->reversed_at === null && $repayment->reversal_of_id === null) {
                    $totalRepaid = bcadd($totalRepaid, (string) $repayment->amount, 2);
                }
            }
        }

        $totalSavings = '0.00';
        $dpsBalance = '0.00';
        $savingsAccounts = [];

        foreach ($member->savingsAccounts as $account) {
            $totalSavings = bcadd($totalSavings, (string) $account->balance, 2);

            if ($account->account_type === 'dps') {
                $dpsBalance = bcadd($dpsBalance, (string) $account->balance, 2);
            }

            $savingsAccounts[] = [
                'account' => $account,
                'recent_transactions' => $account->transactions()
                    ->orderByDesc('txn_date')
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get(),
            ];
        }

        $loans = [];

        foreach ($member->loans as $loan) {
            $loans[] = [
                'loan' => $loan,
                'schedules' => $loan->schedules,
                'repayments' => $loan->repayments,
            ];
        }

        return [
            'member' => $member,
            'group' => $member->group,
            'centre' => $member->centre,
            'branch' => $member->centre?->branch,
            'kyc_documents' => $member->kycDocuments,
            'savings_accounts' => $savingsAccounts,
            'loans' => $loans,
            'totals' => [
                'total_borrowed' => $totalBorrowed,
                'total_repaid' => $totalRepaid,
                'total_outstanding' => $totalOutstanding,
                'total_savings' => $totalSavings,
                'dps_balance' => $dpsBalance,
            ],
            // Flat aliases of the same totals for callers that read
            // them without nesting.
            'total_borrowed' => $totalBorrowed,
            'total_repaid' => $totalRepaid,
            'total_outstanding' => $totalOutstanding,
            'total_savings' => $totalSavings,
            'total_savings_balance' => $totalSavings,
            'dps_balance' => $dpsBalance,
        ];
    }

    /**
     * Search members by member number, full name, phone or NID
     * number. Field officers are restricted to their own branch.
     * An empty query returns no results.
     */
    public function search(string $q, User $user): Collection
    {
        $q = trim($q);

        if ($q === '') {
            return new Collection();
        }

        $query = Member::query()
            ->with(['centre.branch', 'group'])
            ->where(function ($query) use ($q): void {
                $query->where('member_no', 'like', '%'.$q.'%')
                    ->orWhere('full_name', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%')
                    ->orWhere('nid_no', 'like', '%'.$q.'%');
            });

        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            $query->whereHas('centre', fn ($centre) => $centre->where('branch_id', $user->branch_id));
        }

        return $query->orderBy('full_name')->limit(50)->get();
    }
}
