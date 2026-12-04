@extends('layouts.app')
@section('title', 'Loan Details')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Loan Details</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('loans.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center"><h2 class="text-lg font-medium">{{ $loan->loan_no }}</h2>@include('partials.status-badge', ['status' => $loan->status])</div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Member</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2"><a href="{{ route('members.show', $loan->member) }}" class="hover:underline" style="color: #1e3a5f;">{{ $loan->member->full_name ?? "" }} ({{ $loan->member->member_no ?? "" }})</a></dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Product</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $loan->product->name ?? "" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Principal</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">BDT {{ number_format($loan->principal, 2) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Interest Rate</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ number_format($loan->interest_rate, 2) }}% per month ({{ ucfirst($loan->interest_method) }})</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Term</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $loan->term_months }} months</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Application Date</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $loan->application_date }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Disbursement Date</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $loan->disbursement_date ?? "Not disbursed" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Outstanding Principal</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">BDT {{ number_format($loan->outstanding_principal ?? 0, 2) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Outstanding Interest</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">BDT {{ number_format($loan->outstanding_interest ?? 0, 2) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Approved By</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $loan->approver->name ?? $loan->approved_by ?? "Not approved" }}</dd></div>
        </dl>
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Actions</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6 space-y-4">
        @can('approve', $loan)
            @if($loan->status === 'applied')
                <form method="POST" action="{{ route('loans.approve', $loan) }}" onsubmit="return confirm('Approve this loan? The interest rate, method and term will be frozen at approval.');">
                    @csrf
                    <button type="submit" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700">Approve Loan</button>
                </form>
            @endif
        @endcan
        @can('disburse', $loan)
            @if($loan->status === 'approved')
                <form method="POST" action="{{ route('loans.disburse', $loan) }}" onsubmit="return confirm('Disburse this loan? The repayment schedule will be generated and locked.');">
                    @csrf
                    <button type="submit" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">Disburse Loan</button>
                </form>
            @endif
        @endcan
        @can('writeOff', $loan)
            @if(in_array($loan->status, ['active', 'arrears']))
                <form method="POST" action="{{ route('loans.write-off', $loan) }}" onsubmit="return confirm('Write off this loan? This is an admin-only action and will be recorded in the audit log.');">
                    @csrf
                    <div class="mb-3">
                        <label for="write_off_reason" class="block text-sm font-medium text-gray-700">Write-off Reason</label>
                        <textarea name="write_off_reason" id="write_off_reason" rows="3" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2"></textarea>
                        @error('write_off_reason') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md text-white bg-red-700 hover:bg-red-800">Write Off Loan</button>
                </form>
            @endif
        @endcan
        @if($loan->status === 'applied')
            @can('update', $loan)
                <a href="{{ route('loans.edit', $loan) }}" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md border border-gray-300 bg-white">Edit Application</a>
            @endcan
        @endif
        @if(!in_array($loan->status, ['applied', 'approved']))
            <p class="text-sm text-gray-500">No further lifecycle actions are available for a loan in this status.</p>
        @endif
    </div>
</div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Repayment Schedule</h2></div>
    @include('loans._schedule')
</div>

<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Repayments</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Date</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Receipt No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Interest</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Collected By</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($loan->repayments ?? [] as $repayment)
                    <tr><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $repayment->payment_date }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $repayment->receipt_no }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($repayment->amount, 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($repayment->principal_part, 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($repayment->interest_part, 2) }}</td><td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $repayment->collected_by }}</td></tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No repayments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
