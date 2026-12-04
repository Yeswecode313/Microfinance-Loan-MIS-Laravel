@extends('layouts.app')
@section('title', 'Member Details')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Member Details</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('members.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center"><h2 class="text-lg font-medium">{{ $member->full_name }} ({{ $member->member_no }})</h2><a href="{{ route('members.profile', $member) }}" class="text-sm font-medium" style="color: #1e3a5f;">Full Profile &rarr;</a></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Member No</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->member_no }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Centre</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->centre->name ?? "" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Group</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->group->name ?? "Not assigned" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Branch</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->centre->branch->name ?? "" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">NID No</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->nid_no }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Phone</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->phone }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Date of Birth</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->date_of_birth }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Guardian</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->guardian_name }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Address</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $member->address }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Status</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">@include('partials.status-badge', ['status' => $member->status])</dd></div>
        </dl>
        @can('update', $member)
        <div class="mt-4 flex gap-3"><a href="{{ route('members.edit', $member) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Edit Member</a>
        <a href="{{ route('loans.create', ['member_id' => $member->id]) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">New Loan Application</a></div>
        @endcan
    </div>
</div>
<div class="space-y-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">KYC Documents</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        @forelse($member->kycDocuments ?? [] as $doc)
            <div class="py-2 flex justify-between items-center border-b border-gray-100 last:border-0">
                <span class="text-sm">{{ $doc->doc_type }} &mdash; {{ $doc->doc_ref }}</span>
                <span class="text-sm text-gray-500">{{ $doc->verified_at ? 'Verified ' . $doc->verified_at : 'Not verified' }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No KYC documents recorded.</p>
        @endforelse
        @include('kyc-documents._form')
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Savings Accounts</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        @forelse($member->savingsAccounts ?? [] as $account)
            <div class="py-2 flex justify-between border-b border-gray-100 last:border-0">
                <a href="{{ route('savings-accounts.show', $account) }}" class="text-sm hover:underline" style="color: #1e3a5f;">{{ $account->account_no }} ({{ ucfirst($account->account_type) }})</a>
                <span class="text-sm">BDT {{ number_format($account->balance, 2) }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No savings accounts yet.</p>
        @endforelse
        <div class="mt-4"><a href="{{ route('savings-accounts.create', ['member_id' => $member->id]) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Open Savings Account</a></div>
    </div>
</div>
</div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Loans</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loan No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($member->loans ?? [] as $loan)
                    <tr><td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('loans.show', $loan) }}" class="hover:underline" style="color: #1e3a5f;">{{ $loan->loan_no }}</a></td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $loan->product->name ?? '' }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($loan->principal, 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format(($loan->outstanding_principal ?? 0) + ($loan->outstanding_interest ?? 0), 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $loan->status])</td></tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-4 text-sm text-gray-500 text-center">No loans for this member.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
