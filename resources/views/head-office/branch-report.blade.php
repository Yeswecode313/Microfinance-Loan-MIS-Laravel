@extends('layouts.app')
@section('title', 'Branch Report')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Branch Report &mdash; {{ $branch->name }} ({{ $branch->code }})</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('head-office.dashboard') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<form method="GET" action="{{ route('head-office.branch', $branch) }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">Period (YYYY-MM)</label><input type="month" name="period" value="{{ request('period', $period ?? date('Y-m')) }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Apply</button>
    <div class="flex gap-2">
    <a href="{{ route('head-office.consolidated', array_merge(request()->query(), ['format' => 'csv'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export CSV</a>
    <a href="{{ route('head-office.consolidated', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export Excel</a>
    <a href="{{ route('head-office.consolidated', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Export PDF</a>
</div>
</form>

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    @include('partials.stat-card', ['title' => 'Disbursed', 'value' => 'BDT ' . number_format($monthly['disbursed_amount'] ?? 0, 2), 'subtitle' => ($monthly['disbursed_count'] ?? 0) . ' loans'])
    @include('partials.stat-card', ['title' => 'Collected', 'value' => 'BDT ' . number_format($monthly['collected_amount'] ?? 0, 2), 'subtitle' => ($monthly['collected_count'] ?? 0) . ' repayments'])
    @include('partials.stat-card', ['title' => 'New Members', 'value' => number_format($monthly['new_members'] ?? 0), 'subtitle' => 'Admitted in period'])
    @include('partials.stat-card', ['title' => 'Outstanding', 'value' => 'BDT ' . number_format($monthly['outstanding'] ?? 0, 2), 'subtitle' => 'At period end'])
</div>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Monthly Detail &mdash; {{ request('period', $period ?? date('Y-m')) }}</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Savings Deposits</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">BDT {{ number_format($monthly['savings_deposits'] ?? 0, 2) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Savings Withdrawals</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">BDT {{ number_format($monthly['savings_withdrawals'] ?? 0, 2) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Active Loans</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ number_format($monthly['active_loans'] ?? 0) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Centres</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ number_format($branch->centres->count() ?? 0) }}</dd></div>
        </dl>
    </div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center"><h2 class="text-lg font-medium">Targets for {{ request('period', $period ?? date('Y-m')) }}</h2><a href="{{ route('branch-targets.create', ['branch_id' => $branch->id, 'period' => request('period', $period ?? date('Y-m'))]) }}" class="text-sm font-medium" style="color: #1e3a5f;">Set / Update Target</a></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Metric</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actual</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Achievement</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @php $tva = $targetVsAchievement ?? []; @endphp
                @forelse([['Disbursement', $tva['target_disbursement'] ?? 0, $tva['actual_disbursement'] ?? 0, $tva['disbursement_pct'] ?? 0], ['Collection', $tva['target_collection'] ?? 0, $tva['actual_collection'] ?? 0, $tva['collection_pct'] ?? 0], ['New Members', $tva['target_new_members'] ?? 0, $tva['actual_new_members'] ?? 0, $tva['new_members_pct'] ?? 0], ['Savings', $tva['target_savings'] ?? 0, $tva['actual_savings'] ?? 0, $tva['savings_pct'] ?? 0]] as [$label, $target, $actual, $pct])
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $label }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($target, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($actual, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <div class="flex items-center gap-2">
                                <div class="w-32 bg-gray-200 rounded-full h-2.5"><div class="h-2.5 rounded-full" style="background-color: #1e3a5f; width: {{ min(100, $pct) }}%;"></div></div>
                                <span>{{ number_format($pct, 2) }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-4 text-sm text-gray-500 text-center">No target set for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
