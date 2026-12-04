@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Reports</h1>
    <div class="flex gap-3 items-center"></div>
</div>
<div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
    @foreach([['reports.outstanding', 'Outstanding Report', 'Per loan, member, centre and branch — principal and interest outstanding.'], ['reports.par30', 'PAR > 30 Report', 'Loans with any instalment overdue by more than 30 days, and the PAR>30 ratio.'], ['reports.otr', 'On-Time Recovery (OTR)', 'Amount collected on or before due date vs amount due in the period.'], ['reports.disbursements', 'Disbursements Report', 'Loans disbursed in the selected period.'], ['reports.collections', 'Collections Report', 'Repayments collected in the selected period.']] as [$route, $label, $desc])
    <div class="bg-white shadow rounded-lg border border-gray-200">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-lg font-medium">{{ $label }}</h2>
            <p class="mt-2 text-sm text-gray-500">{{ $desc }}</p>
            <a href="{{ route($route) }}" class="mt-4 inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Open Report</a>
        </div>
    </div>
    @endforeach
</div>
@endsection
