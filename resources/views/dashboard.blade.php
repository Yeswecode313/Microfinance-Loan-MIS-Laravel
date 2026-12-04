@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Dashboard</h1>
    <p class="text-sm text-gray-600 mt-1">Portfolio overview for all branches. Sample data for demonstration.</p>
</div>

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
    @include('partials.stat-card', ['title' => 'Total Outstanding', 'value' => 'BDT ' . number_format($figures['total_outstanding'] ?? 0, 2), 'subtitle' => 'Principal + interest outstanding'])
    @include('partials.stat-card', ['title' => 'PAR > 30 Days', 'value' => 'BDT ' . number_format($figures['par30_amount'] ?? 0, 2), 'subtitle' => 'PAR>30 ratio: ' . number_format($figures['par30_ratio'] ?? 0, 2) . '%'])
    @include('partials.stat-card', ['title' => 'On-Time Recovery (30 days)', 'value' => number_format($figures['otr'] ?? 0, 2) . '%', 'subtitle' => 'Collected on or before due date'])
    @include('partials.stat-card', ['title' => "Today's Collections", 'value' => 'BDT ' . number_format($figures['today_collections'] ?? 0, 2), 'subtitle' => 'Collected today'])
</div>

<div class="grid grid-cols-1 gap-5 sm:grid-cols-3 mb-6">
    @include('partials.stat-card', ['title' => 'Members', 'value' => number_format($figures['counts']['members'] ?? 0), 'subtitle' => 'Active members'])
    @include('partials.stat-card', ['title' => 'Active Loans', 'value' => number_format($figures['counts']['active_loans'] ?? 0), 'subtitle' => 'Disbursed and active'])
    @include('partials.stat-card', ['title' => 'Branches', 'value' => number_format($figures['counts']['branches'] ?? 0), 'subtitle' => 'Operating branches'])
</div>

<div class="bg-white shadow rounded-lg border border-gray-200 mb-6">
    <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
        <h2 class="text-lg font-medium">Recent Loans</h2>
        <a href="{{ route('loans.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">View all loans &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loan No</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($recentLoans ?? [] as $loan)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('loans.show', $loan) }}" class="hover:underline" style="color: #1e3a5f;">{{ $loan->loan_no }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $loan->member->full_name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($loan->principal, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format(($loan->outstanding_principal ?? 0) + ($loan->outstanding_interest ?? 0), 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $loan->status])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-4 text-sm text-gray-500 text-center">No loans recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6">
        <h2 class="text-lg font-medium">Branch Summary</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Branch</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Active Loans</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Outstanding</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Collected Today</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($branchSummary ?? [] as $row)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('head-office.branch', $row['branch_id'] ?? '') }}" class="hover:underline" style="color: #1e3a5f;">{{ $row['branch_name'] ?? $row['branch'] ?? '' }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $row['branch_code'] ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($row['active_loans'] ?? 0) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['outstanding'] ?? 0, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row['collected_today'] ?? 0, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-4 text-sm text-gray-500 text-center">No branch data available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
