<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="member_id" class="block text-sm font-medium text-gray-700">Member</label>
    <select name="member_id" id="member_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a member</option>
        @foreach($members as $member)<option value="{{{{ $member->id }}}}" @selected(old('member_id', $loan->member_id ?? request('member_id')) == $member->id)>{{{{ $member->full_name }}}} ({{{{ $member->member_no }}}})</option>@endforeach
    </select>
    @error('member_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="product_id" class="block text-sm font-medium text-gray-700">Loan Product</label>
    <select name="product_id" id="product_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a product</option>
        @foreach($loanProducts ?? $products ?? [] as $product)<option value="{{{{ $product->id }}}}" @selected(old('product_id', $loan->product_id ?? '') == $product->id)>{{{{ $product->name }}}} &mdash; {{{{ number_format($product->interest_rate, 2) }}}}% / month ({{{{ ucfirst($product->interest_method) }}}})</option>@endforeach
    </select>
    @error('product_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="loan_no" class="block text-sm font-medium text-gray-700">Loan No</label>
    <input type="text" name="loan_no" id="loan_no" value="{{ old('loan_no', $loan->loan_no ?? '') }}" required placeholder="e.g. L-000001" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('loan_no') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="principal" class="block text-sm font-medium text-gray-700">Principal (BDT)</label>
    <input type="number" name="principal" id="principal" value="{{ old('principal', $loan->principal ?? '') }}" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('principal') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="term_months" class="block text-sm font-medium text-gray-700">Term (months)</label>
    <input type="number" name="term_months" id="term_months" value="{{ old('term_months', $loan->term_months ?? '') }}" required min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('term_months') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="application_date" class="block text-sm font-medium text-gray-700">Application Date</label>
    <input type="date" name="application_date" id="application_date" value="{{ old('application_date', $loan->application_date ?? date('Y-m-d')) }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('application_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>
<p class="text-sm text-gray-500 mt-4">Interest rate and method are frozen from the selected product at approval. Editing a product later never changes this loan.</p>