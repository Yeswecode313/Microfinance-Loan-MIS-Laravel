@extends('layouts.app')
@section('title', 'Head Office Dashboard')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Head Office Dashboard</h1>
    <div class="flex gap-3 items-center"></div>
</div>
<form method="GET" action="{{ route('head-office.dashboard') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">Date</label><input type="date" name="date" value="{{ request('date', $date ?? date('Y-m-d')) }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">Period (YYYY-MM)</label><input type="month" name="period" value="{{ request('period', $period ?? date('Y-m')) }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Apply</button>
    <a href="{{ route('head-office.consolidated', request()->query()) }}" class="px-4 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Consolidated Report</a>
    <a href="{{ route('branch-targets.index') }}" class="px-4 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Branch Targets</a>
</form>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Daily Consolidation &mdash; {{ request('date', $date ?? date('Y-m-d')) }}</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Branch</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Disbursed</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Collected</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Savings Deposits</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Savings Withdrawals</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">New Members</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Active Loans</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($consolidation ?? [] as $row)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('head-office.branch', $row['branch_id'] ?? '') }}" class="hover:underline" style="color: #1e3a5f;">{{ $row['branch_name'] ?? $row['branch'] ?? '' }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['disbursed_amount'] ?? 0, 2) }} ({{ $row['disbursed_count'] ?? 0 }})</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['collected_amount'] ?? 0, 2) }} ({{ $row['collected_count'] ?? 0 }})</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['savings_deposits'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['savings_withdrawals'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($row['new_members'] ?? 0) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($row['active_loans'] ?? 0) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['outstanding'] ?? 0, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-6 py-4 text-sm text-gray-500 text-center">No consolidation data for this date.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Target vs Achievement &mdash; {{ request('period', $period ?? date('Y-m')) }}</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Branch</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Metric</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actual</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Achievement</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($targetVsAchievement ?? [] as $item)
                    @foreach([['Disbursement', $item['target_disbursement'] ?? 0, $item['actual_disbursement'] ?? 0, $item['disbursement_pct'] ?? 0], ['Collection', $item['target_collection'] ?? 0, $item['actual_collection'] ?? 0, $item['collection_pct'] ?? 0], ['New Members', $item['target_new_members'] ?? 0, $item['actual_new_members'] ?? 0, $item['new_members_pct'] ?? 0], ['Savings', $item['target_savings'] ?? 0, $item['actual_savings'] ?? 0, $item['savings_pct'] ?? 0]] as [$label, $target, $actual, $pct])
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $item['branch']->name ?? $item['branch_name'] ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $label }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ is_numeric($target) ? number_format($target, 2) : $target }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ is_numeric($actual) ? number_format($actual, 2) : $actual }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <div class="flex items-center gap-2">
                                <div class="w-32 bg-gray-200 rounded-full h-2.5"><div class="h-2.5 rounded-full" style="background-color: #1e3a5f; width: {{ min(100, $pct) }}%;"></div></div>
                                <span>{{ number_format($pct, 2) }}%</span>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                @empty
                    <tr><td colspan="5" class="px-6 py-4 text-sm text-gray-500 text-center">No targets set for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Field Officer Performance</h2></div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Officer</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Branch</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sheets Handled</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Repayments</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount Collected</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">On-Time %</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($officerPerformance ?? [] as $officer)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $officer['collected_by'] ?? $officer['name'] ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $officer['branch']->name ?? $officer['branch_name'] ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($officer['sheets_handled'] ?? 0) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($officer['repayments_count'] ?? 0) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($officer['amount_collected'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($officer['on_time_pct'] ?? 0, 2) }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No officer performance data for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
