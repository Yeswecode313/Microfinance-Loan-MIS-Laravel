@extends('layouts.app')
@section('title', 'Consolidated Report')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Consolidated Head-Office Report</h1>
    <div class="flex gap-2">
    <a href="{{ route('head-office.consolidated', array_merge(request()->query(), ['format' => 'csv'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export CSV</a>
    <a href="{{ route('head-office.consolidated', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export Excel</a>
    <a href="{{ route('head-office.consolidated', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export PDF</a>
</div>
</div>
<form method="GET" action="{{ route('head-office.consolidated') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">From</label><input type="date" name="from" value="{{ request('from') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">To</label><input type="date" name="to" value="{{ request('to') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Filter</button>
</form>
<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">All-Branch Summary ({{ request('from', $from ?? '') }} to {{ request('to', $to ?? '') }})</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Branch</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Disbursed</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Collected</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Savings Deposits</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">New Members</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Active Loans</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($summary['rows'] ?? $rows ?? [] as $row)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('head-office.branch', $row['branch_id'] ?? '') }}" class="hover:underline" style="color: #1e3a5f;">{{ $row['branch_name'] ?? $row['branch'] ?? '' }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['disbursed_amount'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['collected_amount'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['savings_deposits'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($row['new_members'] ?? 0) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($row['active_loans'] ?? 0) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['outstanding'] ?? 0, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-4 text-sm text-gray-500 text-center">No data for this period.</td></tr>
                @endforelse
            </tbody>
            @isset($summary['totals'])
            <tfoot class="bg-gray-50">
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">Total</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">BDT {{ number_format($summary['totals']['disbursed_amount'] ?? 0, 2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">BDT {{ number_format($summary['totals']['collected_amount'] ?? 0, 2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">BDT {{ number_format($summary['totals']['savings_deposits'] ?? 0, 2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ number_format($summary['totals']['new_members'] ?? 0) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ number_format($summary['totals']['active_loans'] ?? 0) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">BDT {{ number_format($summary['totals']['outstanding'] ?? 0, 2) }}</td>
                </tr>
            </tfoot>
            @endisset
        </table>
    </div>
</div>
@endsection
