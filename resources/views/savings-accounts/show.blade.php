@extends('layouts.app')
@section('title', 'Savings Account')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Savings Account</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('savings-accounts.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
<div class="bg-white shadow rounded-lg border border-gray-200 lg:col-span-2">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center"><h2 class="text-lg font-medium">{{ $savingsAccount->account_no }} ({{ $savingsAccount->account_type === 'dps' ? 'DPS' : 'General Savings' }})</h2>@include('partials.status-badge', ['status' => $savingsAccount->status])</div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Member</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2"><a href="{{ route('members.show', $savingsAccount->member) }}" class="hover:underline" style="color: #1e3a5f;">{{ $savingsAccount->member->full_name ?? '' }} ({{ $savingsAccount->member->member_no ?? '' }})</a></dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Balance</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">BDT {{ number_format($savingsAccount->balance, 2) }}</dd></div>
        </dl>
    </div>
</div>
<div class="space-y-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Deposit</h2></div>
    <div class="px-4 py-5 sm:p-6">
        <form method="POST" action="{{ route('savings-accounts.deposit', $savingsAccount) }}" class="space-y-4">
            @csrf
            <div><label for="deposit_amount" class="block text-sm font-medium text-gray-700">Amount (BDT)</label><input type="number" name="amount" id="deposit_amount" step="0.01" min="0.01" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">@error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror</div>
            <div><label for="deposit_date" class="block text-sm font-medium text-gray-700">Date</label><input type="date" name="txn_date" id="deposit_date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2"></div>
            <button type="submit" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700">Deposit</button>
        </form>
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Withdraw</h2></div>
    <div class="px-4 py-5 sm:p-6">
        <form method="POST" action="{{ route('savings-accounts.withdraw', $savingsAccount) }}" class="space-y-4" onsubmit="return confirm('Confirm withdrawal? A withdrawal larger than the balance will be rejected.');">
            @csrf
            <div><label for="withdraw_amount" class="block text-sm font-medium text-gray-700">Amount (BDT)</label><input type="number" name="amount" id="withdraw_amount" step="0.01" min="0.01" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">@error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror</div>
            <div><label for="withdraw_date" class="block text-sm font-medium text-gray-700">Date</label><input type="date" name="txn_date" id="withdraw_date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2"></div>
            <button type="submit" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md text-white bg-amber-600 hover:bg-amber-700">Withdraw</button>
        </form>
    </div>
</div>
</div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Transactions</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Balance After</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($savingsAccount->transactions ?? [] as $txn)
                    <tr><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $txn->txn_date }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ ucfirst($txn->txn_type) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($txn->amount, 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($txn->balance_after, 2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-4 text-sm text-gray-500 text-center">No transactions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
