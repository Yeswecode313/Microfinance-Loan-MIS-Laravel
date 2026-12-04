@extends('layouts.app')
@section('title', 'Member Profile')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Member Profile</h1>
    <a href="{{ route('members.show', $member) }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back to Member</a>
</div>

@php $profile = $profile ?? []; $totals = $profile['totals'] ?? []; @endphp
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    @include('partials.stat-card', ['title' => 'Total Borrowed', 'value' => 'BDT ' . number_format($totals['total_borrowed'] ?? 0, 2), 'subtitle' => 'All loans'])
    @include('partials.stat-card', ['title' => 'Total Repaid', 'value' => 'BDT ' . number_format($totals['total_repaid'] ?? 0, 2), 'subtitle' => 'All repayments'])
    @include('partials.stat-card', ['title' => 'Total Outstanding', 'value' => 'BDT ' . number_format($totals['total_outstanding'] ?? 0, 2), 'subtitle' => 'Principal + interest'])
    @include('partials.stat-card', ['title' => 'Total Savings', 'value' => 'BDT ' . number_format($totals['total_savings'] ?? 0, 2), 'subtitle' => 'General + DPS balance'])
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">{{ $member->full_name }} ({{ $member->member_no }})</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Centre</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->centre->name ?? '' }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Group</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->group->name ?? 'Not assigned' }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Branch</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->centre->branch->name ?? '' }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">NID No</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->nid_no }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Phone</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->phone }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Date of Birth</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->date_of_birth }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Guardian</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->guardian_name }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Address</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->address }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Status</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">@include('partials.status-badge', ['status' => $member->status])</dd></div>
        </dl>
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">KYC Documents</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        @forelse($profile['kyc_documents'] ?? $member->kycDocuments ?? [] as $doc)
            <div class="py-2 flex justify-between border-b border-gray-100 last:border-0"><span class="text-sm">{{ $doc->doc_type }} &mdash; {{ $doc->doc_ref }}</span><span class="text-sm text-gray-500">{{ $doc->verified_at ? 'Verified ' . $doc->verified_at : 'Not verified' }}</span></div>
        @empty
            <p class="text-sm text-gray-500">No KYC documents recorded.</p>
        @endforelse
    </div>
</div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Savings Accounts</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($profile['savings_accounts'] ?? $member->savingsAccounts ?? [] as $account)
                    @php $acct = $account['account'] ?? $account; @endphp
                    <tr><td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('savings-accounts.show', $acct) }}" class="hover:underline" style="color: #1e3a5f;">{{ $acct->account_no }}</a></td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ ucfirst($acct->account_type) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($acct->balance, 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $acct->status])</td></tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-4 text-sm text-gray-500 text-center">No savings accounts.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Loans &amp; Repayment History</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loan No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($profile['loans'] ?? $member->loans ?? [] as $loan)
                    @php $ln = $loan['loan'] ?? $loan; @endphp
                    <tr><td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('loans.show', $ln) }}" class="hover:underline" style="color: #1e3a5f;">{{ $ln->loan_no }}</a></td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $ln->product->name ?? '' }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($ln->principal, 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format(($ln->outstanding_principal ?? 0) + ($ln->outstanding_interest ?? 0), 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $ln->status])</td></tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-4 text-sm text-gray-500 text-center">No loans for this member.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
