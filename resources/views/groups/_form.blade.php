<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="centre_id" class="block text-sm font-medium text-gray-700">Centre</label>
    <select name="centre_id" id="centre_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Select a centre</option>
        @foreach($centres as $centre)<option value="{{{{ $centre->id }}}}" @selected(old('centre_id', $group->centre_id ?? request('centre_id')) == $centre->id)>{{{{ $centre->name }}}} ({{{{ $centre->branch->name ?? '' }}}})</option>@endforeach
    </select>
    @error('centre_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="name" class="block text-sm font-medium text-gray-700">Group Name</label>
    <input type="text" name="name" id="name" value="{{ old('name', $group->name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="code" class="block text-sm font-medium text-gray-700">Group Code</label>
    <input type="text" name="code" id="code" value="{{ old('code', $group->code ?? '') }}" required placeholder="e.g. DHA-01-G1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="leader_member_id" class="block text-sm font-medium text-gray-700">Leader Member</label>
    <select name="leader_member_id" id="leader_member_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">No leader assigned</option>
        @foreach($members ?? [] as $member)<option value="{{{{ $member->id }}}}" @selected(old('leader_member_id', $group->leader_member_id ?? '') == $member->id)>{{{{ $member->full_name }}}} ({{{{ $member->member_no }}}})</option>@endforeach
    </select>
    @error('leader_member_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="meeting_day" class="block text-sm font-medium text-gray-700">Meeting Day</label>
    <select name="meeting_day" id="meeting_day" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        <option value="">Same as centre</option>
        @foreach(['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'] as $day)<option value="{{{{ $day }}}}" @selected(old('meeting_day', $group->meeting_day ?? '') == $day)>{{{{ $day }}}}</option>@endforeach
    </select>
    @error('meeting_day') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="meeting_time" class="block text-sm font-medium text-gray-700">Meeting Time</label>
    <input type="time" name="meeting_time" id="meeting_time" value="{{ old('meeting_time', $group->meeting_time ?? '') }}"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('meeting_time') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
    <select name="status" id="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2 bg-white">
        @foreach(['active','inactive'] as $s)<option value="{{{{ $s }}}}" @selected(old('status', $group->status ?? 'active') == $s)>{{{{ ucfirst($s) }}}}</option>@endforeach
    </select>
    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
</div>