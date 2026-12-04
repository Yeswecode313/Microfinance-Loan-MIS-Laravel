@extends('layouts.app')
@section('title', 'Ledger')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Ledger</h1>
    <div class="flex gap-3 items-center"></div>
</div>
<form method="GET" action="{{ route('ledger.index') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">From</label><input type="date" name="from" value="{{ request('from') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">To</label><input type="date" name="to" value="{{ request('to') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">Account</label><select name="account_id" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"><option value="">All accounts</option>@foreach($accounts ?? [] as $account)<option value="{{ $account->id }}" @selected(request('account_id') == $account->id)>{{ $account->code }} &mdash; {{ $account->name }}</option>@endforeach</select></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Filter</button>
</form>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Txn Ref</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Debit Account</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Credit Account</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Narration</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($ledgerEntries ?? $entries ?? [] as $entry)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $entry->txn_ref }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $entry->txn_date }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $entry->debitAccount->name ?? $entry->debit_account->name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $entry->creditAccount->name ?? $entry->credit_account->name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($entry->amount, 2) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $entry->narration }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No ledger entries found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@isset($ledgerEntries)
<div class="mt-4">{{ $ledgerEntries->links() }}</div>
@endisset
@endsection
