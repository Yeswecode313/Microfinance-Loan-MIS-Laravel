<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="member_id" class="block text-sm font-medium text-gray-700">Member</label>
    <select name="member_id" id="member_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a member</option>
        @foreach($members as $member)<option value="{{{{ $member->id }}}}" @selected(old('member_id', $savingsAccount->member_id ?? request('member_id')) == $member->id)>{{{{ $member->full_name }}}} ({{{{ $member->member_no }}}})</option>@endforeach
    </select>
    @error('member_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="account_no" class="block text-sm font-medium text-gray-700">Account No</label>
    <input type="text" name="account_no" id="account_no" value="{{ old('account_no', $savingsAccount->account_no ?? '') }}" required placeholder="e.g. S-000001" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
    @error('account_no') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="account_type" class="block text-sm font-medium text-gray-700">Account Type</label>
    <select name="account_type" id="account_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        @foreach(['general','dps'] as $t)<option value="{{{{ $t }}}}" @selected(old('account_type', $savingsAccount->account_type ?? 'general') == $t)>{{{{ $t === 'dps' ? 'DPS' : 'General Savings' }}}}</option>@endforeach
    </select>
    @error('account_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>