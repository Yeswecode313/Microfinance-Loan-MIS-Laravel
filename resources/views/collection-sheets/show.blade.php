@extends('layouts.app')
@section('title', 'Collection Sheet')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Collection Sheet</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('collection-sheets.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
<div class="bg-white shadow rounded-lg border border-gray-200 lg:col-span-2">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center"><h2 class="text-lg font-medium">{{ $collectionSheet->centre->name ?? '' }} &mdash; {{ $collectionSheet->collection_date }}</h2>@include('partials.status-badge', ['status' => $collectionSheet->status])</div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Branch</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $collectionSheet->centre->branch->name ?? '' }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Prepared By</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $collectionSheet->prepared_by }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Posted</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $collectionSheet->posted_at ?? 'Not posted' }}</dd></div>
        </dl>
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Sheet Actions</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6 space-y-3">
        @if($collectionSheet->status === 'draft')
            <form method="POST" action="{{ route('collection-sheets.finalize', $collectionSheet) }}" onsubmit="return confirm('Finalize this sheet? No new repayments can be added after finalizing.');">
                @csrf
                <button type="submit" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">Finalize Sheet</button>
            </form>
        @endif
        @if($collectionSheet->status === 'final')
            <form method="POST" action="{{ route('collection-sheets.post', $collectionSheet) }}" onsubmit="return confirm('Post this sheet? Posted sheets are locked; corrections go through reversal.');">
                @csrf
                <button type="submit" class="w-full inline-flex justify-center py-2 px-4 text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700">Post Sheet</button>
            </form>
        @endif
        @if($collectionSheet->status === 'posted')
            <p class="text-sm text-gray-500">This sheet is posted and locked. Corrections go through reversal of individual repayments.</p>
        @endif
    </div>
</div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Repayments</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loan</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Date</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Receipt No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Collected By</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($collectionSheet->repayments ?? [] as $repayment)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('loans.show', $repayment->loan) }}" class="hover:underline" style="color: #1e3a5f;">{{ $repayment->loan->loan_no ?? '' }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $repayment->loan->member->full_name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $repayment->payment_date }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($repayment->amount, 2) }}{{ $repayment->reversed_at ? ' (reversed)' : '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $repayment->receipt_no }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $repayment->collected_by }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            @if(!$repayment->reversed_at)
                                <form method="POST" action="{{ route('repayments.reverse', $repayment) }}" class="inline" onsubmit="return confirm('Reverse this repayment? A reversal entry will be created and the schedule restored.');">
                                    @csrf
                                    <input type="hidden" name="reversal_reason" value="Correction requested by branch staff">
                                    <button type="submit" class="text-red-600 hover:underline">Reverse</button>
                                </form>
                            @else
                                <span class="text-gray-500">Reversed</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-4 text-sm text-gray-500 text-center">No repayments on this sheet yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($collectionSheet->status !== 'posted')
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Add Repayment</h2></div>
    <div class="px-4 py-5 sm:p-6">
        <form method="POST" action="{{ route('collection-sheets.repayments.store', $collectionSheet) }}" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <label for="loan_id" class="block text-sm font-medium text-gray-700">Loan</label>
                    <select name="loan_id" id="loan_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
                        <option value="">Select a loan</option>
                        @foreach($loans ?? [] as $loan)
                            <option value="{{ $loan->id }}" @selected(old('loan_id') == $loan->id)>{{ $loan->loan_no }} &mdash; {{ $loan->member->full_name ?? '' }} (Outstanding BDT {{ number_format(($loan->outstanding_principal ?? 0) + ($loan->outstanding_interest ?? 0), 2) }})</option>
                        @endforeach
                    </select>
                    @error('loan_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700">Amount (BDT)</label>
                    <input type="number" name="amount" id="amount" value="{{ old('amount') }}" step="0.01" min="0.01" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
                    @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="payment_date" class="block text-sm font-medium text-gray-700">Payment Date</label>
                    <input type="date" name="payment_date" id="payment_date" value="{{ old('payment_date', $collectionSheet->collection_date) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
                    @error('payment_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="collected_by" class="block text-sm font-medium text-gray-700">Collected By</label>
                    <input type="text" name="collected_by" id="collected_by" value="{{ old('collected_by', auth()->user()->name ?? '') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
                    @error('collected_by') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Record Repayment</button>
        </form>
    </div>
</div>
@endif
@endsection
