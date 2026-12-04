<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="member_no" class="block text-sm font-medium text-gray-700">Member No</label>
    <input type="text" name="member_no" id="member_no" value="{{ old('member_no', $member->member_no ?? '') }}" required placeholder="e.g. M-000001" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('member_no') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="full_name" class="block text-sm font-medium text-gray-700">Full Name</label>
    <input type="text" name="full_name" id="full_name" value="{{ old('full_name', $member->full_name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('full_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="centre_id" class="block text-sm font-medium text-gray-700">Centre</label>
    <select name="centre_id" id="centre_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a centre</option>
        @foreach($centres as $centre)<option value="{{{{ $centre->id }}}}" @selected(old('centre_id', $member->centre_id ?? request('centre_id')) == $centre->id)>{{{{ $centre->name }}}} ({{{{ $centre->branch->name ?? '' }}}})</option>@endforeach
    </select>
    @error('centre_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="group_id" class="block text-sm font-medium text-gray-700">Group (Samity)</label>
    <select name="group_id" id="group_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">No group</option>
        @foreach($groups ?? [] as $group)<option value="{{{{ $group->id }}}}" @selected(old('group_id', $member->group_id ?? request('group_id')) == $group->id)>{{{{ $group->name }}}} ({{{{ $group->code }}}})</option>@endforeach
    </select>
    @error('group_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="nid_no" class="block text-sm font-medium text-gray-700">NID No</label>
    <input type="text" name="nid_no" id="nid_no" value="{{ old('nid_no', $member->nid_no ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('nid_no') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
    <input type="text" name="phone" id="phone" value="{{ old('phone', $member->phone ?? '') }}" required placeholder="+8801XXXXXXXXX" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="date_of_birth" class="block text-sm font-medium text-gray-700">Date of Birth</label>
    <input type="date" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth', $member->date_of_birth ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('date_of_birth') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="guardian_name" class="block text-sm font-medium text-gray-700">Guardian Name</label>
    <input type="text" name="guardian_name" id="guardian_name" value="{{ old('guardian_name', $member->guardian_name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('guardian_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div class="sm:col-span-2"><div>
    <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
    <textarea name="address" id="address" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">{{ old('address', $member->address ?? '') }}</textarea>
    @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div></div>
    <div>
    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
    <select name="status" id="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        @foreach(['active','inactive','closed'] as $s)<option value="{{{{ $s }}}}" @selected(old('status', $member->status ?? 'active') == $s)>{{{{ ucfirst($s) }}}}</option>@endforeach
    </select>
    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>
<div class="mt-6 border-t border-gray-200 pt-6">
    <h3 class="text-lg font-medium mb-4">KYC Documents (optional at admission)</h3>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
    <label for="kyc_doc_type" class="block text-sm font-medium text-gray-700">Document Type</label>
    <select name="kyc_doc_type" id="kyc_doc_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">No document now</option>
            @foreach(['NID','Photo','Utility Bill'] as $t)<option value="{{{{ $t }}}}" @selected(old('kyc_doc_type') == $t)>{{{{ $t }}}}</option>@endforeach
    </select>
    @error('kyc_doc_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
        <div>
    <label for="kyc_doc_ref" class="block text-sm font-medium text-gray-700">Document Reference</label>
    <input type="text" name="kyc_doc_ref" id="kyc_doc_ref" value="{{ old('kyc_doc_ref', ) }}"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('kyc_doc_ref') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    </div>
    <p class="text-sm text-gray-500 mt-2">A savings account can be opened for the member after admission from the Savings section.</p>
</div>