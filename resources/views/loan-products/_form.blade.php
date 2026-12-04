<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="name" class="block text-sm font-medium text-gray-700">Product Name</label>
    <input type="text" name="name" id="name" value="{{ old('name', $loanProduct->name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="code" class="block text-sm font-medium text-gray-700">Product Code</label>
    <input type="text" name="code" id="code" value="{{ old('code', $loanProduct->code ?? '') }}" required placeholder="e.g. GEN" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="interest_rate" class="block text-sm font-medium text-gray-700">Interest Rate (% per month)</label>
    <input type="number" name="interest_rate" id="interest_rate" value="{{ old('interest_rate', $loanProduct->interest_rate ?? '') }}" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('interest_rate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="interest_method" class="block text-sm font-medium text-gray-700">Interest Method</label>
    <select name="interest_method" id="interest_method" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        @foreach(['flat','declining'] as $m)<option value="{{{{ $m }}}}" @selected(old('interest_method', $loanProduct->interest_method ?? 'flat') == $m)>{{{{ ucfirst($m) }}}}</option>@endforeach
    </select>
    @error('interest_method') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="min_term_months" class="block text-sm font-medium text-gray-700">Min Term (months)</label>
    <input type="number" name="min_term_months" id="min_term_months" value="{{ old('min_term_months', $loanProduct->min_term_months ?? '') }}" required min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('min_term_months') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="max_term_months" class="block text-sm font-medium text-gray-700">Max Term (months)</label>
    <input type="number" name="max_term_months" id="max_term_months" value="{{ old('max_term_months', $loanProduct->max_term_months ?? '') }}" required min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('max_term_months') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="min_amount" class="block text-sm font-medium text-gray-700">Min Amount (BDT)</label>
    <input type="number" name="min_amount" id="min_amount" value="{{ old('min_amount', $loanProduct->min_amount ?? '') }}" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('min_amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="max_amount" class="block text-sm font-medium text-gray-700">Max Amount (BDT)</label>
    <input type="number" name="max_amount" id="max_amount" value="{{ old('max_amount', $loanProduct->max_amount ?? '') }}" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('max_amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div class="flex items-center">
        <input type="checkbox" name="active" id="active" value="1" @checked(old('active', $loanProduct->active ?? true)) class="h-4 w-4 rounded border-gray-300">
        <label for="active" class="ml-2 block text-sm text-gray-700">Active (available for new loans)</label>
    </div>
</div>
<p class="text-sm text-gray-500 mt-4">Editing a product affects only new loans. Already-disbursed loans keep their frozen rate, method and term.</p>