<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="branch_id" class="block text-sm font-medium text-gray-700">Branch</label>
    <select name="branch_id" id="branch_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a branch</option>
        @foreach($branches as $branch)<option value="{{{{ $branch->id }}}}" @selected(old('branch_id', $branchTarget->branch_id ?? request('branch_id')) == $branch->id)>{{{{ $branch->name }}}} ({{{{ $branch->code }}}})</option>@endforeach
    </select>
    @error('branch_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="period" class="block text-sm font-medium text-gray-700">Period (YYYY-MM)</label>
    <input type="month" name="period" id="period" value="{{ old('period', $branchTarget->period ?? request('period') ?? date('Y-m')) }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('period') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="target_disbursement" class="block text-sm font-medium text-gray-700">Target Disbursement (BDT)</label>
    <input type="number" name="target_disbursement" id="target_disbursement" value="{{ old('target_disbursement', $branchTarget->target_disbursement ?? '') }}" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('target_disbursement') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="target_collection" class="block text-sm font-medium text-gray-700">Target Collection (BDT)</label>
    <input type="number" name="target_collection" id="target_collection" value="{{ old('target_collection', $branchTarget->target_collection ?? '') }}" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('target_collection') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="target_new_members" class="block text-sm font-medium text-gray-700">Target New Members</label>
    <input type="number" name="target_new_members" id="target_new_members" value="{{ old('target_new_members', $branchTarget->target_new_members ?? '') }}" required min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('target_new_members') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="target_savings" class="block text-sm font-medium text-gray-700">Target Savings (BDT)</label>
    <input type="number" name="target_savings" id="target_savings" value="{{ old('target_savings', $branchTarget->target_savings ?? '') }}" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('target_savings') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>