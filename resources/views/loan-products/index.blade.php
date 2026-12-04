@extends('layouts.app')
@section('title', 'Loan Products')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Loan Products</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('loan-products.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Add Product</a></div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rate / Month</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Method</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Term (months)</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount Range</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Active</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($loanProducts as $product)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('loan-products.show', $product) }}" class="hover:underline" style="color: #1e3a5f;">{{ $product->name }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $product->code }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($product->interest_rate, 2) }}%</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ ucfirst($product->interest_method) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $product->min_term_months }} &ndash; {{ $product->max_term_months }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($product->min_amount, 2) }} &ndash; {{ number_format($product->max_amount, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $product->active ? 'Yes' : 'No' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><a href="{{ route('loan-products.show', $product) }}" class="hover:underline" style="color: #1e3a5f;">View</a> @can('update', $product)<span class="mx-1 text-gray-300">|</span><a href="{{ route('loan-products.edit', $product) }}" class="hover:underline" style="color: #1e3a5f;">Edit</a>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-6 py-4 text-sm text-gray-500 text-center">No loan products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $loanProducts->links() }}</div>
@endsection
