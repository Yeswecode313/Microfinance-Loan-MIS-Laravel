@extends('layouts.app')
@section('title', 'Loan Product Details')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Loan Product Details</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('loan-products.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">{{ $loanProduct->name }} ({{ $loanProduct->code }})</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Interest Rate</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ number_format($loanProduct->interest_rate, 2) }}% per month</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Interest Method</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ ucfirst($loanProduct->interest_method) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Term</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $loanProduct->min_term_months }} &ndash; {{ $loanProduct->max_term_months }} months</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Amount Range</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">BDT {{ number_format($loanProduct->min_amount, 2) }} &ndash; BDT {{ number_format($loanProduct->max_amount, 2) }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Active</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $loanProduct->active ? "Yes" : "No" }}</dd></div>
        </dl>
        @can('update', $loanProduct)
        <div class="mt-4"><a href="{{ route('loan-products.edit', $loanProduct) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Edit Product</a></div>
        @endcan
    </div>
</div>
@endsection
