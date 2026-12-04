@extends('layouts.app')
@section('title', 'Loans')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Loans</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('loans.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">New Loan Application</a></div>
</div>
<form method="GET" action="{{ route('loans.index') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">Status</label>
    <select name="status" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"><option value="">All statuses</option>@foreach(['applied','approved','disbursed','active','arrears','closed','written_off'] as $s)<option value="{{ $s }}" @selected(request('status') == $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select></div>
    <div><label class="block text-sm font-medium text-gray-700">Search</label><input type="text" name="q" value="{{ request('q') }}" placeholder="Loan no or member name" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 sm:text-sm"></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Filter</button>
</form>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loan No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($loans as $loan)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('loans.show', $loan) }}" class="hover:underline" style="color: #1e3a5f;">{{ $loan->loan_no }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $loan->member->full_name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $loan->product->name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($loan->principal, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format(($loan->outstanding_principal ?? 0) + ($loan->outstanding_interest ?? 0), 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $loan->status])</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><a href="{{ route('loans.show', $loan) }}" class="hover:underline" style="color: #1e3a5f;">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-4 text-sm text-gray-500 text-center">No loans found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $loans->links() }}</div>
@endsection
