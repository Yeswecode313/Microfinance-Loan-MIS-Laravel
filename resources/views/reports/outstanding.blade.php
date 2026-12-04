@extends('layouts.app')
@section('title', 'Outstanding Report')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Outstanding Report</h1>
    <div class="flex gap-2">
    <a href="{{ route('reports.outstanding', array_merge(request()->query(), ['format' => 'csv'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export CSV</a>
    <a href="{{ route('reports.outstanding', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export Excel</a>
    <a href="{{ route('reports.outstanding', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export PDF</a>
</div>
</div>
<form method="GET" action="{{ route('reports.outstanding') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">From</label><input type="date" name="from" value="{{ request('from') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">To</label><input type="date" name="to" value="{{ request('to') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div><div><label class="block text-sm font-medium text-gray-700">Branch</label><select name="branch_id" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"><option value="">All branches</option>@foreach($branches ?? [] as $branch)<option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Filter</button>
</form>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loan No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Branch</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Centre</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding Principal</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding Interest</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($rows ?? $outstanding ?? [] as $row)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $row['loan_no'] ?? $row->loan_no ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $row['member'] ?? $row->member->full_name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $row['branch'] ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $row['centre'] ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['principal'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['outstanding_principal'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['outstanding_interest'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $row['status'] ?? 'active'])</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-6 py-4 text-sm text-gray-500 text-center">No outstanding loans found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200 mt-6"><div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Totals</h2><p class="mt-2 text-sm text-gray-900">Total outstanding: BDT {{ number_format(($totals['total_outstanding'] ?? $totals['outstanding'] ?? 0), 2) }}</p></div></div>
@endsection
