@extends('layouts.app')
@section('title', 'Savings Accounts')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Savings Accounts</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('savings-accounts.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Open Savings Account</a></div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($savingsAccounts as $account)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('savings-accounts.show', $account) }}" class="hover:underline" style="color: #1e3a5f;">{{ $account->account_no }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $account->member->full_name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $account->account_type === 'dps' ? 'DPS' : 'General' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($account->balance, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $account->status])</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><a href="{{ route('savings-accounts.show', $account) }}" class="hover:underline" style="color: #1e3a5f;">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No savings accounts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $savingsAccounts->links() }}</div>
@endsection
